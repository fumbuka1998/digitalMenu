<?php

namespace Tests\Feature\Notifications;

use App\Enums\BillingCycle;
use App\Enums\SubscriptionInvoiceStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\TenantStatus;
use App\Models\Restaurant;
use App\Models\Role;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionTransaction;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Notifications\Billing\SubscriptionInvoiceDueSoon;
use App\Notifications\Billing\SubscriptionInvoiceIssued;
use App\Notifications\Billing\SubscriptionInvoiceOverdue;
use App\Notifications\Billing\SubscriptionInvoicePaid;
use App\Notifications\Billing\SubscriptionInvoicePaymentSubmitted;
use App\Support\Subscriptions\SubscriptionInvoiceService;
use App\Support\Subscriptions\SubscriptionService;
use App\Support\Tenancy\TenantScope;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SubscriptionFeatureSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Database\Seeders\SystemRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingNotificationTest extends TestCase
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

    public function test_issuing_invoice_notifies_billing_managers(): void
    {
        [$tenant, $owner] = $this->workspace();
        $plan = SubscriptionPlan::where('code', 'starter')->firstOrFail();

        app(SubscriptionService::class)->assign($tenant, [
            'plan_id' => $plan->id,
            'status' => SubscriptionStatus::Active->value,
            'billing_cycle' => BillingCycle::Monthly->value,
        ], $owner);

        $invoice = app(SubscriptionInvoiceService::class)->generateForCurrentSubscription($tenant, ['issue' => true], $owner);

        $owner->refresh();
        $notification = $owner->notifications()->where('type', SubscriptionInvoiceIssued::class)->first();

        $this->assertNotNull($notification);
        $this->assertSame($invoice->invoice_number, $notification->data['invoice_number'] ?? null);
    }

    public function test_overdue_sync_is_idempotent_for_notifications(): void
    {
        [$tenant, $owner] = $this->workspace();
        $plan = SubscriptionPlan::where('code', 'starter')->firstOrFail();
        $service = app(SubscriptionService::class);

        $subscription = $service->assign($tenant, [
            'plan_id' => $plan->id,
            'status' => SubscriptionStatus::PastDue->value,
            'billing_cycle' => BillingCycle::Monthly->value,
            'current_period_starts_at' => now()->subMonth()->toDateTimeString(),
            'current_period_ends_at' => now()->subDay()->toDateTimeString(),
            'grace_ends_at' => now()->addDays(5)->toDateTimeString(),
        ], $owner);

        $invoice = app(SubscriptionInvoiceService::class)->generateForCurrentSubscription($tenant, ['issue' => true], $owner);
        $invoice->forceFill([
            'status' => SubscriptionInvoiceStatus::Issued->value,
            'due_date' => now()->subDay()->toDateString(),
            'balance_due' => $invoice->total,
            'amount_paid' => '0.00',
        ])->save();

        $this->artisan('subscriptions:enforce-lifecycle')->assertSuccessful();
        $this->artisan('subscriptions:enforce-lifecycle')->assertSuccessful();

        $owner->refresh();
        $count = $owner->notifications()->where('type', SubscriptionInvoiceOverdue::class)->count();
        $this->assertSame(1, $count);
    }

    public function test_payment_submission_and_settlement_notify_owner(): void
    {
        [$tenant, $owner] = $this->workspace();
        $plan = SubscriptionPlan::where('code', 'starter')->firstOrFail();
        $service = app(SubscriptionService::class);

        $service->assign($tenant, [
            'plan_id' => $plan->id,
            'status' => SubscriptionStatus::PastDue->value,
            'billing_cycle' => BillingCycle::Monthly->value,
            'current_period_starts_at' => now()->subMonth()->toDateTimeString(),
            'current_period_ends_at' => now()->subDay()->toDateTimeString(),
            'grace_ends_at' => now()->addDays(5)->toDateTimeString(),
        ], $owner);

        $invoice = app(SubscriptionInvoiceService::class)->generateForCurrentSubscription($tenant, ['issue' => true], $owner);

        $this->actingAs($owner)->post("/{$tenant->slug}/subscription/invoices/{$invoice->public_id}/pay", [
            'amount' => '15000.00',
            'payment_provider' => 'bank',
            'provider_reference' => 'NOTIF-REF-1',
        ])->assertRedirect();

        $owner->refresh();
        $this->assertSame(1, $owner->notifications()->where('type', SubscriptionInvoicePaymentSubmitted::class)->count());

        $txn = SubscriptionTransaction::withoutGlobalScope(TenantScope::class)
            ->where('provider_reference', 'NOTIF-REF-1')
            ->firstOrFail();

        $admin = User::factory()->create();
        $admin->platformRoles()->attach(Role::where('slug', 'platform-super-admin')->first());
        $this->actingAs($admin)->patch(route('platform.subscriptions.transactions.update', [$tenant, $txn->public_id]), [
            'status' => 'succeeded',
        ])->assertRedirect();

        $owner->refresh();
        $this->assertSame(1, $owner->notifications()->where('type', SubscriptionInvoicePaid::class)->count());
    }

    public function test_due_soon_reminder_is_emitted_and_idempotent(): void
    {
        [$tenant, $owner] = $this->workspace();
        $plan = SubscriptionPlan::where('code', 'starter')->firstOrFail();

        app(SubscriptionService::class)->assign($tenant, [
            'plan_id' => $plan->id,
            'status' => SubscriptionStatus::Active->value,
            'billing_cycle' => BillingCycle::Monthly->value,
        ], $owner);

        $invoice = app(SubscriptionInvoiceService::class)->generateForCurrentSubscription($tenant, ['issue' => true], $owner);
        $invoice->forceFill([
            'due_date' => now()->addDays(2)->toDateString(),
            'balance_due' => $invoice->total,
            'amount_paid' => '0.00',
            'status' => SubscriptionInvoiceStatus::Issued->value,
        ])->save();

        $this->artisan('subscriptions:enforce-lifecycle')->assertSuccessful();
        $this->artisan('subscriptions:enforce-lifecycle')->assertSuccessful();

        $owner->refresh();
        $this->assertSame(
            1,
            $owner->notifications()->where('type', SubscriptionInvoiceDueSoon::class)->count()
        );
    }
}
