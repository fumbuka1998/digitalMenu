<?php

namespace App\Support\Subscriptions;

use App\Enums\SubscriptionInvoiceStatus;
use App\Enums\SubscriptionTransactionStatus;
use App\Enums\SubscriptionTransactionType;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionTransaction;
use App\Models\Tenant;
use App\Notifications\Billing\SubscriptionInvoiceIssued;
use App\Notifications\Billing\SubscriptionInvoiceOverdue;
use App\Notifications\Billing\SubscriptionInvoicePaid;
use App\Notifications\Billing\SubscriptionInvoicePaymentSubmitted;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\TenantScope;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SubscriptionInvoiceService
{
    public function __construct(protected SubscriptionService $subscriptions) {}

    /**
     * @param  array{issue?:bool, due_date?:string|null, notes?:string|null}  $options
     */
    public function generateForCurrentSubscription(Tenant $tenant, array $options = [], $actor = null): SubscriptionInvoice
    {
        return DB::transaction(function () use ($tenant, $options, $actor) {
            $subscription = $this->subscriptions->currentForTenant($tenant);
            if (! $subscription) {
                throw ValidationException::withMessages(['invoice' => 'No current subscription found for tenant.']);
            }

            $plan = $subscription->plan;
            $currency = $subscription->currency ?: ($plan?->currency ?: $tenant->default_currency ?: 'TZS');
            $amount = (string) $subscription->price_amount;

            $periodStart = $subscription->current_period_starts_at?->toDateString();
            $periodEnd = $subscription->current_period_ends_at?->toDateString();

            $invoice = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $tenant->id,
                'subscription_id' => $subscription->id,
                'invoice_number' => $this->nextInvoiceNumber(now()),
                'status' => SubscriptionInvoiceStatus::Draft->value,
                'currency' => $currency,
                'issue_date' => null,
                'due_date' => ! empty($options['due_date']) ? Carbon::parse($options['due_date'])->toDateString() : null,
                'billing_period_start' => $periodStart,
                'billing_period_end' => $periodEnd,
                'subtotal' => $amount,
                'discount_total' => '0.00',
                'tax_total' => '0.00',
                'total' => $amount,
                'amount_paid' => '0.00',
                'balance_due' => $amount,
                'notes' => $options['notes'] ?? null,
                'metadata' => [
                    'plan_id' => $subscription->plan_id,
                    'plan_name' => $plan?->name,
                    'billing_cycle' => $subscription->billing_cycle?->value ?? $subscription->billing_cycle,
                    'generated_from' => 'current_subscription',
                ],
                'created_by_user_id' => $actor?->id,
            ]);

            $description = ($plan?->name ?? 'Subscription').' '.ucfirst((string) ($subscription->billing_cycle?->value ?? $subscription->billing_cycle)).' subscription';
            if ($periodStart || $periodEnd) {
                $description .= ' ('.($periodStart ?: '—').' to '.($periodEnd ?: '—').')';
            }

            $invoice->items()->create([
                'description' => $description,
                'item_type' => 'subscription',
                'quantity' => '1.00',
                'unit_price' => $amount,
                'discount_amount' => '0.00',
                'tax_amount' => '0.00',
                'line_total' => $amount,
                'metadata' => [
                    'subscription_id' => $subscription->id,
                    'plan_id' => $subscription->plan_id,
                ],
            ]);

            AuditLogger::log(
                event: 'subscription.invoice.created',
                entityType: SubscriptionInvoice::class,
                entityId: (string) $invoice->id,
                before: null,
                after: $invoice->only(['invoice_number', 'status', 'total', 'currency', 'subscription_id']),
                description: "Subscription invoice created: {$invoice->invoice_number}",
            );

            if (! empty($options['issue'])) {
                $invoice = $this->issue($invoice, $options, $actor);
            } else {
                $invoice->load('items', 'subscription.plan', 'tenant');
            }

            return $invoice;
        });
    }

    /**
     * @param  array{due_date?:string|null}  $options
     */
    public function issue(SubscriptionInvoice $invoice, array $options = [], $actor = null): SubscriptionInvoice
    {
        return DB::transaction(function () use ($invoice, $options) {
            $locked = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)
                ->whereKey($invoice->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== SubscriptionInvoiceStatus::Draft) {
                throw ValidationException::withMessages(['invoice' => 'Only draft invoices can be issued.']);
            }

            $before = $locked->only(['status', 'issued_at', 'issue_date', 'due_date']);
            $issueDate = $locked->issue_date?->toDateString() ?? now()->toDateString();
            $dueDate = ! empty($options['due_date'])
                ? Carbon::parse($options['due_date'])->toDateString()
                : ($locked->due_date?->toDateString() ?: Carbon::parse($issueDate)->addDays(7)->toDateString());

            $locked->forceFill([
                'status' => SubscriptionInvoiceStatus::Issued->value,
                'issue_date' => $issueDate,
                'due_date' => $dueDate,
                'issued_at' => now(),
            ])->save();

            AuditLogger::log(
                event: 'subscription.invoice.issued',
                entityType: SubscriptionInvoice::class,
                entityId: (string) $locked->id,
                before: $before,
                after: $locked->only(['status', 'issued_at', 'issue_date', 'due_date']),
                description: "Subscription invoice issued: {$locked->invoice_number}",
            );

            $tenant = Tenant::withoutGlobalScope(TenantScope::class)->find($locked->tenant_id);
            if ($tenant) {
                app(SubscriptionNotificationService::class)->notifyOnce(
                    $tenant,
                    new SubscriptionInvoiceIssued($locked->fresh(['tenant', 'subscription.plan'])),
                    "invoice:{$locked->id}:issued"
                );
            }

            return $locked->fresh(['items', 'subscription.plan', 'tenant']);
        });
    }

    public function syncPaymentState(SubscriptionInvoice $invoice): SubscriptionInvoice
    {
        return DB::transaction(function () use ($invoice) {
            $locked = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)
                ->whereKey($invoice->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->subscription_id || in_array($locked->status, [SubscriptionInvoiceStatus::Void, SubscriptionInvoiceStatus::Draft], true)) {
                return $locked->fresh(['items', 'subscription.plan', 'tenant']);
            }

            $transactions = $locked->subscription->transactions()
                ->withoutGlobalScope(TenantScope::class)
                ->where('status', SubscriptionTransactionStatus::Succeeded->value)
                ->whereIn('transaction_type', [
                    SubscriptionTransactionType::Charge->value,
                    SubscriptionTransactionType::Renewal->value,
                    SubscriptionTransactionType::Refund->value,
                    SubscriptionTransactionType::Adjustment->value,
                ])
                ->get();

            $matchesInvoice = function (SubscriptionTransaction $txn) use ($locked): bool {
                $meta = $txn->metadata ?? [];
                $invoiceId = $meta['invoice_id'] ?? null;
                $invoicePublicId = $meta['invoice_public_id'] ?? ($meta['invoice_number'] ?? null);

                if ($invoiceId === null && $invoicePublicId === null) {
                    return true; // legacy/unattributed, keep backward-compatible MVP behavior
                }

                return (string) $invoiceId === (string) $locked->id
                    || (string) $invoicePublicId === (string) $locked->public_id
                    || (string) ($meta['invoice_number'] ?? '') === (string) $locked->invoice_number;
            };

            $relevant = $transactions->filter($matchesInvoice);

            $collected = (float) $relevant
                ->whereIn('transaction_type', [SubscriptionTransactionType::Charge, SubscriptionTransactionType::Renewal])
                ->sum(fn (SubscriptionTransaction $txn) => (float) $txn->amount);

            $refunded = (float) $relevant
                ->where('transaction_type', SubscriptionTransactionType::Refund)
                ->sum(fn (SubscriptionTransaction $txn) => (float) $txn->amount);

            $adjustmentNet = (float) $relevant
                ->where('transaction_type', SubscriptionTransactionType::Adjustment)
                ->sum(function (SubscriptionTransaction $txn): float {
                    $meta = $txn->metadata ?? [];
                    if (($meta['affects_invoice_balance'] ?? null) === false || in_array($meta['settlement'] ?? null, ['refund_due', 'account_credit_due'], true)) {
                        return 0.0;
                    }

                    $direction = $meta['direction'] ?? $meta['adjustment_direction'] ?? 'credit';
                    $amount = (float) $txn->amount;

                    return in_array($direction, ['debit', 'increase_balance', 'charge'], true) ? -$amount : $amount;
                });

            // Simple MVP sync: net settled amount (collections + credit adjustments - refunds - debit adjustments), clamped to invoice total.
            $netPaid = $collected + $adjustmentNet - $refunded;
            $paid = min(max(0.0, $netPaid), (float) $locked->total);
            $balance = max(0.0, (float) $locked->total - $paid);

            $wasPaid = $locked->status === SubscriptionInvoiceStatus::Paid;
            $wasOverdue = $locked->status === SubscriptionInvoiceStatus::Overdue;
            $status = $locked->status;
            if ($balance <= 0.00001 && $paid > 0) {
                $status = SubscriptionInvoiceStatus::Paid;
            } elseif ($paid > 0.00001) {
                $status = SubscriptionInvoiceStatus::PartiallyPaid;
            } elseif ($balance > 0.00001) {
                $status = SubscriptionInvoiceStatus::Issued;
            }

            $dueDate = $locked->due_date;
            if (
                $status !== SubscriptionInvoiceStatus::Paid
                && $balance > 0.00001
                && $dueDate
                && $dueDate->lt(now()->startOfDay())
            ) {
                $status = SubscriptionInvoiceStatus::Overdue;
            }

            $becamePaid = ! $wasPaid && $status === SubscriptionInvoiceStatus::Paid;
            $becameOverdue = ! $wasOverdue && $status === SubscriptionInvoiceStatus::Overdue;

            $locked->forceFill([
                'amount_paid' => number_format($paid, 2, '.', ''),
                'balance_due' => number_format($balance, 2, '.', ''),
                'status' => $status->value,
                'paid_at' => $status === SubscriptionInvoiceStatus::Paid ? ($locked->paid_at ?? now()) : null,
            ])->save();

            if ($becamePaid && $locked->subscription_id && $locked->billing_period_end) {
                $subscription = $locked->subscription()->withoutGlobalScope(TenantScope::class)->first();
                if ($subscription && $subscription->current_period_ends_at
                    && $subscription->current_period_ends_at->toDateString() === $locked->billing_period_end->toDateString()) {
                    $this->subscriptions->renewAfterPeriodSettlement($subscription, $locked->billing_period_end);
                }
            }

            $tenant = Tenant::withoutGlobalScope(TenantScope::class)->find($locked->tenant_id);
            if ($tenant) {
                $notifier = app(SubscriptionNotificationService::class);
                $freshInvoice = $locked->fresh(['tenant', 'subscription.plan']);
                if ($becameOverdue) {
                    $notifier->notifyOnce(
                        $tenant,
                        new SubscriptionInvoiceOverdue($freshInvoice),
                        "invoice:{$locked->id}:overdue"
                    );
                }
                if ($becamePaid) {
                    $notifier->notifyOnce(
                        $tenant,
                        new SubscriptionInvoicePaid($freshInvoice),
                        "invoice:{$locked->id}:paid"
                    );
                }
            }

            return $locked->fresh(['items', 'subscription.plan', 'tenant']);
        });
    }

    /**
     * Ensure a non-void invoice exists for the subscription's current billing period.
     * Idempotent under concurrency for automated billing-cycle generation.
     *
     * @param  array{issue?:bool, due_date?:string|null, notes?:string|null}  $options
     */
    public function ensureForCurrentPeriod(Tenant $tenant, array $options = [], $actor = null): ?SubscriptionInvoice
    {
        return DB::transaction(function () use ($tenant, $options, $actor) {
            $subscription = $this->subscriptions->currentForTenant($tenant);
            if (! $subscription) {
                return null;
            }

            $periodStart = $subscription->current_period_starts_at?->toDateString();
            $periodEnd = $subscription->current_period_ends_at?->toDateString();
            if (! $periodStart || ! $periodEnd) {
                return null;
            }

            $existing = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)
                ->where('tenant_id', $tenant->id)
                ->where('subscription_id', $subscription->id)
                ->whereDate('billing_period_start', $periodStart)
                ->whereDate('billing_period_end', $periodEnd)
                ->whereNotIn('status', [
                    SubscriptionInvoiceStatus::Void->value,
                    SubscriptionInvoiceStatus::Uncollectible->value,
                ])
                ->lockForUpdate()
                ->first();

            if ($existing) {
                if (! empty($options['issue']) && $existing->status === SubscriptionInvoiceStatus::Draft) {
                    return $this->issue($existing, $options, $actor);
                }

                if (! in_array($existing->status, [SubscriptionInvoiceStatus::Draft, SubscriptionInvoiceStatus::Void], true)) {
                    return $this->syncPaymentState($existing);
                }

                return $existing->fresh(['items', 'subscription.plan', 'tenant']);
            }

            return $this->generateForCurrentSubscription($tenant, $options, $actor);
        });
    }

    /**
     * Transactions explicitly attributed to this invoice (for UI/reconciliation).
     */
    public function transactionsFor(SubscriptionInvoice $invoice)
    {
        return SubscriptionTransaction::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $invoice->tenant_id)
            ->where('subscription_id', $invoice->subscription_id)
            ->where(function ($q) use ($invoice) {
                $q->where('metadata->invoice_id', $invoice->id)
                    ->orWhere('metadata->invoice_public_id', $invoice->public_id)
                    ->orWhere('metadata->invoice_number', $invoice->invoice_number);
            })
            ->latest('id')
            ->get();
    }

    /**
     * Tenant-initiated manual payment submission for an invoice (provider-agnostic MVP).
     * Records a pending charge transaction attributed to the invoice for later verification/reconciliation.
     *
     * @param  array{amount?:string|float|null,payment_provider?:string|null,provider_reference?:string|null,notes?:string|null}  $data
     */
    public function submitPayment(SubscriptionInvoice $invoice, array $data = [], $actor = null): SubscriptionTransaction
    {
        return DB::transaction(function () use ($invoice, $data, $actor) {
            $locked = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)
                ->whereKey($invoice->id)
                ->lockForUpdate()
                ->firstOrFail();

            $subscription = $locked->subscription;
            if (! $subscription) {
                throw ValidationException::withMessages(['payment' => 'Invoice is not linked to a subscription.']);
            }

            if (in_array($locked->status, [SubscriptionInvoiceStatus::Draft, SubscriptionInvoiceStatus::Void, SubscriptionInvoiceStatus::Uncollectible, SubscriptionInvoiceStatus::Paid], true)) {
                throw ValidationException::withMessages(['payment' => 'This invoice cannot accept a payment submission.']);
            }

            $locked = $this->syncPaymentState($locked);
            $balance = (float) $locked->balance_due;
            if ($balance <= 0.00001) {
                throw ValidationException::withMessages(['payment' => 'Invoice has no outstanding balance.']);
            }

            $pendingAttributed = (float) SubscriptionTransaction::withoutGlobalScope(TenantScope::class)
                ->where('tenant_id', $locked->tenant_id)
                ->where('subscription_id', $subscription->id)
                ->where('transaction_type', SubscriptionTransactionType::Charge->value)
                ->where('status', SubscriptionTransactionStatus::Pending->value)
                ->where(function ($q) use ($locked) {
                    $q->where('metadata->invoice_id', $locked->id)
                        ->orWhere('metadata->invoice_public_id', $locked->public_id)
                        ->orWhere('metadata->invoice_number', $locked->invoice_number);
                })
                ->sum('amount');

            $available = max(0.0, $balance - $pendingAttributed);
            if ($available <= 0.00001) {
                throw ValidationException::withMessages([
                    'payment' => 'A pending payment submission already covers the outstanding balance. Wait for verification or update the existing submission.',
                ]);
            }

            $amount = isset($data['amount']) && $data['amount'] !== '' && $data['amount'] !== null
                ? (float) $data['amount']
                : $available;

            if ($amount <= 0.00001) {
                throw ValidationException::withMessages(['amount' => 'Payment amount must be greater than zero.']);
            }
            if ($amount - $available > 0.00001) {
                throw ValidationException::withMessages([
                    'amount' => 'Payment amount cannot exceed the available balance after pending submissions ('.number_format($available, 2).').',
                ]);
            }

            if (! empty($data['provider_reference'])) {
                $duplicate = SubscriptionTransaction::withoutGlobalScope(TenantScope::class)
                    ->where('tenant_id', $locked->tenant_id)
                    ->where('subscription_id', $subscription->id)
                    ->where('provider_reference', $data['provider_reference'])
                    ->where(function ($q) use ($locked) {
                        $q->where('metadata->invoice_id', $locked->id)
                            ->orWhere('metadata->invoice_public_id', $locked->public_id)
                            ->orWhere('metadata->invoice_number', $locked->invoice_number);
                    })
                    ->whereIn('status', [
                        SubscriptionTransactionStatus::Pending->value,
                        SubscriptionTransactionStatus::Succeeded->value,
                    ])
                    ->exists();

                if ($duplicate) {
                    throw ValidationException::withMessages([
                        'provider_reference' => 'A payment submission with this provider reference already exists for this invoice.',
                    ]);
                }
            }

            $transactionNumber = 'SUB-'.$locked->tenant_id.'-PAY-'.Str::upper(Str::random(10));

            $transaction = SubscriptionTransaction::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $locked->tenant_id,
                'subscription_id' => $subscription->id,
                'transaction_number' => $transactionNumber,
                'transaction_type' => SubscriptionTransactionType::Charge->value,
                'amount' => number_format($amount, 2, '.', ''),
                'currency' => $locked->currency,
                'status' => SubscriptionTransactionStatus::Pending->value,
                'payment_provider' => $data['payment_provider'] ?? null,
                'provider_reference' => $data['provider_reference'] ?? null,
                'paid_at' => null,
                'metadata' => [
                    'invoice_id' => $locked->id,
                    'invoice_public_id' => $locked->public_id,
                    'invoice_number' => $locked->invoice_number,
                    'submitted_by_user_id' => $actor?->id,
                    'submitted_at' => now()->toIso8601String(),
                    'notes' => $data['notes'] ?? null,
                    'source' => 'tenant_invoice_payment_submission',
                ],
            ]);

            AuditLogger::log(
                event: 'subscription.invoice.payment_submitted',
                entityType: SubscriptionInvoice::class,
                entityId: (string) $locked->id,
                before: $locked->only(['status', 'amount_paid', 'balance_due']),
                after: [
                    'transaction_id' => $transaction->id,
                    'transaction_number' => $transaction->transaction_number,
                    'amount' => $transaction->amount,
                    'status' => $transaction->status->value,
                ],
                description: "Subscription invoice payment submitted: {$locked->invoice_number} ({$transaction->transaction_number})",
            );

            $tenant = Tenant::withoutGlobalScope(TenantScope::class)->find($locked->tenant_id);
            if ($tenant) {
                app(SubscriptionNotificationService::class)->notifyOnce(
                    $tenant,
                    new SubscriptionInvoicePaymentSubmitted($locked->fresh(['tenant', 'subscription.plan']), $transaction),
                    "invoice:{$locked->id}:payment_submitted:{$transaction->id}"
                );
            }

            return $transaction->load('subscription.plan');
        });
    }

    /**
     * @param  array{reason?:string|null}  $options
     */
    public function void(SubscriptionInvoice $invoice, array $options = [], $actor = null): SubscriptionInvoice
    {
        return DB::transaction(function () use ($invoice, $options) {
            $locked = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)
                ->whereKey($invoice->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === SubscriptionInvoiceStatus::Void) {
                return $locked->fresh(['items', 'subscription.plan', 'tenant']);
            }

            if ((float) $locked->amount_paid > 0.00001 || $locked->status === SubscriptionInvoiceStatus::Paid) {
                throw ValidationException::withMessages([
                    'invoice' => 'Invoices with recorded payments cannot be voided in this MVP. Use adjustment/refund handling.',
                ]);
            }

            if (! in_array($locked->status, [
                SubscriptionInvoiceStatus::Draft,
                SubscriptionInvoiceStatus::Issued,
                SubscriptionInvoiceStatus::Overdue,
                SubscriptionInvoiceStatus::PartiallyPaid,
            ], true)) {
                throw ValidationException::withMessages(['invoice' => 'This invoice cannot be voided.']);
            }

            $before = $locked->only(['status', 'voided_at', 'notes']);
            $reason = trim((string) ($options['reason'] ?? ''));
            $notes = $locked->notes;
            if ($reason !== '') {
                $notes = trim(($notes ? $notes."\n" : '').'[Voided] '.$reason);
            }

            $locked->forceFill([
                'status' => SubscriptionInvoiceStatus::Void->value,
                'voided_at' => now(),
                'notes' => $notes,
            ])->save();

            AuditLogger::log(
                event: 'subscription.invoice.voided',
                entityType: SubscriptionInvoice::class,
                entityId: (string) $locked->id,
                before: $before,
                after: $locked->only(['status', 'voided_at', 'notes']),
                description: "Subscription invoice voided: {$locked->invoice_number}",
            );

            return $locked->fresh(['items', 'subscription.plan', 'tenant']);
        });
    }

    public function nextInvoiceNumber(Carbon $now): string
    {
        $year = (int) $now->format('Y');

        $row = DB::table('subscription_invoice_sequences')
            ->where('year', $year)
            ->lockForUpdate()
            ->first();

        if ($row) {
            $next = ((int) $row->last_number) + 1;
            DB::table('subscription_invoice_sequences')->where('id', $row->id)->update([
                'last_number' => $next,
                'updated_at' => $now,
            ]);
        } else {
            $next = 1;
            DB::table('subscription_invoice_sequences')->insert([
                'year' => $year,
                'last_number' => $next,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return 'SS-INV-'.$year.'-'.str_pad((string) $next, 6, '0', STR_PAD_LEFT);
    }
}
