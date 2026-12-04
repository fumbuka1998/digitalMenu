<?php

namespace Tests\Feature\Invoices;

use App\Enums\BillingCycle;
use App\Enums\SubscriptionInvoiceStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\SubscriptionTransactionStatus;
use App\Enums\SubscriptionTransactionType;
use App\Enums\TenantStatus;
use App\Models\Restaurant;
use App\Models\Role;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionTransaction;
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

class SubscriptionInvoiceTest extends TestCase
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

    public function test_platform_admin_can_generate_and_view_invoice(): void
    {
        $admin = $this->platformAdmin();
        [$tenant] = $this->workspaceWithSubscription();

        $response = $this->actingAs($admin)->post("/platform/subscriptions/{$tenant->public_id}/invoices", [
            'issue' => '1',
        ]);

        $invoice = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->firstOrFail();
        $response->assertRedirect(route('platform.subscriptions.invoices.show', [$tenant, $invoice]));

        $this->assertSame(SubscriptionInvoiceStatus::Issued->value, $invoice->status->value);
        $this->assertStringStartsWith('SS-INV-', $invoice->invoice_number);
        $this->assertSame('15000.00', (string) $invoice->total);
        $this->assertSame(1, $invoice->items()->count());

        $this->actingAs($admin)
            ->get(route('platform.subscriptions.invoices.show', [$tenant, $invoice]))
            ->assertOk()
            ->assertSee($invoice->invoice_number)
            ->assertSee('Issued');
    }

    public function test_invoice_generation_for_current_period_is_idempotent(): void
    {
        $admin = $this->platformAdmin();
        [$tenant] = $this->workspaceWithSubscription();

        $this->actingAs($admin)->post("/platform/subscriptions/{$tenant->public_id}/invoices", ['issue' => '1'])->assertRedirect();
        $this->actingAs($admin)->post("/platform/subscriptions/{$tenant->public_id}/invoices", ['issue' => '1'])->assertRedirect();

        $invoices = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->orderBy('id')
            ->get();

        $this->assertCount(1, $invoices);
        $this->assertStringStartsWith('SS-INV-', $invoices->first()->invoice_number);
        $this->assertSame(SubscriptionInvoiceStatus::Issued->value, $invoices->first()->status->value);
    }

    public function test_tenant_can_view_issued_invoice_and_payment_state_syncs(): void
    {
        [$tenant, $owner] = $this->workspaceWithSubscription();
        $admin = $this->platformAdmin();

        $this->actingAs($admin)->post("/platform/subscriptions/{$tenant->public_id}/invoices", ['issue' => '1'])->assertRedirect();
        $invoice = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->firstOrFail();

        app(SubscriptionService::class)->recordTransaction($tenant, [
            'transaction_type' => SubscriptionTransactionType::Charge->value,
            'amount' => '15000.00',
            'status' => SubscriptionTransactionStatus::Succeeded->value,
            'provider_reference' => 'INV-PAY-1',
            'metadata' => [
                'invoice_id' => $invoice->id,
                'invoice_public_id' => $invoice->public_id,
                'invoice_number' => $invoice->invoice_number,
            ],
        ], $admin);

        $this->actingAs($owner)
            ->get("/{$tenant->slug}/subscription/invoices")
            ->assertOk()
            ->assertSee($invoice->invoice_number);

        $this->actingAs($owner)
            ->get("/{$tenant->slug}/subscription/invoices/{$invoice->public_id}")
            ->assertOk()
            ->assertSee($invoice->invoice_number)
            ->assertSee('Paid');

        $this->actingAs($owner)
            ->get("/{$tenant->slug}/subscription/invoices/{$invoice->public_id}/print")
            ->assertOk()
            ->assertSee($invoice->invoice_number)
            ->assertSee('Bill To');

        $this->actingAs($admin)
            ->get(route('platform.subscriptions.invoices.print', [$tenant, $invoice]))
            ->assertOk()
            ->assertSee($invoice->invoice_number);

        $invoice->refresh();
        $this->assertSame(SubscriptionInvoiceStatus::Paid->value, $invoice->status->value);
        $this->assertSame('0.00', (string) $invoice->balance_due);
    }

    public function test_tenant_can_submit_manual_invoice_payment_pending_verification(): void
    {
        [$tenant, $owner] = $this->workspaceWithSubscription();
        $admin = $this->platformAdmin();

        $this->actingAs($admin)->post("/platform/subscriptions/{$tenant->public_id}/invoices", ['issue' => '1'])->assertRedirect();
        $invoice = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->firstOrFail();

        $response = $this->actingAs($owner)->post("/{$tenant->slug}/subscription/invoices/{$invoice->public_id}/pay", [
            'amount' => '15000.00',
            'payment_provider' => 'bank_transfer',
            'provider_reference' => 'BANK-REF-001',
            'notes' => 'Paid via bank',
        ]);

        $response->assertRedirect("/{$tenant->slug}/subscription/invoices/{$invoice->public_id}");

        $txn = SubscriptionTransaction::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('provider_reference', 'BANK-REF-001')
            ->firstOrFail();

        $this->assertSame(SubscriptionTransactionStatus::Pending->value, $txn->status->value);
        $this->assertSame(SubscriptionTransactionType::Charge->value, $txn->transaction_type->value);
        $this->assertSame('15000.00', (string) $txn->amount);
        $this->assertSame($invoice->id, $txn->metadata['invoice_id'] ?? null);

        $this->actingAs($owner)
            ->get("/{$tenant->slug}/subscription/invoices/{$invoice->public_id}")
            ->assertOk()
            ->assertSee('Issued')
            ->assertSee('15000.00');

        $this->actingAs($owner)
            ->get("/{$tenant->slug}/subscription/billing")
            ->assertOk()
            ->assertSee($txn->transaction_number)
            ->assertSee('BANK-REF-001');

        $this->actingAs($admin)->patch(route('platform.subscriptions.transactions.update', [$tenant, $txn->public_id]), [
            'status' => SubscriptionTransactionStatus::Succeeded->value,
            'provider_reference' => 'BANK-REF-001',
        ])->assertRedirect(route('platform.subscriptions.show', $tenant));

        $this->actingAs($owner)
            ->get("/{$tenant->slug}/subscription/invoices/{$invoice->public_id}")
            ->assertOk()
            ->assertSee('Paid');

        $invoice->refresh();
        $this->assertSame(SubscriptionInvoiceStatus::Paid->value, $invoice->status->value);
        $this->assertSame('0.00', (string) $invoice->balance_due);
    }

    public function test_invoice_payment_submission_requires_manage_permission_and_valid_amount(): void
    {
        [$tenant, $owner] = $this->workspaceWithSubscription();
        $admin = $this->platformAdmin();

        $cashier = User::factory()->create();
        $membership = TenantMembership::factory()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $cashier->id,
        ]);
        $membership->roles()->attach(Role::where('slug', 'cashier')->first(), ['tenant_id' => $tenant->id]);

        $this->actingAs($admin)->post("/platform/subscriptions/{$tenant->public_id}/invoices", ['issue' => '1'])->assertRedirect();
        $invoice = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->firstOrFail();

        $this->actingAs($cashier)->post("/{$tenant->slug}/subscription/invoices/{$invoice->public_id}/pay", [
            'amount' => '15000.00',
        ])->assertForbidden();

        $this->actingAs($owner)->post("/{$tenant->slug}/subscription/invoices/{$invoice->public_id}/pay", [
            'amount' => '20000.00',
        ])->assertSessionHasErrors('amount');

        $this->assertSame(0, SubscriptionTransaction::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('metadata->invoice_id', $invoice->id)
            ->count());
    }

    public function test_invoice_becomes_overdue_when_past_due_on_sync(): void
    {
        [$tenant, $owner] = $this->workspaceWithSubscription();
        $admin = $this->platformAdmin();

        $this->actingAs($admin)->post("/platform/subscriptions/{$tenant->public_id}/invoices", ['issue' => '1'])->assertRedirect();
        $invoice = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->firstOrFail();

        $invoice->forceFill(['due_date' => now()->subDay()->toDateString()])->save();

        $this->actingAs($owner)
            ->get("/{$tenant->slug}/subscription/invoices/{$invoice->public_id}")
            ->assertOk()
            ->assertSee('Overdue');

        $invoice->refresh();
        $this->assertSame(SubscriptionInvoiceStatus::Overdue->value, $invoice->status->value);
        $this->assertSame('15000.00', (string) $invoice->balance_due);
    }

    public function test_verified_invoice_payment_renews_subscription_period(): void
    {
        [$tenant, $owner] = $this->workspaceWithSubscription();
        $admin = $this->platformAdmin();
        $service = app(SubscriptionService::class);

        $subscription = $service->currentForTenant($tenant);
        $periodStart = now()->subMonth();
        $periodEnd = now()->subDay();
        $subscription->forceFill([
            'status' => SubscriptionStatus::PastDue->value,
            'current_period_starts_at' => $periodStart,
            'current_period_ends_at' => $periodEnd,
            'grace_ends_at' => now()->addDays(6),
        ])->save();

        $this->actingAs($admin)->post("/platform/subscriptions/{$tenant->public_id}/invoices", ['issue' => '1'])->assertRedirect();
        $invoice = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->firstOrFail();

        $this->actingAs($owner)->post("/{$tenant->slug}/subscription/invoices/{$invoice->public_id}/pay", [
            'amount' => '15000.00',
            'payment_provider' => 'bank_transfer',
            'provider_reference' => 'RENEW-REF-001',
        ])->assertRedirect();

        $txn = SubscriptionTransaction::withoutGlobalScope(TenantScope::class)
            ->where('provider_reference', 'RENEW-REF-001')
            ->firstOrFail();

        $this->actingAs($admin)->patch(route('platform.subscriptions.transactions.update', [$tenant, $txn->public_id]), [
            'status' => SubscriptionTransactionStatus::Succeeded->value,
        ])->assertRedirect(route('platform.subscriptions.show', $tenant));

        $invoice->refresh();
        $subscription->refresh();

        $this->assertSame(SubscriptionInvoiceStatus::Paid->value, $invoice->status->value);
        $this->assertSame(SubscriptionStatus::Active->value, $subscription->status->value);
        $this->assertNull($subscription->grace_ends_at);
        $this->assertSame($periodEnd->copy()->startOfSecond()->toDateTimeString(), $subscription->current_period_starts_at?->copy()->startOfSecond()->toDateTimeString());
        $this->assertTrue($subscription->current_period_ends_at->gt($subscription->current_period_starts_at));

        $this->assertSame(1, SubscriptionInvoice::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('subscription_id', $subscription->id)
            ->count());
    }

    public function test_platform_can_void_unpaid_invoice_and_tenant_cannot_pay_voided_invoice(): void
    {
        [$tenant, $owner] = $this->workspaceWithSubscription();
        $admin = $this->platformAdmin();

        $this->actingAs($admin)->post("/platform/subscriptions/{$tenant->public_id}/invoices", ['issue' => '1'])->assertRedirect();
        $invoice = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->firstOrFail();

        $this->actingAs($admin)->post(route('platform.subscriptions.invoices.void', [$tenant, $invoice]), [
            'reason' => 'Generated in error',
        ])->assertRedirect(route('platform.subscriptions.invoices.show', [$tenant, $invoice]));

        $invoice->refresh();
        $this->assertSame(SubscriptionInvoiceStatus::Void->value, $invoice->status->value);
        $this->assertNotNull($invoice->voided_at);
        $this->assertStringContainsString('Generated in error', (string) $invoice->notes);

        $this->actingAs($owner)->post("/{$tenant->slug}/subscription/invoices/{$invoice->public_id}/pay", [
            'amount' => '15000.00',
        ])->assertNotFound();
    }

    public function test_duplicate_provider_reference_is_rejected_for_same_invoice(): void
    {
        [$tenant, $owner] = $this->workspaceWithSubscription();
        $admin = $this->platformAdmin();

        $this->actingAs($admin)->post("/platform/subscriptions/{$tenant->public_id}/invoices", ['issue' => '1'])->assertRedirect();
        $invoice = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->firstOrFail();

        $this->actingAs($owner)->post("/{$tenant->slug}/subscription/invoices/{$invoice->public_id}/pay", [
            'amount' => '5000.00',
            'provider_reference' => 'DUP-REF-1',
        ])->assertRedirect();

        $this->actingAs($owner)->post("/{$tenant->slug}/subscription/invoices/{$invoice->public_id}/pay", [
            'amount' => '5000.00',
            'provider_reference' => 'DUP-REF-1',
        ])->assertSessionHasErrors('provider_reference');

        $this->assertSame(1, SubscriptionTransaction::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('provider_reference', 'DUP-REF-1')
            ->count());
    }

    public function test_recording_succeeded_linked_transaction_settles_invoice_and_can_renew(): void
    {
        [$tenant] = $this->workspaceWithSubscription();
        $admin = $this->platformAdmin();
        $service = app(SubscriptionService::class);

        $subscription = $service->currentForTenant($tenant);
        $periodEnd = now()->subDay();
        $subscription->forceFill([
            'status' => SubscriptionStatus::PastDue->value,
            'current_period_starts_at' => now()->subMonth(),
            'current_period_ends_at' => $periodEnd,
            'grace_ends_at' => now()->addDays(5),
        ])->save();

        $this->actingAs($admin)->post("/platform/subscriptions/{$tenant->public_id}/invoices", ['issue' => '1'])->assertRedirect();
        $invoice = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->firstOrFail();

        $service->recordTransaction($tenant, [
            'transaction_type' => SubscriptionTransactionType::Charge->value,
            'amount' => '15000.00',
            'status' => SubscriptionTransactionStatus::Succeeded->value,
            'provider_reference' => 'DIRECT-SETTLE-1',
            'metadata' => [
                'invoice_id' => $invoice->id,
                'invoice_public_id' => $invoice->public_id,
                'invoice_number' => $invoice->invoice_number,
            ],
        ], $admin);

        $invoice->refresh();
        $subscription->refresh();

        $this->assertSame(SubscriptionInvoiceStatus::Paid->value, $invoice->status->value);
        $this->assertSame(SubscriptionStatus::Active->value, $subscription->status->value);
        $this->assertTrue($subscription->current_period_ends_at->gt($periodEnd));
    }

    public function test_platform_can_record_refund_against_paid_invoice_and_balance_updates(): void
    {
        [$tenant] = $this->workspaceWithSubscription();
        $admin = $this->platformAdmin();

        $this->actingAs($admin)->post("/platform/subscriptions/{$tenant->public_id}/invoices", ['issue' => '1'])->assertRedirect();
        $invoice = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->firstOrFail();

        app(SubscriptionService::class)->recordTransaction($tenant, [
            'transaction_type' => SubscriptionTransactionType::Charge->value,
            'amount' => '15000.00',
            'status' => SubscriptionTransactionStatus::Succeeded->value,
            'provider_reference' => 'PAY-FOR-REFUND-1',
            'metadata' => [
                'invoice_id' => $invoice->id,
                'invoice_public_id' => $invoice->public_id,
                'invoice_number' => $invoice->invoice_number,
            ],
        ], $admin);

        $invoice->refresh();
        $this->assertSame(SubscriptionInvoiceStatus::Paid->value, $invoice->status->value);

        $response = $this->actingAs($admin)->post(route('platform.subscriptions.transactions.store', $tenant), [
            'transaction_type' => SubscriptionTransactionType::Refund->value,
            'amount' => '5000.00',
            'currency' => 'TZS',
            'status' => SubscriptionTransactionStatus::Succeeded->value,
            'provider_reference' => 'REFUND-1',
            'invoice_public_id' => $invoice->public_id,
            'reason' => 'Partial refund',
        ]);

        $response->assertRedirect(route('platform.subscriptions.show', $tenant));
        $response->assertSessionHasNoErrors();

        $refund = SubscriptionTransaction::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('provider_reference', 'REFUND-1')
            ->firstOrFail();

        $this->assertSame(SubscriptionTransactionType::Refund->value, $refund->transaction_type->value);
        $this->assertSame(SubscriptionTransactionStatus::Succeeded->value, $refund->status->value);

        $invoice->refresh();
        $this->assertSame(SubscriptionInvoiceStatus::PartiallyPaid->value, $invoice->status->value);
        $this->assertSame('10000.00', (string) $invoice->amount_paid);
        $this->assertSame('5000.00', (string) $invoice->balance_due);
    }

    public function test_refund_cannot_exceed_refundable_invoice_amount(): void
    {
        [$tenant] = $this->workspaceWithSubscription();
        $admin = $this->platformAdmin();

        $this->actingAs($admin)->post("/platform/subscriptions/{$tenant->public_id}/invoices", ['issue' => '1'])->assertRedirect();
        $invoice = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->firstOrFail();

        app(SubscriptionService::class)->recordTransaction($tenant, [
            'transaction_type' => SubscriptionTransactionType::Charge->value,
            'amount' => '15000.00',
            'status' => SubscriptionTransactionStatus::Succeeded->value,
            'metadata' => [
                'invoice_id' => $invoice->id,
                'invoice_public_id' => $invoice->public_id,
                'invoice_number' => $invoice->invoice_number,
            ],
        ], $admin);

        $response = $this->actingAs($admin)->from(route('platform.subscriptions.show', $tenant))->post(route('platform.subscriptions.transactions.store', $tenant), [
            'transaction_type' => SubscriptionTransactionType::Refund->value,
            'amount' => '20000.00',
            'currency' => 'TZS',
            'status' => SubscriptionTransactionStatus::Succeeded->value,
            'invoice_public_id' => $invoice->public_id,
        ]);

        $response->assertRedirect(route('platform.subscriptions.show', $tenant));
        $response->assertSessionHasErrors('amount');

        $this->assertSame(0, SubscriptionTransaction::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('transaction_type', SubscriptionTransactionType::Refund->value)
            ->count());
    }

    public function test_platform_can_record_credit_adjustment_to_settle_invoice_balance(): void
    {
        [$tenant] = $this->workspaceWithSubscription();
        $admin = $this->platformAdmin();

        $this->actingAs($admin)->post("/platform/subscriptions/{$tenant->public_id}/invoices", ['issue' => '1'])->assertRedirect();
        $invoice = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->firstOrFail();

        $response = $this->actingAs($admin)->post(route('platform.subscriptions.transactions.store', $tenant), [
            'transaction_type' => SubscriptionTransactionType::Adjustment->value,
            'amount' => '15000.00',
            'currency' => 'TZS',
            'status' => SubscriptionTransactionStatus::Succeeded->value,
            'invoice_public_id' => $invoice->public_id,
            'adjustment_direction' => 'credit',
            'reason' => 'Courtesy credit',
        ]);

        $response->assertRedirect(route('platform.subscriptions.show', $tenant));
        $response->assertSessionHasNoErrors();

        $invoice->refresh();
        $this->assertSame(SubscriptionInvoiceStatus::Paid->value, $invoice->status->value);
        $this->assertSame('15000.00', (string) $invoice->amount_paid);
        $this->assertSame('0.00', (string) $invoice->balance_due);
    }

    public function test_tenant_and_platform_can_download_invoice_html(): void
    {
        [$tenant, $owner] = $this->workspaceWithSubscription();
        $admin = $this->platformAdmin();

        $this->actingAs($admin)->post("/platform/subscriptions/{$tenant->public_id}/invoices", ['issue' => '1'])->assertRedirect();
        $invoice = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->firstOrFail();

        $this->actingAs($owner)
            ->get("/{$tenant->slug}/subscription/invoices/{$invoice->public_id}/download")
            ->assertOk()
            ->assertHeader('content-type', 'text/html; charset=UTF-8')
            ->assertDownload($invoice->invoice_number.'.html');

        $this->actingAs($admin)
            ->get(route('platform.subscriptions.invoices.download', [$tenant, $invoice]))
            ->assertOk()
            ->assertHeader('content-type', 'text/html; charset=UTF-8')
            ->assertDownload($invoice->invoice_number.'.html');
    }
}
