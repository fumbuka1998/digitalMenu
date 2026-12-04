<?php

namespace Tests\Feature\Broadcasting;

use App\Enums\BillingCycle;
use App\Enums\MembershipStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\TenantStatus;
use App\Models\Branch;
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
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class BroadcastChannelAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private const BROADCAST_ENVIRONMENT = [
        'BROADCAST_CONNECTION' => 'reverb',
        'REVERB_APP_KEY' => 'test-key',
        'REVERB_APP_SECRET' => 'test-secret',
        'REVERB_APP_ID' => 'test-app',
        'REVERB_HOST' => 'localhost',
        'REVERB_PORT' => '8080',
        'REVERB_SCHEME' => 'http',
        'REVERB_SERVER_PATH' => '',
    ];

    /** @var array<string, string|null> */
    private array $originalBroadcastEnvironment = [];

    protected function setUp(): void
    {
        foreach (self::BROADCAST_ENVIRONMENT as $key => $value) {
            $this->originalBroadcastEnvironment[$key] = $_ENV[$key] ?? null;
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
            putenv($key.'='.$value);
        }

        parent::setUp();

        $this->seed(PermissionSeeder::class);
        $this->seed(SystemRoleSeeder::class);
        $this->seed(SubscriptionFeatureSeeder::class);
        $this->seed(SubscriptionPlanSeeder::class);
    }

    protected function tearDown(): void
    {
        foreach ($this->originalBroadcastEnvironment as $key => $value) {
            if ($value === null) {
                unset($_ENV[$key], $_SERVER[$key]);
                putenv($key);

                continue;
            }

            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
            putenv($key.'='.$value);
        }

        parent::tearDown();
    }

    /**
     * @return array{0: Tenant, 1: User, 2: Branch, 3: TenantMembership}
     */
    private function workspace(string $roleSlug = 'kitchen-staff'): array
    {
        $tenant = Tenant::factory()->create(['status' => TenantStatus::Active]);
        $restaurant = Restaurant::factory()->create(['tenant_id' => $tenant->id]);
        $user = User::factory()->create();
        $membership = TenantMembership::factory()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
        ]);
        $membership->roles()->attach(Role::where('slug', $roleSlug)->firstOrFail(), ['tenant_id' => $tenant->id]);

        $branch = Branch::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
            'is_active' => true,
        ]);
        $membership->branches()->attach($branch->id, ['tenant_id' => $tenant->id]);

        return [$tenant, $user, $branch, $membership];
    }

    private function postChannelAuth(Tenant $tenant, Branch $branch, string $suffix = 'kitchen'): TestResponse
    {
        return $this->postJson('/broadcasting/auth', [
            'channel_name' => "private-tenant.{$tenant->id}.branch.{$branch->id}.{$suffix}",
            'socket_id' => '123.456',
        ]);
    }

    private function assertDeniedForBothChannels(Tenant $tenant, Branch $branch): void
    {
        foreach (['kitchen', 'orders'] as $suffix) {
            $this->postChannelAuth($tenant, $branch, $suffix)->assertForbidden();
        }
    }

    public function test_active_scoped_membership_can_subscribe_to_kitchen_and_orders(): void
    {
        [$tenant, $user, $branch] = $this->workspace();
        $this->actingAs($user);

        foreach (['kitchen', 'orders'] as $suffix) {
            $this->postChannelAuth($tenant, $branch, $suffix)
                ->assertOk()
                ->assertJsonStructure(['auth']);
        }
    }

    public function test_all_branches_membership_can_subscribe(): void
    {
        [$tenant, $user, $branch, $membership] = $this->workspace('owner');
        $membership->branches()->detach($branch->id);
        $this->actingAs($user);

        $this->postChannelAuth($tenant, $branch)->assertOk()->assertJsonStructure(['auth']);
    }

    public function test_unauthenticated_request_is_denied(): void
    {
        [$tenant, , $branch] = $this->workspace();

        $this->postChannelAuth($tenant, $branch)->assertForbidden();
    }

    public function test_missing_tenant_is_denied(): void
    {
        [$tenant, $user, $branch] = $this->workspace();
        $missingTenant = Tenant::factory()->make(['id' => 999999]);
        $this->actingAs($user);

        $this->assertDeniedForBothChannels($missingTenant, $branch);
    }

    public function test_non_operational_tenant_is_denied(): void
    {
        [$tenant, $user, $branch] = $this->workspace();
        $tenant->update(['status' => TenantStatus::Pending]);
        $this->actingAs($user);

        $this->assertDeniedForBothChannels($tenant, $branch);
    }

    public function test_blocked_subscription_is_denied(): void
    {
        [$tenant, $user, $branch] = $this->workspace();
        $plan = SubscriptionPlan::where('code', 'starter')->firstOrFail();
        app(SubscriptionService::class)->assign($tenant, [
            'plan_id' => $plan->id,
            'status' => SubscriptionStatus::Expired->value,
            'billing_cycle' => BillingCycle::Monthly->value,
        ], $user);
        $this->actingAs($user);

        $this->assertDeniedForBothChannels($tenant, $branch);
    }

    public function test_branch_from_another_tenant_is_denied(): void
    {
        [$tenant, $user] = $this->workspace();
        $otherTenant = Tenant::factory()->create(['status' => TenantStatus::Active]);
        $otherBranch = Branch::factory()->create([
            'tenant_id' => $otherTenant->id,
            'is_active' => true,
        ]);
        $this->actingAs($user);

        $this->assertDeniedForBothChannels($tenant, $otherBranch);
    }

    public function test_inactive_branch_is_denied(): void
    {
        [$tenant, $user, $branch] = $this->workspace();
        $branch->update(['is_active' => false]);
        $this->actingAs($user);

        $this->assertDeniedForBothChannels($tenant, $branch);
    }

    public function test_inactive_membership_is_denied(): void
    {
        [$tenant, $user, $branch, $membership] = $this->workspace();
        $membership->update(['status' => MembershipStatus::Suspended]);
        $this->actingAs($user);

        $this->assertDeniedForBothChannels($tenant, $branch);
    }

    public function test_membership_without_orders_view_is_denied(): void
    {
        [$tenant, $user, $branch, $membership] = $this->workspace();
        $membership->roles()->detach();
        $membership->roles()->attach(Role::where('slug', 'accountant')->firstOrFail(), ['tenant_id' => $tenant->id]);
        $this->actingAs($user);

        $this->assertDeniedForBothChannels($tenant, $branch);
    }

    public function test_membership_outside_branch_scope_is_denied(): void
    {
        [$tenant, $user, $branch, $membership] = $this->workspace();
        $membership->branches()->detach($branch->id);
        $this->actingAs($user);

        $this->assertDeniedForBothChannels($tenant, $branch);
    }
}
