<?php

namespace Tests\Feature\Platform;

use App\Models\Role;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionPlanVersion;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SubscriptionFeatureSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Database\Seeders\SystemRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionPlanManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        $this->seed(SystemRoleSeeder::class);
        $this->seed(SubscriptionFeatureSeeder::class);
        $this->seed(SubscriptionPlanSeeder::class);
    }

    protected function platformAdmin(): User
    {
        $user = User::factory()->create();
        $user->platformRoles()->attach(Role::where('slug', 'platform-super-admin')->firstOrFail());

        return $user;
    }

    public function test_platform_admin_can_create_plan_with_initial_version(): void
    {
        $this->actingAs($this->platformAdmin())
            ->post('/platform/subscription-plans', [
                'code' => 'custom',
                'name' => 'Custom',
                'description' => 'Custom plan',
                'monthly_price' => '99000',
                'annual_price' => '990000',
                'currency' => 'TZS',
                'trial_days' => 7,
                'sort_order' => 50,
                'is_active' => '1',
                'is_public' => '1',
                'features' => [
                    ['code' => 'max_branches', 'value' => '2'],
                    ['code' => 'reports', 'value' => '1'],
                ],
            ])
            ->assertRedirect();

        $plan = SubscriptionPlan::where('code', 'custom')->firstOrFail();

        $this->assertSame('99000.00', (string) $plan->monthly_price);
        $this->assertSame(2, $plan->featureValue('max_branches'));
        $this->assertTrue($plan->featureValue('reports'));
        $this->assertSame(1, $plan->versions()->count());
        $this->assertSame($plan->currentVersion->id, $plan->versions()->first()->id);
    }

    public function test_updating_plan_creates_a_new_version_without_mutating_the_old_one(): void
    {
        $admin = $this->platformAdmin();
        $plan = SubscriptionPlan::where('code', 'growth')->firstOrFail();
        $versionCountBefore = $plan->versions()->count();
        $originalVersionId = (int) $plan->current_version_id;
        $originalVersion = SubscriptionPlanVersion::findOrFail($originalVersionId);
        $originalPrice = (string) $originalVersion->monthly_price;

        $this->actingAs($admin)
            ->from("/platform/subscription-plans/{$plan->public_id}/edit")
            ->put("/platform/subscription-plans/{$plan->public_id}", [
                'code' => 'growth',
                'name' => 'Growth',
                'monthly_price' => '45000',
                'annual_price' => '450000',
                'currency' => 'TZS',
                'trial_days' => 14,
                'sort_order' => 30,
                'notes' => 'Price increase',
                'is_active' => '1',
                'is_public' => '1',
                'features' => [
                    ['code' => 'max_branches', 'value' => '5'],
                ],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $plan->refresh();

        $this->assertNotSame($originalVersionId, (int) $plan->current_version_id);
        $this->assertSame($versionCountBefore + 1, $plan->versions()->count());
        $this->assertSame('45000.00', (string) $plan->currentVersion->monthly_price);
        $this->assertSame('35000.00', (string) SubscriptionPlanVersion::findOrFail($originalVersionId)->monthly_price);
        $this->assertSame($originalPrice, (string) SubscriptionPlanVersion::findOrFail($originalVersionId)->monthly_price);
    }

    public function test_non_admin_cannot_manage_plans(): void
    {
        $user = User::factory()->create();
        $plan = SubscriptionPlan::firstOrFail();

        $this->actingAs($user)
            ->get('/platform/subscription-plans')
            ->assertForbidden();

        $this->actingAs($user)
            ->put("/platform/subscription-plans/{$plan->public_id}", [
            ])
            ->assertForbidden();
    }
}
