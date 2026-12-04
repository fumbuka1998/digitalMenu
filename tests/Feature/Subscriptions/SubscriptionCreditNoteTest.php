<?php

namespace Tests\Feature\Subscriptions;

use App\Enums\BillingCycle;
use App\Enums\SubscriptionCreditNoteStatus;
use App\Enums\SubscriptionInvoiceStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\SubscriptionTransactionStatus;
use App\Enums\SubscriptionTransactionType;
use App\Enums\TenantStatus;
use App\Models\Restaurant;
use App\Models\Role;
use App\Models\SubscriptionCreditLedgerEntry;
use App\Models\SubscriptionCreditNote;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionTransaction;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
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

class SubscriptionCreditNoteTest extends TestCase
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

    public function test_platform_can_issue_credit_note_and_settle_invoice_balance(): void
    {
        $admin = $this->platformAdmin();
        [$tenant] = $this->workspaceWithSubscription();

        $invoice = app(SubscriptionInvoiceService::class)->generateForCurrentSubscription($tenant, ['issue' => true], $admin);
        $this->assertSame('15000.00', (string) $invoice->balance_due);

        $response = $this->actingAs($admin)->post(route('platform.subscriptions.credit-notes.store', [$tenant, $invoice]), [
            'total' => '15000.00',
            'reason' => 'Billing correction',
            'issue' => '1',
        ]);

        $creditNote = SubscriptionCreditNote::withoutGlobalScope(TenantScope::class)->where('subscription_invoice_id', $invoice->id)->firstOrFail();
        $response->assertRedirect(route('platform.subscriptions.credit-notes.show', [$tenant, $creditNote]));
        $response->assertSessionHas('status');

        $creditNote->refresh()->load('items');
        $invoice->refresh()->load('items');

        $this->assertSame(SubscriptionCreditNoteStatus::Issued->value, $creditNote->status->value);
        $this->assertStringStartsWith('SS-CN-', $creditNote->credit_note_number);
        $this->assertSame(SubscriptionInvoiceStatus::Paid->value, $invoice->status->value);
        $this->assertSame('0.00', (string) $invoice->balance_due);

        $this->assertCount($invoice->items->count(), $creditNote->items);
        $this->assertSame('15000.00', number_format((float) $creditNote->items->sum('line_total'), 2, '.', ''));
        $this->assertNotNull($creditNote->items->first()?->subscription_invoice_item_id);
        $this->assertSame($invoice->items->first()?->description, $creditNote->items->first()?->description);

        $txn = SubscriptionTransaction::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('transaction_type', SubscriptionTransactionType::Adjustment->value)
            ->where('provider_reference', $creditNote->credit_note_number)
            ->firstOrFail();

        $this->assertSame('credit', $txn->metadata['direction'] ?? null);
        $this->assertSame($invoice->id, $txn->metadata['invoice_id'] ?? null);
        $this->assertSame($creditNote->id, $txn->metadata['credit_note_id'] ?? null);

        $this->actingAs($admin)
            ->get(route('platform.subscriptions.credit-notes.show', [$tenant, $creditNote]))
            ->assertOk()
            ->assertSee($creditNote->credit_note_number)
            ->assertSee($invoice->invoice_number)
            ->assertSee('Issued')
            ->assertSee('Credited Items (Snapshot)')
            ->assertSee($invoice->items->first()?->description);
    }

    public function test_credit_note_amount_cannot_exceed_outstanding_balance(): void
    {
        $admin = $this->platformAdmin();
        [$tenant] = $this->workspaceWithSubscription();

        $invoice = app(SubscriptionInvoiceService::class)->generateForCurrentSubscription($tenant, ['issue' => true], $admin);

        $response = $this->actingAs($admin)->from(route('platform.subscriptions.invoices.show', [$tenant, $invoice]))->post(
            route('platform.subscriptions.credit-notes.store', [$tenant, $invoice]),
            [
                'total' => '20000.00',
                'reason' => 'Too much',
                'issue' => '1',
            ]
        );

        $response->assertRedirect(route('platform.subscriptions.invoices.show', [$tenant, $invoice]));
        $response->assertSessionHasErrorsIn('creditNote', 'total');
        $this->assertSame(0, SubscriptionCreditNote::withoutGlobalScope(TenantScope::class)->count());
    }

    public function test_draft_credit_note_can_be_voided_but_issued_cannot(): void
    {
        $admin = $this->platformAdmin();
        [$tenant] = $this->workspaceWithSubscription();
        $service = app(SubscriptionCreditNoteService::class);
        $invoice = app(SubscriptionInvoiceService::class)->generateForCurrentSubscription($tenant, ['issue' => true], $admin);

        $draft = $service->createForInvoice($invoice, ['total' => '5000.00', 'reason' => 'Draft', 'issue' => false], $admin);
        $this->assertSame(SubscriptionCreditNoteStatus::Draft->value, $draft->status->value);

        $this->actingAs($admin)
            ->post(route('platform.subscriptions.credit-notes.void', [$tenant, $draft]), ['reason' => 'Not needed'])
            ->assertRedirect(route('platform.subscriptions.credit-notes.show', [$tenant, $draft]));

        $draft->refresh();
        $this->assertSame(SubscriptionCreditNoteStatus::Void->value, $draft->status->value);

        $issued = $service->createForInvoice($invoice, ['total' => '5000.00', 'reason' => 'Issued', 'issue' => true], $admin);
        $this->actingAs($admin)
            ->post(route('platform.subscriptions.credit-notes.void', [$tenant, $issued]), ['reason' => 'Try void'])
            ->assertRedirect(route('platform.subscriptions.credit-notes.show', [$tenant, $issued]))
            ->assertSessionHasErrorsIn('creditNote');

        $issued->refresh();
        $this->assertSame(SubscriptionCreditNoteStatus::Issued->value, $issued->status->value);
    }

    public function test_tenant_can_view_issued_credit_note_and_documents(): void
    {
        $admin = $this->platformAdmin();
        [$tenant, $owner] = $this->workspaceWithSubscription();

        $invoice = app(SubscriptionInvoiceService::class)->generateForCurrentSubscription($tenant, ['issue' => true], $admin);
        $creditNote = app(SubscriptionCreditNoteService::class)->createForInvoice($invoice, [
            'total' => '5000.00',
            'reason' => 'Courtesy credit',
            'issue' => true,
        ], $admin);

        $this->actingAs($owner)
            ->get("/{$tenant->slug}/subscription/credit-notes")
            ->assertOk()
            ->assertSee($creditNote->credit_note_number);

        $this->actingAs($owner)
            ->get("/{$tenant->slug}/subscription/credit-notes/{$creditNote->public_id}")
            ->assertOk()
            ->assertSee($creditNote->credit_note_number)
            ->assertSee($invoice->invoice_number)
            ->assertSee('Issued')
            ->assertSee('Credited Items (Snapshot)');

        $this->actingAs($owner)
            ->get("/{$tenant->slug}/subscription/credit-notes/{$creditNote->public_id}/print")
            ->assertOk()
            ->assertSee($creditNote->credit_note_number)
            ->assertSee($creditNote->items()->firstOrFail()->description);

        $this->actingAs($owner)
            ->get("/{$tenant->slug}/subscription/credit-notes/{$creditNote->public_id}/download")
            ->assertOk()
            ->assertHeader('content-type', 'text/html; charset=UTF-8')
            ->assertDownload($creditNote->credit_note_number.'.html');

        $this->actingAs($owner)
            ->get("/{$tenant->slug}/subscription/invoices/{$invoice->public_id}")
            ->assertOk()
            ->assertSee($creditNote->credit_note_number);
    }

    public function test_platform_can_issue_credit_note_for_paid_invoice_as_refund_due_without_changing_balance(): void
    {
        $admin = $this->platformAdmin();
        [$tenant] = $this->workspaceWithSubscription();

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
        $this->assertSame(SubscriptionInvoiceStatus::Paid->value, $invoice->status->value);
        $this->assertSame('15000.00', (string) $invoice->amount_paid);
        $this->assertSame('0.00', (string) $invoice->balance_due);

        $response = $this->actingAs($admin)->post(route('platform.subscriptions.credit-notes.store', [$tenant, $invoice]), [
            'total' => '5000.00',
            'reason' => 'Refund after payment',
            'issue' => '1',
        ]);

        $creditNote = SubscriptionCreditNote::withoutGlobalScope(TenantScope::class)->where('subscription_invoice_id', $invoice->id)->firstOrFail();
        $response->assertRedirect(route('platform.subscriptions.credit-notes.show', [$tenant, $creditNote]));

        $invoice->refresh();
        $creditNote->refresh();

        $this->assertSame(SubscriptionCreditNoteStatus::Issued->value, $creditNote->status->value);
        $this->assertSame(SubscriptionInvoiceStatus::Paid->value, $invoice->status->value);
        $this->assertSame('15000.00', (string) $invoice->amount_paid);
        $this->assertSame('0.00', (string) $invoice->balance_due);
        $this->assertFalse($creditNote->metadata['affects_invoice_balance'] ?? null);
        $this->assertSame('refund_due', $creditNote->metadata['settlement'] ?? null);

        $txn = SubscriptionTransaction::withoutGlobalScope(TenantScope::class)
            ->where('provider_reference', $creditNote->credit_note_number)
            ->where('transaction_type', SubscriptionTransactionType::Adjustment->value)
            ->firstOrFail();
        $this->assertFalse($txn->metadata['affects_invoice_balance'] ?? null);
        $this->assertSame('refund_due', $txn->metadata['settlement'] ?? null);

        $ledger = SubscriptionCreditLedgerEntry::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('subscription_credit_note_id', $creditNote->id)
            ->where('entry_type', 'credit_issued')
            ->firstOrFail();
        $this->assertSame('5000.00', (string) $ledger->amount);
        $this->assertSame('5000.00', (string) $ledger->balance_after);
        $this->assertSame($invoice->id, $ledger->subscription_invoice_id);

        $this->actingAs($admin)
            ->get(route('platform.subscriptions.invoices.show', [$tenant, $invoice]))
            ->assertOk()
            ->assertSee('records refund/credit due');

        $this->actingAs($admin)
            ->from(route('platform.subscriptions.invoices.show', [$tenant, $invoice]))
            ->post(route('platform.subscriptions.credit-notes.store', [$tenant, $invoice]), [
                'total' => '10000.01',
                'reason' => 'Too much',
                'issue' => '1',
            ])
            ->assertRedirect(route('platform.subscriptions.invoices.show', [$tenant, $invoice]))
            ->assertSessionHasErrorsIn('creditNote', 'total');

        $this->assertSame(1, SubscriptionCreditNote::withoutGlobalScope(TenantScope::class)->where('subscription_invoice_id', $invoice->id)->count());
    }

    public function test_platform_can_issue_credit_note_with_manual_per_line_allocations(): void
    {
        $admin = $this->platformAdmin();
        [$tenant] = $this->workspaceWithSubscription();

        $invoice = app(SubscriptionInvoiceService::class)->generateForCurrentSubscription($tenant, ['issue' => true], $admin);
        $invoice->load('items');
        $item = $invoice->items->firstOrFail();

        $response = $this->actingAs($admin)->post(route('platform.subscriptions.credit-notes.store', [$tenant, $invoice]), [
            'item_amounts' => [$item->id => '2500.00'],
            'reason' => 'Partial line credit',
            'issue' => '1',
        ]);

        $creditNote = SubscriptionCreditNote::withoutGlobalScope(TenantScope::class)->where('subscription_invoice_id', $invoice->id)->firstOrFail();
        $response->assertRedirect(route('platform.subscriptions.credit-notes.show', [$tenant, $creditNote]));

        $creditNote->refresh()->load('items.invoiceItem');
        $invoice->refresh();

        $this->assertSame('2500.00', (string) $creditNote->total);
        $this->assertSame('manual_per_line', $creditNote->metadata['allocation'] ?? null);
        $this->assertSame(SubscriptionInvoiceStatus::PartiallyPaid->value, $invoice->status->value);
        $this->assertSame('12500.00', (string) $invoice->balance_due);
        $this->assertSame('2500.00', (string) $invoice->amount_paid);
        $this->assertCount(1, $creditNote->items);
        $this->assertSame($item->id, $creditNote->items->first()->subscription_invoice_item_id);
        $this->assertSame('2500.00', (string) $creditNote->items->first()->line_total);
        $this->assertSame('manual', $creditNote->items->first()->metadata['allocation'] ?? null);
    }

    public function test_manual_per_line_allocation_cannot_exceed_line_or_invoice_remaining(): void
    {
        $admin = $this->platformAdmin();
        [$tenant] = $this->workspaceWithSubscription();

        $invoice = app(SubscriptionInvoiceService::class)->generateForCurrentSubscription($tenant, ['issue' => true], $admin);
        $invoice->load('items');
        $item = $invoice->items->firstOrFail();

        $this->actingAs($admin)
            ->from(route('platform.subscriptions.invoices.show', [$tenant, $invoice]))
            ->post(route('platform.subscriptions.credit-notes.store', [$tenant, $invoice]), [
                'item_amounts' => [$item->id => '20000.00'],
                'issue' => '1',
            ])
            ->assertRedirect(route('platform.subscriptions.invoices.show', [$tenant, $invoice]))
            ->assertSessionHasErrorsIn('creditNote');

        $this->assertSame(0, SubscriptionCreditNote::withoutGlobalScope(TenantScope::class)->where('subscription_invoice_id', $invoice->id)->count());
    }

    public function test_manual_per_line_allocation_works_for_paid_invoice_as_refund_due(): void
    {
        $admin = $this->platformAdmin();
        [$tenant] = $this->workspaceWithSubscription();

        $invoice = app(SubscriptionInvoiceService::class)->generateForCurrentSubscription($tenant, ['issue' => true], $admin);
        $invoice->load('items');
        $item = $invoice->items->firstOrFail();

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
        $this->assertSame('0.00', (string) $invoice->balance_due);

        $response = $this->actingAs($admin)->post(route('platform.subscriptions.credit-notes.store', [$tenant, $invoice]), [
            'item_amounts' => [$item->id => '4000.00'],
            'reason' => 'Partial refund',
            'issue' => '1',
        ]);

        $creditNote = SubscriptionCreditNote::withoutGlobalScope(TenantScope::class)->where('subscription_invoice_id', $invoice->id)->firstOrFail();
        $response->assertRedirect(route('platform.subscriptions.credit-notes.show', [$tenant, $creditNote]));

        $invoice->refresh();
        $creditNote->refresh()->load('items');

        $this->assertSame('4000.00', (string) $creditNote->total);
        $this->assertSame('0.00', (string) $invoice->balance_due);
        $this->assertSame(SubscriptionInvoiceStatus::Paid->value, $invoice->status->value);
        $this->assertFalse($creditNote->metadata['affects_invoice_balance'] ?? null);
        $this->assertSame('refund_due', $creditNote->metadata['settlement'] ?? null);
        $this->assertSame('manual_per_line', $creditNote->metadata['allocation'] ?? null);
        $this->assertCount(1, $creditNote->items);

        $ledger = SubscriptionCreditLedgerEntry::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('subscription_credit_note_id', $creditNote->id)
            ->where('entry_type', 'credit_issued')
            ->firstOrFail();
        $this->assertSame('4000.00', (string) $ledger->amount);
        $this->assertSame('4000.00', (string) $ledger->balance_after);
    }

    public function test_platform_can_edit_draft_credit_note_allocations_and_issue(): void
    {
        $admin = $this->platformAdmin();
        [$tenant] = $this->workspaceWithSubscription();

        $invoice = app(SubscriptionInvoiceService::class)->generateForCurrentSubscription($tenant, ['issue' => true], $admin);
        $invoice->load('items');
        $item = $invoice->items->firstOrFail();

        $draft = app(SubscriptionCreditNoteService::class)->createForInvoice($invoice, [
            'total' => '3000.00',
            'reason' => 'Initial',
            'issue' => false,
        ], $admin);

        $this->assertSame(SubscriptionCreditNoteStatus::Draft->value, $draft->status->value);

        $this->actingAs($admin)
            ->patch(route('platform.subscriptions.credit-notes.update', [$tenant, $draft]), [
                'item_amounts' => [$item->id => '4500.00'],
                'reason' => 'Updated reason',
                'notes' => 'Updated notes',
                'issue' => '0',
            ])
            ->assertRedirect(route('platform.subscriptions.credit-notes.show', [$tenant, $draft]))
            ->assertSessionHas('status');

        $draft->refresh()->load('items');
        $this->assertSame(SubscriptionCreditNoteStatus::Draft->value, $draft->status->value);
        $this->assertSame('4500.00', (string) $draft->total);
        $this->assertSame('Updated reason', $draft->reason);
        $this->assertSame('manual_per_line', $draft->metadata['allocation'] ?? null);
        $this->assertCount(1, $draft->items);
        $this->assertSame('4500.00', (string) $draft->items->first()->line_total);

        $this->actingAs($admin)
            ->patch(route('platform.subscriptions.credit-notes.update', [$tenant, $draft]), [
                'item_amounts' => [$item->id => '5000.00'],
                'reason' => 'Final',
                'issue' => '1',
            ])
            ->assertRedirect(route('platform.subscriptions.credit-notes.show', [$tenant, $draft]));

        $draft->refresh();
        $invoice->refresh();
        $this->assertSame(SubscriptionCreditNoteStatus::Issued->value, $draft->status->value);
        $this->assertSame('5000.00', (string) $draft->total);
        $this->assertSame(SubscriptionInvoiceStatus::PartiallyPaid->value, $invoice->status->value);
        $this->assertSame('10000.00', (string) $invoice->balance_due);
        $this->assertSame('5000.00', (string) $invoice->amount_paid);

        $txn = SubscriptionTransaction::withoutGlobalScope(TenantScope::class)
            ->where('provider_reference', $draft->credit_note_number)
            ->where('transaction_type', SubscriptionTransactionType::Adjustment->value)
            ->first();
        $this->assertNotNull($txn);
    }

    public function test_issued_credit_note_cannot_be_edited(): void
    {
        $admin = $this->platformAdmin();
        [$tenant] = $this->workspaceWithSubscription();

        $invoice = app(SubscriptionInvoiceService::class)->generateForCurrentSubscription($tenant, ['issue' => true], $admin);
        $issued = app(SubscriptionCreditNoteService::class)->createForInvoice($invoice, [
            'total' => '1000.00',
            'reason' => 'Issued',
            'issue' => true,
        ], $admin);

        $this->actingAs($admin)
            ->patch(route('platform.subscriptions.credit-notes.update', [$tenant, $issued]), [
                'total' => '2000.00',
                'reason' => 'Try edit',
            ])
            ->assertRedirect(route('platform.subscriptions.credit-notes.show', [$tenant, $issued]))
            ->assertSessionHasErrorsIn('creditNote');

        $issued->refresh();
        $this->assertSame('1000.00', (string) $issued->total);
        $this->assertSame('Issued', $issued->reason);
    }
}
