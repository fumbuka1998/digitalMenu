<?php

namespace App\Support\Subscriptions;

use App\Enums\SubscriptionCreditNoteStatus;
use App\Enums\SubscriptionInvoiceStatus;
use App\Enums\SubscriptionTransactionStatus;
use App\Enums\SubscriptionTransactionType;
use App\Models\SubscriptionCreditNote;
use App\Models\SubscriptionCreditNoteItem;
use App\Models\SubscriptionInvoice;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\TenantScope;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubscriptionCreditNoteService
{
    public function __construct(
        protected SubscriptionService $subscriptions,
        protected SubscriptionInvoiceService $invoices,
        protected SubscriptionCreditLedgerService $ledger,
    ) {}

    /**
     * @param  array{total?:string|float|int,reason?:string|null,notes?:string|null,issue?:bool,item_amounts?:array<int|string,mixed>}  $data
     */
    public function createForInvoice(SubscriptionInvoice $invoice, array $data, $actor = null): SubscriptionCreditNote
    {
        return DB::transaction(function () use ($invoice, $data, $actor) {
            $lockedInvoice = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)
                ->with('items')
                ->whereKey($invoice->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertInvoiceSupportsCreditNote($lockedInvoice);

            $manualAllocations = $this->normalizeManualAllocations($lockedInvoice, $data['item_amounts'] ?? null);

            if ($manualAllocations !== null) {
                $amount = round((float) array_sum($manualAllocations), 2);
                if ($amount <= 0.00001) {
                    throw ValidationException::withMessages(['item_amounts' => 'Enter at least one line-item credit amount.']);
                }
            } else {
                $amount = $this->normalizeAmount($data['total'] ?? null);
                if ($amount <= 0.00001) {
                    throw ValidationException::withMessages(['total' => 'Credit note amount must be greater than zero.']);
                }
            }

            $creditable = $this->creditableAmount($lockedInvoice);
            if ($amount - $creditable > 0.00001) {
                $label = (float) $lockedInvoice->balance_due > 0.00001 ? 'outstanding balance' : 'remaining paid amount';
                $key = $manualAllocations !== null ? 'item_amounts' : 'total';
                throw ValidationException::withMessages([
                    $key => 'Credit note amount cannot exceed the invoice '.$label.' ('.number_format($creditable, 2).').',
                ]);
            }

            $allocationMode = $manualAllocations !== null ? 'manual_per_line' : 'proportional_invoice_items';
            $now = now();
            $creditNote = SubscriptionCreditNote::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $lockedInvoice->tenant_id,
                'subscription_id' => $lockedInvoice->subscription_id,
                'subscription_invoice_id' => $lockedInvoice->id,
                'credit_note_number' => $this->nextNumber($now),
                'status' => SubscriptionCreditNoteStatus::Draft->value,
                'currency' => $lockedInvoice->currency,
                'issue_date' => null,
                'total' => number_format($amount, 2, '.', ''),
                'reason' => $this->nullableString($data['reason'] ?? null),
                'notes' => $this->nullableString($data['notes'] ?? null),
                'metadata' => [
                    'invoice_number' => $lockedInvoice->invoice_number,
                    'invoice_public_id' => $lockedInvoice->public_id,
                    'created_from' => 'platform_credit_note',
                    'allocation' => $allocationMode,
                ],
                'created_by_user_id' => $actor?->id,
            ]);

            $this->snapshotItems($creditNote, $lockedInvoice, $amount, $manualAllocations);

            AuditLogger::log(
                event: 'subscription.credit_note.created',
                entityType: SubscriptionCreditNote::class,
                entityId: (string) $creditNote->id,
                before: null,
                after: $creditNote->only(['credit_note_number', 'status', 'total', 'currency', 'subscription_invoice_id']),
                description: "Subscription credit note created: {$creditNote->credit_note_number}",
            );

            if (! empty($data['issue'])) {
                $creditNote = $this->issue($creditNote, $actor);
            }

            return $creditNote->fresh(['invoice', 'tenant', 'subscription.plan', 'createdBy', 'items.invoiceItem']);
        });
    }

    public function issue(SubscriptionCreditNote $creditNote, $actor = null): SubscriptionCreditNote
    {
        return DB::transaction(function () use ($creditNote, $actor) {
            $locked = SubscriptionCreditNote::withoutGlobalScope(TenantScope::class)
                ->with('items')
                ->whereKey($creditNote->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== SubscriptionCreditNoteStatus::Draft) {
                throw ValidationException::withMessages(['credit_note' => 'Only draft credit notes can be issued.']);
            }

            $invoice = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)
                ->whereKey($locked->subscription_invoice_id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertInvoiceSupportsCreditNote($invoice);

            $amount = (float) $locked->total;
            $invoice = $this->invoices->syncPaymentState($invoice);
            $creditable = $this->creditableAmount($invoice, $locked->id);
            if ($amount - $creditable > 0.00001) {
                $label = (float) $invoice->balance_due > 0.00001 ? 'current outstanding balance' : 'remaining paid amount';
                throw ValidationException::withMessages([
                    'credit_note' => 'Credit note amount exceeds the '.$label.' ('.number_format($creditable, 2).').',
                ]);
            }

            $affectsInvoiceBalance = (float) $invoice->balance_due > 0.00001;

            $before = $locked->only(['status', 'issued_at', 'issue_date', 'metadata']);
            $metadata = $locked->metadata ?? [];

            $locked->forceFill([
                'status' => SubscriptionCreditNoteStatus::Issued->value,
                'issue_date' => $locked->issue_date?->toDateString() ?? now()->toDateString(),
                'issued_at' => now(),
            ])->save();

            $transaction = $this->subscriptions->recordTransaction($invoice->tenant, [
                'transaction_type' => SubscriptionTransactionType::Adjustment->value,
                'amount' => number_format($amount, 2, '.', ''),
                'currency' => $locked->currency,
                'status' => SubscriptionTransactionStatus::Succeeded->value,
                'payment_provider' => 'credit_note',
                'provider_reference' => $locked->credit_note_number,
                'paid_at' => now()->toDateTimeString(),
                'metadata' => array_merge($metadata, [
                    'invoice_id' => $invoice->id,
                    'invoice_public_id' => $invoice->public_id,
                    'invoice_number' => $invoice->invoice_number,
                    'credit_note_id' => $locked->id,
                    'credit_note_public_id' => $locked->public_id,
                    'credit_note_number' => $locked->credit_note_number,
                    'direction' => 'credit',
                    'reason' => $locked->reason,
                    'source' => 'subscription_credit_note',
                    'affects_invoice_balance' => $affectsInvoiceBalance,
                    'settlement' => $affectsInvoiceBalance ? 'invoice_balance' : 'refund_due',
                ]),
            ]);

            $metadata['adjustment_transaction_id'] = $transaction->id;
            $metadata['adjustment_transaction_number'] = $transaction->transaction_number;
            $metadata['affects_invoice_balance'] = $affectsInvoiceBalance;
            $metadata['settlement'] = $affectsInvoiceBalance ? 'invoice_balance' : 'refund_due';
            $locked->forceFill(['metadata' => $metadata])->save();

            if (! $affectsInvoiceBalance) {
                $this->ledger->record([
                    'tenant_id' => $invoice->tenant_id,
                    'subscription_id' => $invoice->subscription_id,
                    'subscription_invoice_id' => $invoice->id,
                    'subscription_credit_note_id' => $locked->id,
                    'subscription_transaction_id' => $transaction->id,
                    'entry_type' => 'credit_issued',
                    'amount' => number_format($amount, 2, '.', ''),
                    'currency' => $locked->currency,
                    'description' => "Credit issued from {$locked->credit_note_number}",
                    'metadata' => [
                        'source' => 'subscription_credit_note',
                        'settlement' => $metadata['settlement'],
                    ],
                    'created_by_user_id' => $actor?->id,
                ]);
            }

            AuditLogger::log(
                event: 'subscription.credit_note.issued',
                entityType: SubscriptionCreditNote::class,
                entityId: (string) $locked->id,
                before: $before,
                after: $locked->only(['status', 'issued_at', 'issue_date']) + ['transaction_id' => $transaction->id],
                description: "Subscription credit note issued: {$locked->credit_note_number}",
            );

            $this->invoices->syncPaymentState($invoice);

            return $locked->fresh(['invoice', 'tenant', 'subscription.plan', 'createdBy', 'items.invoiceItem']);
        });
    }

    /**
     * @param  array{reason?:string|null}  $options
     */
    /**
     * @param  array{total?:string|float|int,reason?:string|null,notes?:string|null,issue?:bool,item_amounts?:array<int|string,mixed>}  $data
     */
    public function updateDraft(SubscriptionCreditNote $creditNote, array $data, $actor = null): SubscriptionCreditNote
    {
        return DB::transaction(function () use ($creditNote, $data, $actor) {
            $locked = SubscriptionCreditNote::withoutGlobalScope(TenantScope::class)
                ->with('items')
                ->whereKey($creditNote->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== SubscriptionCreditNoteStatus::Draft) {
                throw ValidationException::withMessages(['credit_note' => 'Only draft credit notes can be edited.']);
            }

            $lockedInvoice = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)
                ->with('items')
                ->whereKey($locked->subscription_invoice_id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertInvoiceSupportsCreditNote($lockedInvoice);

            $manualAllocations = $this->normalizeManualAllocations($lockedInvoice, $data['item_amounts'] ?? null);

            if ($manualAllocations !== null) {
                $amount = round((float) array_sum($manualAllocations), 2);
                if ($amount <= 0.00001) {
                    throw ValidationException::withMessages(['item_amounts' => 'Enter at least one line-item credit amount.']);
                }
            } else {
                $amount = $this->normalizeAmount($data['total'] ?? null);
                if ($amount <= 0.00001) {
                    throw ValidationException::withMessages(['total' => 'Credit note amount must be greater than zero.']);
                }
            }

            $creditable = $this->creditableAmount($lockedInvoice);
            if ($amount - $creditable > 0.00001) {
                $label = (float) $lockedInvoice->balance_due > 0.00001 ? 'outstanding balance' : 'remaining paid amount';
                $key = $manualAllocations !== null ? 'item_amounts' : 'total';
                throw ValidationException::withMessages([
                    $key => 'Credit note amount cannot exceed the invoice '.$label.' ('.number_format($creditable, 2).').',
                ]);
            }

            $allocationMode = $manualAllocations !== null ? 'manual_per_line' : 'proportional_invoice_items';
            $before = $locked->only(['total', 'reason', 'notes', 'metadata', 'status']);

            $metadata = $locked->metadata ?? [];
            $metadata['allocation'] = $allocationMode;

            $locked->forceFill([
                'total' => number_format($amount, 2, '.', ''),
                'reason' => $this->nullableString($data['reason'] ?? null),
                'notes' => $this->nullableString($data['notes'] ?? null),
                'metadata' => $metadata,
            ])->save();

            $locked->items()->delete();
            $this->snapshotItems($locked, $lockedInvoice, $amount, $manualAllocations);

            AuditLogger::log(
                event: 'subscription.credit_note.updated',
                entityType: SubscriptionCreditNote::class,
                entityId: (string) $locked->id,
                before: $before,
                after: $locked->fresh()->only(['total', 'reason', 'notes', 'metadata', 'status']),
                description: "Subscription credit note updated: {$locked->credit_note_number}",
            );

            if (! empty($data['issue'])) {
                return $this->issue($locked, $actor);
            }

            return $locked->fresh(['invoice', 'tenant', 'subscription.plan', 'createdBy', 'items.invoiceItem']);
        });
    }

    public function void(SubscriptionCreditNote $creditNote, array $options = [], $actor = null): SubscriptionCreditNote
    {
        return DB::transaction(function () use ($creditNote, $options) {
            $locked = SubscriptionCreditNote::withoutGlobalScope(TenantScope::class)
                ->whereKey($creditNote->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === SubscriptionCreditNoteStatus::Void) {
                return $locked->fresh(['invoice', 'tenant', 'subscription.plan', 'createdBy', 'items.invoiceItem']);
            }

            if ($locked->status === SubscriptionCreditNoteStatus::Issued) {
                throw ValidationException::withMessages([
                    'credit_note' => 'Issued credit notes cannot be voided in this MVP because they affect invoice balances. Record a correcting adjustment instead.',
                ]);
            }

            $before = $locked->only(['status', 'voided_at', 'notes']);
            $reason = trim((string) ($options['reason'] ?? ''));
            $notes = $locked->notes;
            if ($reason !== '') {
                $notes = trim(($notes ? $notes."\n" : '').'[Voided] '.$reason);
            }

            $locked->forceFill([
                'status' => SubscriptionCreditNoteStatus::Void->value,
                'voided_at' => now(),
                'notes' => $notes,
            ])->save();

            AuditLogger::log(
                event: 'subscription.credit_note.voided',
                entityType: SubscriptionCreditNote::class,
                entityId: (string) $locked->id,
                before: $before,
                after: $locked->only(['status', 'voided_at', 'notes']),
                description: "Subscription credit note voided: {$locked->credit_note_number}",
            );

            return $locked->fresh(['invoice', 'tenant', 'subscription.plan', 'createdBy', 'items.invoiceItem']);
        });
    }

    public function nextNumber(Carbon $now): string
    {
        $year = (int) $now->format('Y');

        $row = DB::table('subscription_credit_note_sequences')
            ->where('year', $year)
            ->lockForUpdate()
            ->first();

        if ($row) {
            $next = ((int) $row->last_number) + 1;
            DB::table('subscription_credit_note_sequences')->where('id', $row->id)->update([
                'last_number' => $next,
                'updated_at' => $now,
            ]);
        } else {
            $next = 1;
            DB::table('subscription_credit_note_sequences')->insert([
                'year' => $year,
                'last_number' => $next,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return 'SS-CN-'.$year.'-'.str_pad((string) $next, 6, '0', STR_PAD_LEFT);
    }

    /**
     * @param  array<int,float>|null  $manualAllocations  [invoice_item_id => amount]
     */
    protected function snapshotItems(SubscriptionCreditNote $creditNote, SubscriptionInvoice $invoice, float $amount, ?array $manualAllocations = null): void
    {
        $invoice->loadMissing('items');
        $items = $invoice->items->values();
        $count = $items->count();

        if ($manualAllocations !== null) {
            foreach ($items as $item) {
                $allocated = round((float) ($manualAllocations[$item->id] ?? 0), 2);
                if ($allocated <= 0.00001) {
                    continue;
                }

                $creditNote->items()->create([
                    'subscription_invoice_item_id' => $item->id,
                    'description' => $item->description,
                    'item_type' => $item->item_type ?: 'credit',
                    'quantity' => '1.00',
                    'unit_price' => number_format($allocated, 2, '.', ''),
                    'line_total' => number_format($allocated, 2, '.', ''),
                    'metadata' => [
                        'allocation' => 'manual',
                        'source_invoice_item_id' => $item->id,
                        'source_line_total' => number_format((float) $item->line_total, 2, '.', ''),
                    ],
                ]);
            }

            if ($creditNote->items()->count() === 0) {
                $creditNote->items()->create([
                    'subscription_invoice_item_id' => null,
                    'description' => 'Credit applied to invoice '.$invoice->invoice_number,
                    'item_type' => 'credit',
                    'quantity' => '1.00',
                    'unit_price' => number_format($amount, 2, '.', ''),
                    'line_total' => number_format($amount, 2, '.', ''),
                    'metadata' => ['allocation' => 'manual_fallback'],
                ]);
            }

            return;
        }

        if ($count === 0) {
            $creditNote->items()->create([
                'subscription_invoice_item_id' => null,
                'description' => 'Credit applied to invoice '.$invoice->invoice_number,
                'item_type' => 'credit',
                'quantity' => '1.00',
                'unit_price' => number_format($amount, 2, '.', ''),
                'line_total' => number_format($amount, 2, '.', ''),
                'metadata' => ['allocation' => 'single_line_fallback'],
            ]);

            return;
        }

        $invoiceTotal = (float) $items->sum(fn ($item) => (float) $item->line_total);
        if ($invoiceTotal <= 0.00001) {
            $invoiceTotal = (float) $invoice->total;
        }

        $remaining = round($amount, 2);
        $lastIndex = $count - 1;

        foreach ($items as $index => $item) {
            $itemTotal = (float) $item->line_total;
            if ($index === $lastIndex) {
                $allocated = $remaining;
            } elseif ($invoiceTotal > 0.00001) {
                $allocated = round($amount * ($itemTotal / $invoiceTotal), 2);
                $allocated = max(0.0, min($allocated, $remaining));
            } else {
                $allocated = round($amount / $count, 2);
                $allocated = max(0.0, min($allocated, $remaining));
            }

            $remaining = round($remaining - $allocated, 2);

            $creditNote->items()->create([
                'subscription_invoice_item_id' => $item->id,
                'description' => $item->description,
                'item_type' => $item->item_type ?: 'credit',
                'quantity' => '1.00',
                'unit_price' => number_format($allocated, 2, '.', ''),
                'line_total' => number_format($allocated, 2, '.', ''),
                'metadata' => [
                    'allocation' => 'proportional',
                    'source_invoice_item_id' => $item->id,
                    'source_line_total' => number_format($itemTotal, 2, '.', ''),
                    'source_invoice_total' => number_format($invoiceTotal, 2, '.', ''),
                ],
            ]);
        }

        if (abs($remaining) > 0.00001) {
            $last = $creditNote->items()->latest('id')->first();
            if ($last) {
                $adjusted = round(((float) $last->line_total) + $remaining, 2);
                $last->forceFill([
                    'unit_price' => number_format($adjusted, 2, '.', ''),
                    'line_total' => number_format($adjusted, 2, '.', ''),
                ])->save();
            }
        }
    }

    protected function assertInvoiceSupportsCreditNote(SubscriptionInvoice $invoice): void
    {
        if (! $invoice->subscription_id) {
            throw ValidationException::withMessages(['invoice' => 'Invoice must be linked to a subscription.']);
        }

        if (in_array($invoice->status, [SubscriptionInvoiceStatus::Draft, SubscriptionInvoiceStatus::Void, SubscriptionInvoiceStatus::Uncollectible], true)) {
            throw ValidationException::withMessages(['invoice' => 'Credit notes can only be created for issued, overdue, partially paid, or paid invoices.']);
        }

        if ($this->creditableAmount($invoice) <= 0.00001) {
            throw ValidationException::withMessages(['invoice' => 'Invoice has no creditable amount remaining.']);
        }
    }

    /**
     * @return array<int,float>
     */
    public function remainingCreditableByInvoiceItem(SubscriptionInvoice $invoice): array
    {
        $invoice->loadMissing('items');

        $credited = SubscriptionCreditNoteItem::withoutGlobalScope(TenantScope::class)
            ->whereHas('creditNote', function ($q) use ($invoice) {
                $q->withoutGlobalScope(TenantScope::class)
                    ->where('subscription_invoice_id', $invoice->id)
                    ->where('status', SubscriptionCreditNoteStatus::Issued->value);
            })
            ->selectRaw('subscription_invoice_item_id, SUM(line_total) as credited')
            ->groupBy('subscription_invoice_item_id')
            ->pluck('credited', 'subscription_invoice_item_id');

        $remaining = [];
        foreach ($invoice->items as $item) {
            $remaining[$item->id] = max(0.0, round((float) $item->line_total - (float) ($credited[$item->id] ?? 0), 2));
        }

        return $remaining;
    }

    /**
     * @return array<int,float>|null
     */
    protected function normalizeManualAllocations(SubscriptionInvoice $invoice, mixed $raw): ?array
    {
        if (! is_array($raw)) {
            return null;
        }

        $invoice->loadMissing('items');
        $validIds = $invoice->items->pluck('id')->map(fn ($id) => (int) $id)->all();
        $remainingByItem = $this->remainingCreditableByInvoiceItem($invoice);

        $allocations = [];
        $hasPositive = false;
        $hadInput = false;

        foreach ($raw as $itemId => $value) {
            $itemId = (int) $itemId;
            if ($itemId <= 0 || ! in_array($itemId, $validIds, true)) {
                continue;
            }

            if ($value !== null && $value !== '') {
                $hadInput = true;
            }

            $amount = $this->normalizeAmount($value);
            if ($amount < 0) {
                throw ValidationException::withMessages(['item_amounts.'.$itemId => 'Line-item credit amount cannot be negative.']);
            }

            $amount = round($amount, 2);
            if ($amount <= 0.00001) {
                continue;
            }

            $remaining = $remainingByItem[$itemId] ?? 0.0;
            if ($amount - $remaining > 0.00001) {
                throw ValidationException::withMessages([
                    'item_amounts.'.$itemId => 'Line-item credit amount exceeds remaining creditable for that line ('.number_format($remaining, 2).').',
                ]);
            }

            $allocations[$itemId] = $amount;
            $hasPositive = true;
        }

        if (! $hasPositive) {
            if ($hadInput) {
                throw ValidationException::withMessages(['item_amounts' => 'Enter at least one line-item credit amount.']);
            }

            return null;
        }

        return $allocations;
    }

    public function creditableAmount(SubscriptionInvoice $invoice, ?int $excludingCreditNoteId = null): float
    {
        $issuedCreditNotes = SubscriptionCreditNote::withoutGlobalScope(TenantScope::class)
            ->where('subscription_invoice_id', $invoice->id)
            ->where('status', SubscriptionCreditNoteStatus::Issued->value)
            ->when($excludingCreditNoteId, fn ($q) => $q->whereKeyNot($excludingCreditNoteId))
            ->get(['id', 'total', 'metadata']);

        if ((float) $invoice->balance_due > 0.00001) {
            return max(0.0, round((float) $invoice->balance_due, 2));
        }

        $refundDueCredited = (float) $issuedCreditNotes->filter(function (SubscriptionCreditNote $creditNote): bool {
            $meta = $creditNote->metadata ?? [];

            return ($meta['affects_invoice_balance'] ?? null) === false
                || in_array($meta['settlement'] ?? null, ['refund_due', 'account_credit_due'], true);
        })->sum('total');

        $settledAmount = (float) $invoice->amount_paid;
        if ($settledAmount <= 0.00001 && $invoice->status === SubscriptionInvoiceStatus::Paid) {
            $settledAmount = (float) $invoice->total;
        }

        if ($settledAmount <= 0.00001) {
            return 0.0;
        }

        return max(0.0, round($settledAmount - $refundDueCredited, 2));
    }

    protected function normalizeAmount(mixed $value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }

        return (float) $value;
    }

    protected function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
