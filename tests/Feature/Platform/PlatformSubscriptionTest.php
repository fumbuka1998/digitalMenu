<?php

namespace Tests\Feature\Platform;

use App\Enums\BillingCycle;
use App\Enums\SubscriptionStatus;
use App\Enums\TenantStatus;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionTransaction;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Subscriptions\SubscriptionService;
use App\Support\Tenancy\TenantScope;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SubscriptionFeatureSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Database\Seeders\SystemRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformSubscriptionTest extends TestCase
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

    private function platformAdmin(): User
    {
        $user = User::factory()->create();
        $user->platformRoles()->attach(Role::where('slug', 'platform-super-admin')->first());

        return $user;
    }

    public function test_platform_admin_can_view_subscription_management_page(): void
    {
        $admin = $this->platformAdmin();

        $this->actingAs($admin)
            ->get('/platform/subscriptions')
            ->assertOk()
            ->assertSee('Tenant Subscriptions')
            ->assertSee('Assign / Update Subscription');
    }

    public function test_platform_admin_can_assign_subscription_to_tenant(): void
    {
        $admin = $this->platformAdmin();
        $tenant = Tenant::factory()->create(['status' => TenantStatus::Active]);
        $plan = SubscriptionPlan::where('code', 'growth')->firstOrFail();

        $this->actingAs($admin)
            ->from('/platform/subscriptions')
            ->post('/platform/subscriptions', [
                'tenant_id' => $tenant->id,
                'plan_id' => $plan->id,
                'status' => SubscriptionStatus::Active->value,
                'billing_cycle' => BillingCycle::Monthly->value,
                'current_period_starts_at' => now()->toDateString(),
            ])
            ->assertRedirect('/platform/subscriptions')
            ->assertSessionHas('status');

        $subscription = Subscription::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($subscription);
        $this->assertSame($plan->id, $subscription->plan_id);
        $this->assertSame(SubscriptionStatus::Active->value, $subscription->status->value);
        $this->assertSame(BillingCycle::Monthly->value, $subscription->billing_cycle->value);
        $this->assertSame('35000.00', (string) $subscription->price_amount);
    }

    public function test_assigning_new_subscription_expires_previous_current_one(): void
    {
        $admin = $this->platformAdmin();
        $tenant = Tenant::factory()->create(['status' => TenantStatus::Active]);
        $starter = SubscriptionPlan::where('code', 'starter')->firstOrFail();
        $growth = SubscriptionPlan::where('code', 'growth')->firstOrFail();

        $this->actingAs($admin)->post('/platform/subscriptions', [
            'tenant_id' => $tenant->id,
            'plan_id' => $starter->id,
            'status' => SubscriptionStatus::Active->value,
            'billing_cycle' => BillingCycle::Monthly->value,
        ])->assertRedirect();

        $first = Subscription::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->latest('id')->firstOrFail();
        $firstPeriodEnd = $first->current_period_ends_at?->copy();

        $this->actingAs($admin)->post('/platform/subscriptions', [
            'tenant_id' => $tenant->id,
            'plan_id' => $growth->id,
            'status' => SubscriptionStatus::Active->value,
            'billing_cycle' => BillingCycle::Monthly->value,
        ])->assertRedirect();

        $first->refresh();
        $latest = Subscription::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->latest('id')->firstOrFail();

        $this->assertSame(SubscriptionStatus::Expired->value, $first->status->value);
        $this->assertFalse($first->is_current);
        $this->assertSame($firstPeriodEnd?->toDateTimeString(), $first->current_period_ends_at?->toDateTimeString());
        $this->assertSame($growth->id, $latest->plan_id);
        $this->assertSame(SubscriptionStatus::Active->value, $latest->status->value);
        $this->assertTrue($latest->is_current);
    }

    public function test_platform_listing_uses_canonical_subscription(): void
    {
        $admin = $this->platformAdmin();
        $tenant = Tenant::factory()->create(['status' => TenantStatus::Active]);
        $starter = SubscriptionPlan::where('code', 'starter')->firstOrFail();
        $legacyPlan = SubscriptionPlan::query()->create([
            'code' => 'legacy-clone',
            'name' => 'Legacy Clone Plan',
            'monthly_price' => '1000.00',
            'currency' => 'TZS',
            'is_active' => false,
            'sort_order' => 99,
        ]);

        app(SubscriptionService::class)->assign($tenant, [
            'plan_id' => $starter->id,
            'status' => SubscriptionStatus::Active->value,
            'billing_cycle' => BillingCycle::Monthly->value,
        ]);

        Subscription::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'plan_id' => $legacyPlan->id,
            'status' => SubscriptionStatus::Active->value,
            'billing_cycle' => BillingCycle::Monthly->value,
            'currency' => 'TZS',
            'price_amount' => $legacyPlan->monthly_price,
            'change_type' => 'downgrade_scheduled',
            'is_current' => false,
            'cancel_at_period_end' => true,
        ]);

        $this->actingAs($admin)
            ->get('/platform/subscriptions')
            ->assertOk()
            ->assertSee($starter->name)
            ->assertDontSee('Legacy Clone Plan');
    }

    public function test_platform_admin_can_view_subscription_detail_page(): void
    {
        $admin = $this->platformAdmin();
        $tenant = Tenant::factory()->create(['status' => TenantStatus::Active]);
        $plan = SubscriptionPlan::where('code', 'starter')->firstOrFail();

        $this->actingAs($admin)->post('/platform/subscriptions', [
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'status' => SubscriptionStatus::Active->value,
            'billing_cycle' => BillingCycle::Monthly->value,
        ])->assertRedirect();

        $this->actingAs($admin)
            ->get("/platform/subscriptions/{$tenant->public_id}")
            ->assertOk()
            ->assertSee('Current Subscription')
            ->assertSee('Transaction History')
            ->assertSee($tenant->name);
    }

    public function test_platform_admin_can_record_and_update_subscription_transaction(): void
    {
        $admin = $this->platformAdmin();
        $tenant = Tenant::factory()->create(['status' => TenantStatus::Active]);
        $plan = SubscriptionPlan::where('code', 'starter')->firstOrFail();

        $this->actingAs($admin)->post('/platform/subscriptions', [
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'status' => SubscriptionStatus::Active->value,
            'billing_cycle' => BillingCycle::Monthly->value,
        ])->assertRedirect();

        $this->actingAs($admin)
            ->post("/platform/subscriptions/{$tenant->public_id}/transactions", [
                'transaction_type' => 'charge',
                'amount' => '15000.00',
                'currency' => 'TZS',
                'status' => 'pending',
                'payment_provider' => 'bank',
                'provider_reference' => 'BANK-REF-1',
            ])
            ->assertRedirect("/platform/subscriptions/{$tenant->public_id}")
            ->assertSessionHas('status');

        $transaction = SubscriptionTransaction::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->firstOrFail();

        $this->assertSame('pending', $transaction->status->value);
        $this->assertSame('15000.00', (string) $transaction->amount);

        $this->actingAs($admin)
            ->patch("/platform/subscriptions/{$tenant->public_id}/transactions/{$transaction->public_id}", [
                'status' => 'succeeded',
                'payment_provider' => 'bank',
                'provider_reference' => 'BANK-REF-1-PAID',
                'paid_at' => now()->toDateString(),
            ])
            ->assertRedirect("/platform/subscriptions/{$tenant->public_id}")
            ->assertSessionHas('status');

        $transaction->refresh();
        $this->assertSame('succeeded', $transaction->status->value);
        $this->assertSame('BANK-REF-1-PAID', $transaction->provider_reference);
        $this->assertNotNull($transaction->paid_at);
    }

    public function test_recording_transaction_requires_current_subscription(): void
    {
        $admin = $this->platformAdmin();
        $tenant = Tenant::factory()->create(['status' => TenantStatus::Active]);

        $this->actingAs($admin)
            ->post("/platform/subscriptions/{$tenant->public_id}/transactions", [
                'transaction_type' => 'charge',
                'amount' => '15000.00',
                'status' => 'pending',
            ])
            ->assertRedirect("/platform/subscriptions/{$tenant->public_id}")
            ->assertSessionHasErrors('transaction');
    }
}
