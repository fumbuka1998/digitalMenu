<?php

namespace Tests\Feature\Subscriptions;

use App\Enums\BillingCycle;
use App\Enums\SubscriptionStatus;
use App\Enums\SubscriptionTransactionStatus;
use App\Enums\SubscriptionTransactionType;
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

class TenantBillingHistoryTest extends TestCase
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
    private function workspaceWithSubscription(): array
    {
        $tenant = Tenant::factory()->create(['status' => TenantStatus::Active]);
        Restaurant::factory()->create(['tenant_id' => $tenant->id]);

        $user = User::factory()->create();
        $membership = TenantMembership::factory()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
        ]);
        $membership->roles()->attach(Role::where('slug', 'owner')->first(), ['tenant_id' => $tenant->id]);

        $plan = SubscriptionPlan::where('code', 'starter')->firstOrFail();
        app(SubscriptionService::class)->assign($tenant, [
            'plan_id' => $plan->id,
            'status' => SubscriptionStatus::Active->value,
            'billing_cycle' => BillingCycle::Monthly->value,
        ], $user);

        return [$tenant, $user];
    }

    public function test_owner_can_view_billing_history_page(): void
    {
        [$tenant, $user] = $this->workspaceWithSubscription();

        $this->actingAs($user)
            ->get("/{$tenant->slug}/subscription/billing")
            ->assertOk()
            ->assertSee('Billing History')
            ->assertSee('No billing transactions recorded yet.');
    }

    public function test_billing_history_shows_recorded_transactions(): void
    {
        [$tenant, $user] = $this->workspaceWithSubscription();
        $service = app(SubscriptionService::class);

        $service->recordTransaction($tenant, [
            'transaction_type' => SubscriptionTransactionType::Charge->value,
            'amount' => '15000.00',
            'status' => SubscriptionTransactionStatus::Succeeded->value,
            'provider_reference' => 'PAY-12345',
        ], $user);

        $service->recordTransaction($tenant, [
            'transaction_type' => SubscriptionTransactionType::Refund->value,
            'amount' => '5000.00',
            'status' => SubscriptionTransactionStatus::Succeeded->value,
        ], $user);

        $this->actingAs($user)
            ->get("/{$tenant->slug}/subscription/billing")
            ->assertOk()
            ->assertSee('PAY-12345')
            ->assertSee('Charge')
            ->assertSee('Refund')
            ->assertSee('15,000.00')
            ->assertSee('5,000.00');
    }

    public function test_billing_history_requires_subscriptions_view_permission(): void
    {
        [$tenant, $user] = $this->workspaceWithSubscription();

        $cashier = User::factory()->create();
        $membership = TenantMembership::factory()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $cashier->id,
        ]);
        $membership->roles()->attach(Role::where('slug', 'cashier')->first(), ['tenant_id' => $tenant->id]);

        $this->actingAs($cashier)
            ->get("/{$tenant->slug}/subscription/billing")
            ->assertForbidden();
    }

    public function test_subscription_page_links_to_billing_history(): void
    {
        [$tenant, $user] = $this->workspaceWithSubscription();

        $this->actingAs($user)
            ->get("/{$tenant->slug}/subscription")
            ->assertOk()
            ->assertSee('Billing History');
    }
}
