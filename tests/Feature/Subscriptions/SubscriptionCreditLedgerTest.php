<?php

namespace Tests\Feature\Subscriptions;

use App\Enums\BillingCycle;
use App\Enums\SubscriptionInvoiceStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\SubscriptionTransactionStatus;
use App\Enums\SubscriptionTransactionType;
use App\Enums\TenantStatus;
use App\Models\Restaurant;
use App\Models\Role;
use App\Models\SubscriptionCreditLedgerEntry;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionTransaction;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\Subscriptions\SubscriptionCreditLedgerService;
use App\Support\Subscriptions\SubscriptionCreditNoteService;
use App\Support\Subscriptions\SubscriptionInvoiceService;
use App\Support\Subscriptions\SubscriptionService;
use App\Support\Tenancy\TenantScope;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SubscriptionFeatureSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Database\Seeders\SystemRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionCreditLedgerTest extends TestCase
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

    private function paidInvoiceWithCredit(Tenant $tenant, User $admin, string $creditAmount = '5000.00'): array
    {
        $invoice = app(SubscriptionInvoiceService::class)->generateForCurrentSubscription($tenant, ['issue' => true], $admin);

        app(SubscriptionService::class)->recordTransaction($tenant, [
            'transaction_type' => SubscriptionTransactionType::Charge->value,
            'amount' => $invoice->total,
            'currency' => $invoice->currency,
            'status' => SubscriptionTransactionStatus::Succeeded->value,
            'paid_at' => now()->toDateTimeString(),
            'payment_provider' => 'manual',
            'metadata' => [
                'invoice_id' => $invoice->id,
                'invoice_public_id' => $invoice->public_id,
                'invoice_number' => $invoice->invoice_number,
            ],
        ], $admin);

        $invoice = app(SubscriptionInvoiceService::class)->syncPaymentState($invoice->fresh());

        app(SubscriptionCreditNoteService::class)->createForInvoice($invoice, [
            'total' => $creditAmount,
            'reason' => 'Refund to credit',
            'issue' => true,
        ], $admin);

        return [$invoice->fresh(), $creditAmount];
    }

    public function test_refund_due_credit_note_creates_ledger_entry_and_balance(): void
    {
        $admin = $this->platformAdmin();
        [$tenant] = $this->workspaceWithSubscription();

        [$paidInvoice] = $this->paidInvoiceWithCredit($tenant, $admin, '5000.00');

        $entry = SubscriptionCreditLedgerEntry::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('entry_type', 'credit_issued')
            ->firstOrFail();

        $this->assertSame('5000.00', (string) $entry->amount);
        $this->assertSame('5000.00', (string) $entry->balance_after);
        $this->assertSame($paidInvoice->id, $entry->subscription_invoice_id);

        $balance = app(SubscriptionCreditLedgerService::class)->balanceFor($tenant);
        $this->assertSame(5000.0, $balance['balance']);
    }

    public function test_platform_can_apply_account_credit_to_outstanding_invoice(): void
    {
        $admin = $this->platformAdmin();
        [$tenant] = $this->workspaceWithSubscription();

        $this->paidInvoiceWithCredit($tenant, $admin, '5000.00');

        $outstanding = app(SubscriptionInvoiceService::class)->generateForCurrentSubscription($tenant, ['issue' => true], $admin);
        $this->assertSame('15000.00', (string) $outstanding->balance_due);

        $response = $this->actingAs($admin)->post(route('platform.subscriptions.invoices.apply-credit', [$tenant, $outstanding]), [
            'amount' => '5000.00',
            'notes' => 'Apply available credit',
        ]);

        $response->assertRedirect(route('platform.subscriptions.invoices.show', [$tenant, $outstanding]));
        $response->assertSessionHas('status');

        $outstanding->refresh();
        $this->assertSame(SubscriptionInvoiceStatus::PartiallyPaid->value, $outstanding->status->value);
        $this->assertSame('5000.00', (string) $outstanding->amount_paid);
        $this->assertSame('10000.00', (string) $outstanding->balance_due);

        $txn = SubscriptionTransaction::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('transaction_type', SubscriptionTransactionType::Adjustment->value)
            ->where('payment_provider', 'account_credit')
            ->where('metadata->invoice_id', $outstanding->id)
            ->firstOrFail();

        $this->assertSame(SubscriptionTransactionStatus::Succeeded->value, $txn->status->value);
        $this->assertSame('5000.00', (string) $txn->amount);
        $this->assertTrue($txn->metadata['affects_invoice_balance'] ?? false);
        $this->assertSame('tenant_credit_application', $txn->metadata['source'] ?? null);

        $entry = SubscriptionCreditLedgerEntry::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('entry_type', 'credit_applied')
            ->where('subscription_invoice_id', $outstanding->id)
            ->firstOrFail();

        $this->assertSame('-5000.00', (string) $entry->amount);
        $this->assertSame('0.00', (string) $entry->balance_after);
        $this->assertSame($txn->id, $entry->subscription_transaction_id);

        $balance = app(SubscriptionCreditLedgerService::class)->balanceFor($tenant);
        $this->assertSame(0.0, $balance['balance']);

        $this->actingAs($admin)
            ->get(route('platform.subscriptions.invoices.show', [$tenant, $outstanding]))
            ->assertOk()
            ->assertSee('Account credit applied')
            ->assertDontSee('Apply account credit');
    }

    public function test_tenant_owner_can_apply_account_credit_to_outstanding_invoice(): void
    {
        $admin = $this->platformAdmin();
        [$tenant, $owner] = $this->workspaceWithSubscription();

        $this->paidInvoiceWithCredit($tenant, $admin, '3000.00');

        $outstanding = app(SubscriptionInvoiceService::class)->generateForCurrentSubscription($tenant, ['issue' => true], $admin);

        $response = $this->actingAs($owner)->post("/{$tenant->slug}/subscription/invoices/{$outstanding->public_id}/apply-credit", [
            'amount' => '3000.00',
        ]);

        $response->assertRedirect("/{$tenant->slug}/subscription/invoices/{$outstanding->public_id}");
        $response->assertSessionHas('status');

        $outstanding->refresh();
        $this->assertSame('12000.00', (string) $outstanding->balance_due);
        $this->assertSame(0.0, app(SubscriptionCreditLedgerService::class)->balanceFor($tenant)['balance']);

        $this->actingAs($owner)
            ->get("/{$tenant->slug}/subscription/billing")
            ->assertOk()
            ->assertSee('Account Credit')
            ->assertSee('Credit Ledger');
    }

    public function test_apply_credit_is_capped_by_balance_and_invoice_due(): void
    {
        $admin = $this->platformAdmin();
        [$tenant] = $this->workspaceWithSubscription();

        $this->paidInvoiceWithCredit($tenant, $admin, '2000.00');
        $outstanding = app(SubscriptionInvoiceService::class)->generateForCurrentSubscription($tenant, ['issue' => true], $admin);

        $this->actingAs($admin)
            ->from(route('platform.subscriptions.invoices.show', [$tenant, $outstanding]))
            ->post(route('platform.subscriptions.invoices.apply-credit', [$tenant, $outstanding]), ['amount' => '3000.00'])
            ->assertRedirect(route('platform.subscriptions.invoices.show', [$tenant, $outstanding]))
            ->assertSessionHasErrors('amount');

        $this->assertSame('15000.00', (string) $outstanding->fresh()->balance_due);
        $this->assertSame(2000.0, app(SubscriptionCreditLedgerService::class)->balanceFor($tenant)['balance']);

        // Apply partial, then ensure cannot over-apply against remaining due when balance larger
        $this->paidInvoiceWithCredit($tenant, $admin, '15000.00'); // balance now 17000
        $this->actingAs($admin)->post(route('platform.subscriptions.invoices.apply-credit', [$tenant, $outstanding]), ['amount' => '16000.00'])
            ->assertRedirect(route('platform.subscriptions.invoices.show', [$tenant, $outstanding]))
            ->assertSessionHasErrors('amount');

        $this->assertSame('15000.00', (string) $outstanding->fresh()->balance_due);
    }

    public function test_apply_credit_defaults_to_max_applicable_and_can_fully_settle(): void
    {
        $admin = $this->platformAdmin();
        [$tenant] = $this->workspaceWithSubscription();

        $this->paidInvoiceWithCredit($tenant, $admin, '15000.00');
        $outstanding = app(SubscriptionInvoiceService::class)->generateForCurrentSubscription($tenant, ['issue' => true], $admin);

        $this->actingAs($admin)->post(route('platform.subscriptions.invoices.apply-credit', [$tenant, $outstanding]), [])
            ->assertRedirect(route('platform.subscriptions.invoices.show', [$tenant, $outstanding]))
            ->assertSessionHas('status');

        $outstanding->refresh();
        $this->assertSame(SubscriptionInvoiceStatus::Paid->value, $outstanding->status->value);
        $this->assertSame('0.00', (string) $outstanding->balance_due);
        $this->assertSame('15000.00', (string) $outstanding->amount_paid);
        $this->assertSame(0.0, app(SubscriptionCreditLedgerService::class)->balanceFor($tenant)['balance']);
    }

    public function test_cannot_apply_credit_without_balance_or_to_ineligible_invoice(): void
    {
        $admin = $this->platformAdmin();
        [$tenant] = $this->workspaceWithSubscription();

        $outstanding = app(SubscriptionInvoiceService::class)->generateForCurrentSubscription($tenant, ['issue' => true], $admin);

        $this->actingAs($admin)
            ->from(route('platform.subscriptions.invoices.show', [$tenant, $outstanding]))
            ->post(route('platform.subscriptions.invoices.apply-credit', [$tenant, $outstanding]), ['amount' => '100.00'])
            ->assertRedirect(route('platform.subscriptions.invoices.show', [$tenant, $outstanding]))
            ->assertSessionHasErrors('amount');

        $this->paidInvoiceWithCredit($tenant, $admin, '1000.00');

        // voided invoice should be rejected
        $voidTarget = app(SubscriptionInvoiceService::class)->generateForCurrentSubscription($tenant, ['issue' => false], $admin);
        $voidTarget->forceFill(['status' => SubscriptionInvoiceStatus::Void->value])->save();

        $this->actingAs($admin)
            ->from(route('platform.subscriptions.show', $tenant))
            ->post(route('platform.subscriptions.invoices.apply-credit', [$tenant, $voidTarget]), ['amount' => '100.00'])
            ->assertRedirect(route('platform.subscriptions.invoices.show', [$tenant, $voidTarget]))
            ->assertSessionHasErrors('invoice');
    }
}
