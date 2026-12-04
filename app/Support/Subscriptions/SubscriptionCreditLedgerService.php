<?php

namespace App\Support\Subscriptions;

use App\Enums\SubscriptionInvoiceStatus;
use App\Enums\SubscriptionTransactionStatus;
use App\Enums\SubscriptionTransactionType;
use App\Models\SubscriptionCreditLedgerEntry;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionTransaction;
use App\Models\Tenant;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\TenantScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubscriptionCreditLedgerService
{
    public function __construct(
        protected SubscriptionService $subscriptions,
        protected SubscriptionInvoiceService $invoices,
    ) {}

    /**
     * @return array{balance: float, currency: string}
     */
    public function balanceFor(Tenant $tenant): array
    {
        $latest = SubscriptionCreditLedgerEntry::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->latest('id')
            ->first();

        $currency = $latest?->currency ?: ($tenant->default_currency ?: 'TZS');

        return [
            'balance' => $latest ? (float) $latest->balance_after : 0.0,
            'currency' => $currency,
        ];
    }

    /**
     * Record a credit ledger entry and return it. Positive amount increases available credit.
     *
     * @param  array{
     *   tenant_id:int,
     *   subscription_id?:int|null,
     *   subscription_invoice_id?:int|null,
     *   subscription_credit_note_id?:int|null,
     *   subscription_transaction_id?:int|null,
     *   entry_type:string,
     *   amount:string|float|int,
     *   currency?:string|null,
     *   description?:string|null,
     *   metadata?:array|null,
     *   created_by_user_id?:int|null
     * }  $data
     */
    public function record(array $data): SubscriptionCreditLedgerEntry
    {
        return DB::transaction(function () use ($data): SubscriptionCreditLedgerEntry {
            $tenantId = (int) $data['tenant_id'];

            $latest = SubscriptionCreditLedgerEntry::withoutGlobalScope(TenantScope::class)
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->latest('id')
                ->first();

            $previousBalance = $latest ? (float) $latest->balance_after : 0.0;
            $amount = round((float) ($data['amount'] ?? 0), 2);
            $balanceAfter = round($previousBalance + $amount, 2);

            $currency = $data['currency'] ?? $latest?->currency ?? 'TZS';

            $entry = SubscriptionCreditLedgerEntry::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $tenantId,
                'subscription_id' => $data['subscription_id'] ?? null,
                'subscription_invoice_id' => $data['subscription_invoice_id'] ?? null,
                'subscription_credit_note_id' => $data['subscription_credit_note_id'] ?? null,
                'subscription_transaction_id' => $data['subscription_transaction_id'] ?? null,
                'entry_type' => $data['entry_type'],
                'amount' => number_format($amount, 2, '.', ''),
                'currency' => $currency,
                'balance_after' => number_format($balanceAfter, 2, '.', ''),
                'description' => $data['description'] ?? null,
                'metadata' => $data['metadata'] ?? null,
                'created_by_user_id' => $data['created_by_user_id'] ?? null,
            ]);

            AuditLogger::log(
                event: 'subscription.credit_ledger.recorded',
                entityType: SubscriptionCreditLedgerEntry::class,
                entityId: (string) $entry->id,
                before: null,
                after: $entry->only(['tenant_id', 'entry_type', 'amount', 'balance_after', 'currency', 'subscription_invoice_id', 'subscription_credit_note_id']),
                description: "Subscription credit ledger entry recorded: {$entry->entry_type}",
            );

            return $entry;
        });
    }

    /**
     * Apply available tenant credit balance to an outstanding subscription invoice.
     * Records a succeeded invoice-linked adjustment transaction and a negative ledger entry.
     *
     * @param  array{amount?:string|float|int|null, notes?:string|null}  $data
     * @return array{transaction: SubscriptionTransaction, ledger_entry: SubscriptionCreditLedgerEntry}
     */
    public function applyToInvoice(Tenant $tenant, SubscriptionInvoice $invoice, array $data = [], $actor = null): array
    {
        return DB::transaction(function () use ($tenant, $invoice, $data, $actor): array {
            $latest = SubscriptionCreditLedgerEntry::withoutGlobalScope(TenantScope::class)
                ->where('tenant_id', $tenant->id)
                ->lockForUpdate()
                ->latest('id')
                ->first();

            $availableBalance = $latest ? round((float) $latest->balance_after, 2) : 0.0;
            $ledgerCurrency = $latest?->currency ?: ($tenant->default_currency ?: 'TZS');

            if ($availableBalance <= 0.00001) {
                throw ValidationException::withMessages([
                    'amount' => 'No available credit balance to apply.',
                ]);
            }

            $lockedInvoice = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)
                ->whereKey($invoice->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $lockedInvoice->tenant_id !== (int) $tenant->id) {
                throw ValidationException::withMessages([
                    'invoice' => 'Invoice does not belong to this tenant.',
                ]);
            }

            if (! $lockedInvoice->subscription_id) {
                throw ValidationException::withMessages([
                    'invoice' => 'Invoice is not linked to a subscription.',
                ]);
            }

            if (! in_array($lockedInvoice->status, [
                SubscriptionInvoiceStatus::Issued,
                SubscriptionInvoiceStatus::PartiallyPaid,
                SubscriptionInvoiceStatus::Overdue,
            ], true)) {
                throw ValidationException::withMessages([
                    'invoice' => 'Credit can only be applied to issued, overdue, or partially paid invoices.',
                ]);
            }

            $lockedInvoice = $this->invoices->syncPaymentState($lockedInvoice);
            $balanceDue = round((float) $lockedInvoice->balance_due, 2);
            if ($balanceDue <= 0.00001) {
                throw ValidationException::withMessages([
                    'invoice' => 'Invoice has no outstanding balance.',
                ]);
            }

            $maxApplicable = round(min($availableBalance, $balanceDue), 2);
            $amount = isset($data['amount']) && $data['amount'] !== '' && $data['amount'] !== null
                ? round((float) $data['amount'], 2)
                : $maxApplicable;

            if ($amount <= 0.00001) {
                throw ValidationException::withMessages([
                    'amount' => 'Credit amount must be greater than zero.',
                ]);
            }
            if ($amount - $availableBalance > 0.00001) {
                throw ValidationException::withMessages([
                    'amount' => 'Credit amount cannot exceed available credit balance ('.number_format($availableBalance, 2).').',
                ]);
            }
            if ($amount - $balanceDue > 0.00001) {
                throw ValidationException::withMessages([
                    'amount' => 'Credit amount cannot exceed invoice outstanding balance ('.number_format($balanceDue, 2).').',
                ]);
            }
            if ($amount - $maxApplicable > 0.00001) {
                throw ValidationException::withMessages([
                    'amount' => 'Credit amount cannot exceed '.number_format($maxApplicable, 2).'.',
                ]);
            }

            $notes = isset($data['notes']) ? trim((string) $data['notes']) : null;
            $notes = $notes === '' ? null : $notes;

            $transaction = $this->subscriptions->recordTransaction($tenant, [
                'transaction_type' => SubscriptionTransactionType::Adjustment->value,
                'amount' => number_format($amount, 2, '.', ''),
                'currency' => $lockedInvoice->currency ?: $ledgerCurrency,
                'status' => SubscriptionTransactionStatus::Succeeded->value,
                'payment_provider' => 'account_credit',
                'provider_reference' => null,
                'paid_at' => now()->toDateTimeString(),
                'metadata' => [
                    'invoice_id' => $lockedInvoice->id,
                    'invoice_public_id' => $lockedInvoice->public_id,
                    'invoice_number' => $lockedInvoice->invoice_number,
                    'direction' => 'credit',
                    'affects_invoice_balance' => true,
                    'settlement' => 'invoice_balance',
                    'source' => 'tenant_credit_application',
                    'reason' => $notes ?: 'Account credit applied to invoice',
                    'applied_by_user_id' => $actor?->id,
                ],
            ], $actor);

            $ledgerEntry = $this->record([
                'tenant_id' => $tenant->id,
                'subscription_id' => $lockedInvoice->subscription_id,
                'subscription_invoice_id' => $lockedInvoice->id,
                'subscription_transaction_id' => $transaction->id,
                'entry_type' => 'credit_applied',
                'amount' => number_format(-$amount, 2, '.', ''),
                'currency' => $lockedInvoice->currency ?: $ledgerCurrency,
                'description' => "Credit applied to {$lockedInvoice->invoice_number}",
                'metadata' => [
                    'source' => 'tenant_credit_application',
                    'invoice_number' => $lockedInvoice->invoice_number,
                ],
                'created_by_user_id' => $actor?->id,
            ]);

            return [
                'transaction' => $transaction->fresh('subscription.plan'),
                'ledger_entry' => $ledgerEntry,
            ];
        });
    }
}
