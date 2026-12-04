<?php

namespace Tests\Feature\Subscriptions;

use App\Enums\BillingCycle;
use App\Enums\SubscriptionStatus;
use App\Enums\TenantStatus;
use App\Models\Restaurant;
use App\Models\Role;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\Subscriptions\SubscriptionService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SubscriptionFeatureSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Database\Seeders\SystemRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionWorkspaceAccessTest extends TestCase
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

    /**
     * @return array{0: Tenant, 1: User}
     */
    private function workspace(string $roleSlug = 'owner', bool $assignSubscription = true, string $subscriptionStatus = 'active'): array
    {
        $tenant = Tenant::factory()->create(['status' => TenantStatus::Active]);
        Restaurant::factory()->create(['tenant_id' => $tenant->id]);

        $user = User::factory()->create();
        $membership = TenantMembership::factory()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
        ]);
        $membership->roles()->attach(Role::where('slug', $roleSlug)->first(), ['tenant_id' => $tenant->id]);

        if ($assignSubscription) {
            $plan = SubscriptionPlan::where('code', 'starter')->firstOrFail();
            app(SubscriptionService::class)->assign($tenant, [
                'plan_id' => $plan->id,
                'status' => $subscriptionStatus,
                'billing_cycle' => BillingCycle::Monthly->value,
            ], $user);
        }

        return [$tenant, $user];
    }

    public function test_tenant_without_subscription_can_access_workspace_for_back_compat(): void
    {
        [$tenant, $user] = $this->workspace('owner', false);

        $this->actingAs($user)
            ->get("/{$tenant->slug}")
            ->assertOk();
    }

    public function test_active_subscription_can_access_workspace(): void
    {
        [$tenant, $user] = $this->workspace('owner', true, SubscriptionStatus::Active->value);

        $this->actingAs($user)
            ->get("/{$tenant->slug}")
            ->assertOk();
    }

    public function test_non_service_subscription_blocks_workspace_routes(): void
    {
        [$tenant, $user] = $this->workspace('owner', true, SubscriptionStatus::Expired->value);

        $this->actingAs($user)
            ->get("/{$tenant->slug}")
            ->assertForbidden()
            ->assertSee('Subscription access unavailable');
    }

    public function test_blocked_subscription_can_still_view_subscription_and_billing_pages(): void
    {
        [$tenant, $user] = $this->workspace('owner', true, SubscriptionStatus::Suspended->value);

        $this->actingAs($user)
            ->get("/{$tenant->slug}/subscription")
            ->assertOk()
            ->assertSee('Current Plan');

        $this->actingAs($user)
            ->get("/{$tenant->slug}/subscription/billing")
            ->assertOk()
            ->assertSee('Billing History');

        $this->actingAs($user)
            ->get("/{$tenant->slug}/subscription/invoices")
            ->assertOk()
            ->assertSee('Invoices');
    }
}
