<?php

namespace Tests\Feature\Subscriptions;

use App\Enums\BillingCycle;
use App\Enums\SubscriptionInvoiceStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\TenantStatus;
use App\Models\Restaurant;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\Subscriptions\SubscriptionService;
use App\Support\Tenancy\TenantScope;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SubscriptionFeatureSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Database\Seeders\SystemRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionLifecycleEnforcementTest extends TestCase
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
    private function workspace(): array
    {
        $tenant = Tenant::factory()->create(['status' => TenantStatus::Active]);
        Restaurant::factory()->create(['tenant_id' => $tenant->id]);

        $user = User::factory()->create();
        $membership = TenantMembership::factory()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
        ]);
        $membership->roles()->attach(Role::where('slug', 'owner')->first(), ['tenant_id' => $tenant->id]);

        return [$tenant, $user];
    }

    public function test_trialing_subscription_expires_after_trial_end(): void
    {
        [$tenant] = $this->workspace();
        $plan = SubscriptionPlan::where('code', 'starter')->firstOrFail();

        $subscription = app(SubscriptionService::class)->assign($tenant, [
            'plan_id' => $plan->id,
            'status' => SubscriptionStatus::Trialing->value,
            'billing_cycle' => BillingCycle::Monthly->value,
            'trial_ends_at' => now()->subDay()->toDateTimeString(),
        ]);

        $this->artisan('subscriptions:enforce-lifecycle')->assertSuccessful();

        $subscription->refresh();
        $this->assertSame(SubscriptionStatus::Expired->value, $subscription->status->value);
    }

    public function test_active_subscription_moves_to_past_due_when_period_ends(): void
    {
        [$tenant] = $this->workspace();
        $plan = SubscriptionPlan::where('code', 'starter')->firstOrFail();

        $subscription = app(SubscriptionService::class)->assign($tenant, [
            'plan_id' => $plan->id,
            'status' => SubscriptionStatus::Active->value,
            'billing_cycle' => BillingCycle::Monthly->value,
            'current_period_starts_at' => now()->subMonth()->toDateTimeString(),
            'current_period_ends_at' => now()->subDay()->toDateTimeString(),
        ]);

        $this->artisan('subscriptions:enforce-lifecycle')->assertSuccessful();

        $subscription->refresh();
        $this->assertSame(SubscriptionStatus::PastDue->value, $subscription->status->value);
        $this->assertNotNull($subscription->grace_ends_at);
    }

    public function test_grace_period_subscription_is_suspended_after_grace_end(): void
    {
        [$tenant] = $this->workspace();
        $plan = SubscriptionPlan::where('code', 'starter')->firstOrFail();

        $subscription = Subscription::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'status' => SubscriptionStatus::GracePeriod->value,
            'billing_cycle' => BillingCycle::Monthly->value,
            'currency' => 'TZS',
            'price_amount' => '15000.00',
            'current_period_starts_at' => now()->subMonth(),
            'current_period_ends_at' => now()->subDays(5),
            'grace_ends_at' => now()->subDay(),
        ]);

        $this->artisan('subscriptions:enforce-lifecycle')->assertSuccessful();

        $subscription->refresh();
        $this->assertSame(SubscriptionStatus::Suspended->value, $subscription->status->value);
    }

    public function test_cancel_at_period_end_expires_active_subscription(): void
    {
        [$tenant] = $this->workspace();
        $plan = SubscriptionPlan::where('code', 'starter')->firstOrFail();

        $subscription = app(SubscriptionService::class)->assign($tenant, [
            'plan_id' => $plan->id,
            'status' => SubscriptionStatus::Active->value,
            'billing_cycle' => BillingCycle::Monthly->value,
            'current_period_starts_at' => now()->subMonth()->toDateTimeString(),
            'current_period_ends_at' => now()->subDay()->toDateTimeString(),
            'cancel_at_period_end' => true,
        ]);

        $this->artisan('subscriptions:enforce-lifecycle')->assertSuccessful();

        $subscription->refresh();
        $this->assertSame(SubscriptionStatus::Expired->value, $subscription->status->value);
    }

    public function test_enforcement_is_idempotent(): void
    {
        [$tenant] = $this->workspace();
        $plan = SubscriptionPlan::where('code', 'starter')->firstOrFail();

        $subscription = app(SubscriptionService::class)->assign($tenant, [
            'plan_id' => $plan->id,
            'status' => SubscriptionStatus::Active->value,
            'billing_cycle' => BillingCycle::Monthly->value,
            'current_period_starts_at' => now()->subMonth()->toDateTimeString(),
            'current_period_ends_at' => now()->subDay()->toDateTimeString(),
        ]);

        $this->artisan('subscriptions:enforce-lifecycle')->assertSuccessful();
        $subscription->refresh();
        $firstGrace = $subscription->grace_ends_at?->toDateTimeString();

        $this->artisan('subscriptions:enforce-lifecycle')->assertSuccessful();
        $subscription->refresh();

        $this->assertSame(SubscriptionStatus::PastDue->value, $subscription->status->value);
        $this->assertSame($firstGrace, $subscription->grace_ends_at?->toDateTimeString());
    }

    public function test_active_period_end_generates_issued_invoice_idempotently(): void
    {
        [$tenant] = $this->workspace();
        $plan = SubscriptionPlan::where('code', 'starter')->firstOrFail();

        $subscription = app(SubscriptionService::class)->assign($tenant, [
            'plan_id' => $plan->id,
            'status' => SubscriptionStatus::Active->value,
            'billing_cycle' => BillingCycle::Monthly->value,
            'current_period_starts_at' => now()->subMonth()->toDateTimeString(),
            'current_period_ends_at' => now()->subDay()->toDateTimeString(),
        ]);

        $this->artisan('subscriptions:enforce-lifecycle')->assertSuccessful();

        $invoices = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('subscription_id', $subscription->id)
            ->get();

        $this->assertCount(1, $invoices);
        $invoice = $invoices->first();
        $this->assertSame(SubscriptionInvoiceStatus::Issued->value, $invoice->status->value);
        $this->assertSame($subscription->current_period_starts_at?->toDateString(), $invoice->billing_period_start?->toDateString());
        $this->assertSame($subscription->current_period_ends_at?->toDateString(), $invoice->billing_period_end?->toDateString());
        $this->assertSame('15000.00', (string) $invoice->total);

        $this->artisan('subscriptions:enforce-lifecycle')->assertSuccessful();

        $this->assertSame(1, SubscriptionInvoice::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('subscription_id', $subscription->id)
            ->count());
    }

    public function test_grace_period_enforcement_ensures_period_invoice_exists(): void
    {
        [$tenant] = $this->workspace();
        $plan = SubscriptionPlan::where('code', 'starter')->firstOrFail();

        $subscription = Subscription::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'status' => SubscriptionStatus::GracePeriod->value,
            'billing_cycle' => BillingCycle::Monthly->value,
            'currency' => 'TZS',
            'price_amount' => '15000.00',
            'current_period_starts_at' => now()->subMonth(),
            'current_period_ends_at' => now()->subDays(5),
            'grace_ends_at' => now()->subDay(),
        ]);

        $this->artisan('subscriptions:enforce-lifecycle')->assertSuccessful();

        $invoice = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('subscription_id', $subscription->id)
            ->first();

        $this->assertNotNull($invoice);
        $this->assertSame(SubscriptionInvoiceStatus::Issued->value, $invoice->status->value);
    }

    public function test_lifecycle_marks_past_due_invoices_as_overdue(): void
    {
        [$tenant] = $this->workspace();
        $plan = SubscriptionPlan::where('code', 'starter')->firstOrFail();

        $subscription = app(SubscriptionService::class)->assign($tenant, [
            'plan_id' => $plan->id,
            'status' => SubscriptionStatus::Active->value,
            'billing_cycle' => BillingCycle::Monthly->value,
            'current_period_starts_at' => now()->subMonth()->toDateTimeString(),
            'current_period_ends_at' => now()->subDays(10)->toDateTimeString(),
        ]);

        $this->artisan('subscriptions:enforce-lifecycle')->assertSuccessful();

        $invoice = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('subscription_id', $subscription->id)
            ->firstOrFail();

        $invoice->forceFill(['due_date' => now()->subDay()->toDateString()])->save();

        $this->artisan('subscriptions:enforce-lifecycle')->assertSuccessful();

        $invoice->refresh();
        $this->assertSame(SubscriptionInvoiceStatus::Overdue->value, $invoice->status->value);
    }
}
