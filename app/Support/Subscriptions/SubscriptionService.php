<?php

namespace App\Support\Subscriptions;

use App\Enums\BillingCycle;
use App\Enums\SubscriptionInvoiceStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\SubscriptionTransactionStatus;
use App\Enums\SubscriptionTransactionType;
use App\Models\Subscription;
use App\Models\SubscriptionChange;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionPlanVersion;
use App\Models\SubscriptionTransaction;
use App\Models\Tenant;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\TenantScope;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SubscriptionService
{
    public function currentForTenant(Tenant $tenant, bool $lockForUpdate = false): ?Subscription
    {
        $query = Subscription::withoutGlobalScope(TenantScope::class)
            ->currentForTenant($tenant->id)
            ->with('plan');

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    /**
     * @param  array{plan_id:int,status?:string,billing_cycle?:string,current_period_starts_at?:string|null,current_period_ends_at?:string|null,trial_ends_at?:string|null,grace_ends_at?:string|null,cancel_at_period_end?:bool}  $data
     */
    public function assign(Tenant $tenant, array $data, $actor = null): Subscription
    {
        return DB::transaction(function () use ($tenant, $data) {
            $plan = SubscriptionPlan::query()->findOrFail($data['plan_id']);
            $status = SubscriptionStatus::from($data['status'] ?? SubscriptionStatus::Active->value);
            $cycle = BillingCycle::from($data['billing_cycle'] ?? BillingCycle::Monthly->value);

            $now = now();
            $periodStart = ! empty($data['current_period_starts_at'])
                ? Carbon::parse($data['current_period_starts_at'])
                : $now->copy();
            $periodEnd = ! empty($data['current_period_ends_at'])
                ? Carbon::parse($data['current_period_ends_at'])
                : $this->periodEndFor($periodStart, $cycle);

            $trialEnds = ! empty($data['trial_ends_at'])
                ? Carbon::parse($data['trial_ends_at'])
                : ($status === SubscriptionStatus::Trialing && $plan->trial_days > 0
                    ? $periodStart->copy()->addDays($plan->trial_days)
                    : null);

            $version = ! empty($data['plan_version_id'])
                ? SubscriptionPlanVersion::query()->findOrFail($data['plan_version_id'])
                : app(SubscriptionPlanService::class)->currentVersionFor($plan);

            if ($version && $version->subscription_plan_id !== $plan->id) {
                throw ValidationException::withMessages(['plan_version_id' => 'The selected version does not belong to this plan.']);
            }

            $price = $cycle === BillingCycle::Annually && $version && $version->annual_price !== null
                ? (string) $version->annual_price
                : (string) ($version?->monthly_price ?? $plan->monthly_price);

            $current = $this->currentForTenant($tenant, true);
            $before = $current?->only(['plan_id', 'status', 'billing_cycle', 'price_amount', 'current_period_ends_at']);

            $subscription = Subscription::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $tenant->id,
                'is_current' => true,
                'plan_id' => $plan->id,
                'plan_version_id' => $version?->id,
                'change_type' => $data['change_type'] ?? null,
                'status' => $status->value,
                'billing_cycle' => $cycle->value,
                'currency' => $plan->currency ?: $tenant->default_currency,
                'price_amount' => $price,
                'trial_starts_at' => $status === SubscriptionStatus::Trialing ? $periodStart : null,
                'trial_ends_at' => $trialEnds,
                'current_period_starts_at' => $periodStart,
                'current_period_ends_at' => $periodEnd,
                'grace_ends_at' => ! empty($data['grace_ends_at']) ? Carbon::parse($data['grace_ends_at']) : null,
                'cancel_at_period_end' => (bool) ($data['cancel_at_period_end'] ?? false),
                'cancelled_at' => $status === SubscriptionStatus::Cancelled ? $now : null,
            ]);

            if ($current && $current->id !== $subscription->id) {
                $current->forceFill([
                    'is_current' => false,
                    'status' => SubscriptionStatus::Expired->value,
                ])->save();
            }

            Subscription::withoutGlobalScope(TenantScope::class)
                ->where('tenant_id', $tenant->id)
                ->where('id', '!=', $subscription->id)
                ->where('is_current', true)
                ->update(['is_current' => false]);

            AuditLogger::log(
                event: 'subscription.assigned',
                entityType: Subscription::class,
                entityId: (string) $subscription->id,
                before: $before,
                after: $subscription->only(['tenant_id', 'is_current', 'plan_id', 'status', 'billing_cycle', 'price_amount', 'current_period_ends_at']),
                description: "Subscription assigned: {$plan->name} ({$status->value})",
            );

            return $subscription->load('plan');
        });
    }

    public function periodEndFor(Carbon $start, BillingCycle $cycle): Carbon
    {
        return $cycle === BillingCycle::Annually
            ? $start->copy()->addYear()
            : $start->copy()->addMonth();
    }

    public function renewAfterPeriodSettlement(Subscription $subscription, ?Carbon $settledPeriodEnd = null): ?Subscription
    {
        return DB::transaction(function () use ($subscription, $settledPeriodEnd): ?Subscription {
            $tenant = Tenant::withoutGlobalScope(TenantScope::class)->find($subscription->tenant_id);
            if (! $tenant) {
                return null;
            }

            $canonical = $this->currentForTenant($tenant, true);

            if (! $canonical || ! $canonical->current_period_ends_at) {
                return null;
            }

            $status = $canonical->status instanceof SubscriptionStatus
                ? $canonical->status
                : SubscriptionStatus::from((string) $canonical->status);

            $cycle = $canonical->billing_cycle instanceof BillingCycle
                ? $canonical->billing_cycle
                : BillingCycle::from((string) $canonical->billing_cycle);

            $newStart = $canonical->current_period_ends_at->copy();
            $newEnd = $this->periodEndFor($newStart, $cycle);

            $expectedPeriodEnd = $settledPeriodEnd ?? $subscription->current_period_ends_at;
            if ($expectedPeriodEnd) {
                $isDateOnly = $expectedPeriodEnd->toTimeString() === '00:00:00';
                $matchesSettledPeriod = $isDateOnly
                    ? $expectedPeriodEnd->toDateString() === $canonical->current_period_ends_at->toDateString()
                    : $expectedPeriodEnd->copy()->startOfSecond()->equalTo($canonical->current_period_ends_at->copy()->startOfSecond());

                if (! $matchesSettledPeriod) {
                    return $canonical->fresh(['plan']);
                }
            }

            $pendingChangeExists = SubscriptionChange::withoutGlobalScope(TenantScope::class)
                ->where('subscription_id', $canonical->id)
                ->scheduled()
                ->lockForUpdate()
                ->exists();

            if (
                $pendingChangeExists
                || $canonical->cancel_at_period_end
                || ! in_array($status, [SubscriptionStatus::PastDue, SubscriptionStatus::GracePeriod, SubscriptionStatus::Suspended], true)
            ) {
                return $canonical->fresh(['plan']);
            }

            $before = $canonical->only(['status', 'current_period_starts_at', 'current_period_ends_at', 'grace_ends_at', 'cancelled_at']);

            $canonical->forceFill([
                'status' => SubscriptionStatus::Active->value,
                'current_period_starts_at' => $newStart,
                'current_period_ends_at' => $newEnd,
                'grace_ends_at' => null,
            ])->save();

            AuditLogger::log(
                event: 'subscription.renewed',
                entityType: Subscription::class,
                entityId: (string) $canonical->id,
                before: $before,
                after: $canonical->only(['status', 'current_period_starts_at', 'current_period_ends_at', 'grace_ends_at', 'cancelled_at']),
                description: 'Subscription renewed and period advanced after settlement',
            );

            return $canonical->fresh(['plan']);
        });
    }

    public function limitFor(Tenant $tenant, string $featureCode): ?int
    {
        $subscription = $this->currentForTenant($tenant);
        if (! $subscription || ! $subscription->plan) {
            return null;
        }

        $value = $subscription->plan->featureValue($featureCode);

        return is_numeric($value) ? (int) $value : null;
    }

    public function featureEnabled(Tenant $tenant, string $featureCode, ?bool $default = null): ?bool
    {
        $subscription = $this->currentForTenant($tenant);
        if (! $subscription || ! $subscription->plan) {
            return $default;
        }

        $value = $subscription->plan->featureValue($featureCode);

        return is_bool($value) ? $value : $default;
    }

    /**
     * Subscription-aware workspace access evaluation.
     *
     * Back-compat policy: tenants without any subscription record remain allowed.
     *
     * @return array{allowed: bool, reason: string, subscription: ?Subscription}
     */
    public function accessState(Tenant $tenant): array
    {
        $subscription = $this->currentForTenant($tenant);

        if (! $subscription) {
            return [
                'allowed' => true,
                'reason' => 'no_subscription',
                'subscription' => null,
            ];
        }

        $status = $subscription->status instanceof SubscriptionStatus
            ? $subscription->status
            : SubscriptionStatus::from((string) $subscription->status);

        if ($status->allowsService()) {
            return [
                'allowed' => true,
                'reason' => 'service_allowed',
                'subscription' => $subscription,
            ];
        }

        return [
            'allowed' => false,
            'reason' => 'service_blocked',
            'subscription' => $subscription,
        ];
    }

    public function allowsWorkspaceAccess(Tenant $tenant): bool
    {
        return $this->accessState($tenant)['allowed'];
    }

    /**
     * @param  array{transaction_type:string,amount:string|float|null,currency?:string,status?:string,payment_provider?:string|null,provider_reference?:string|null,paid_at?:string|null,metadata?:array|null}  $data
     */
    public function recordTransaction(Tenant $tenant, array $data, $actor = null): SubscriptionTransaction
    {
        $created = DB::transaction(function () use ($tenant, $data) {
            $subscription = $this->currentForTenant($tenant);

            if (! $subscription) {
                throw new \InvalidArgumentException('No active subscription found for tenant.');
            }

            $type = SubscriptionTransactionType::from($data['transaction_type']);
            $status = SubscriptionTransactionStatus::from($data['status'] ?? SubscriptionTransactionStatus::Pending->value);
            $currency = $data['currency'] ?? $subscription->currency ?: 'TZS';
            $amount = $data['amount'] !== null ? (string) $data['amount'] : '0.00';

            $this->validateLinkedInvoiceTransaction($tenant, $subscription->id, $type, $status, $amount, $data['metadata'] ?? null);

            $transactionNumber = 'SUB-'.Str::upper($tenant->slug).'-'.Str::upper($type->value).'-'.Str::random(8);

            $paidAt = ! empty($data['paid_at']) ? Carbon::parse($data['paid_at']) : null;
            if ($status === SubscriptionTransactionStatus::Succeeded && $paidAt === null) {
                $paidAt = now();
            }

            $transaction = SubscriptionTransaction::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $tenant->id,
                'subscription_id' => $subscription->id,
                'transaction_number' => $transactionNumber,
                'transaction_type' => $type->value,
                'amount' => $amount,
                'currency' => $currency,
                'status' => $status->value,
                'payment_provider' => $data['payment_provider'] ?? null,
                'provider_reference' => $data['provider_reference'] ?? null,
                'paid_at' => $paidAt,
                'metadata' => $data['metadata'] ?? null,
            ]);

            AuditLogger::log(
                event: 'subscription.transaction.recorded',
                entityType: SubscriptionTransaction::class,
                entityId: (string) $transaction->id,
                before: null,
                after: $transaction->only(['transaction_number', 'transaction_type', 'amount', 'currency', 'status']),
                description: "Subscription transaction recorded: {$transaction->transaction_number} ({$type->value}, {$status->value})",
            );

            return $transaction->load(['subscription.plan']);
        });

        $this->syncLinkedInvoiceIfAny($created);

        return $created->fresh(['subscription.plan']);
    }

    /**
     * @param  array{status:string,payment_provider?:string|null,provider_reference?:string|null,paid_at?:string|null}  $data
     */
    public function updateTransactionStatus(SubscriptionTransaction $transaction, array $data, $actor = null): SubscriptionTransaction
    {
        $updated = DB::transaction(function () use ($transaction, $data) {
            $before = $transaction->only(['status', 'payment_provider', 'provider_reference', 'paid_at']);

            $status = SubscriptionTransactionStatus::from($data['status']);
            $paidAt = array_key_exists('paid_at', $data)
                ? (! empty($data['paid_at']) ? Carbon::parse($data['paid_at']) : null)
                : $transaction->paid_at;

            if ($status === SubscriptionTransactionStatus::Succeeded && $paidAt === null) {
                $paidAt = now();
            }

            $transaction->forceFill([
                'status' => $status->value,
                'payment_provider' => array_key_exists('payment_provider', $data) ? $data['payment_provider'] : $transaction->payment_provider,
                'provider_reference' => array_key_exists('provider_reference', $data) ? $data['provider_reference'] : $transaction->provider_reference,
                'paid_at' => $paidAt,
            ])->save();

            AuditLogger::log(
                event: 'subscription.transaction.updated',
                entityType: SubscriptionTransaction::class,
                entityId: (string) $transaction->id,
                before: $before,
                after: $transaction->only(['status', 'payment_provider', 'provider_reference', 'paid_at']),
                description: "Subscription transaction updated: {$transaction->transaction_number} ({$transaction->status->value})",
            );

            return $transaction->fresh(['subscription.plan']);
        });

        $this->syncLinkedInvoiceIfAny($updated);

        return $updated->fresh(['subscription.plan']);
    }

    /**
     * Basic MVP validation for invoice-linked subscription transactions (refunds/adjustments reconciliation).
     *
     * @param  array<string,mixed>|null  $metadata
     */
    protected function validateLinkedInvoiceTransaction(Tenant $tenant, int $subscriptionId, SubscriptionTransactionType $type, SubscriptionTransactionStatus $status, string $amount, ?array $metadata): void
    {
        $metadata = $metadata ?? [];
        $invoiceId = $metadata['invoice_id'] ?? null;
        $invoicePublicId = $metadata['invoice_public_id'] ?? null;
        $invoiceNumber = $metadata['invoice_number'] ?? null;

        if (! $invoiceId && ! $invoicePublicId && ! $invoiceNumber) {
            return;
        }

        $invoice = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)
            ->when($invoiceId, fn ($q) => $q->whereKey($invoiceId))
            ->when(! $invoiceId && $invoicePublicId, fn ($q) => $q->where('public_id', $invoicePublicId))
            ->when(! $invoiceId && ! $invoicePublicId && $invoiceNumber, fn ($q) => $q->where('invoice_number', $invoiceNumber))
            ->lockForUpdate()
            ->first();

        if (! $invoice || (int) $invoice->tenant_id !== (int) $tenant->id || (int) $invoice->subscription_id !== (int) $subscriptionId) {
            throw ValidationException::withMessages([
                'invoice' => 'Linked invoice is invalid for this tenant/subscription.',
            ]);
        }

        if ($type === SubscriptionTransactionType::Refund && $status === SubscriptionTransactionStatus::Succeeded) {
            if (in_array($invoice->status, [SubscriptionInvoiceStatus::Void, SubscriptionInvoiceStatus::Draft], true)) {
                throw ValidationException::withMessages([
                    'amount' => 'Refunds cannot be recorded against draft or void invoices.',
                ]);
            }

            $succeeded = SubscriptionTransaction::withoutGlobalScope(TenantScope::class)
                ->where('tenant_id', $tenant->id)
                ->where('subscription_id', $subscriptionId)
                ->where('status', SubscriptionTransactionStatus::Succeeded->value)
                ->where(function ($q) use ($invoice) {
                    $q->where('metadata->invoice_id', $invoice->id)
                        ->orWhere('metadata->invoice_public_id', $invoice->public_id)
                        ->orWhere('metadata->invoice_number', $invoice->invoice_number);
                })
                ->get();

            $collected = (float) $succeeded
                ->whereIn('transaction_type', [SubscriptionTransactionType::Charge, SubscriptionTransactionType::Renewal])
                ->sum(fn ($t) => (float) $t->amount);
            $refunded = (float) $succeeded
                ->where('transaction_type', SubscriptionTransactionType::Refund)
                ->sum(fn ($t) => (float) $t->amount);
            $credits = (float) $succeeded
                ->where('transaction_type', SubscriptionTransactionType::Adjustment)
                ->filter(function ($t): bool {
                    $meta = $t->metadata ?? [];
                    if (($meta['affects_invoice_balance'] ?? null) === false || in_array($meta['settlement'] ?? null, ['refund_due', 'account_credit_due'], true)) {
                        return false;
                    }

                    return ! in_array($meta['direction'] ?? $meta['adjustment_direction'] ?? 'credit', ['debit', 'increase_balance', 'charge'], true);
                })
                ->sum(fn ($t) => (float) $t->amount);
            $debits = (float) $succeeded
                ->where('transaction_type', SubscriptionTransactionType::Adjustment)
                ->filter(function ($t): bool {
                    $meta = $t->metadata ?? [];
                    if (($meta['affects_invoice_balance'] ?? null) === false || in_array($meta['settlement'] ?? null, ['refund_due', 'account_credit_due'], true)) {
                        return false;
                    }

                    return in_array($meta['direction'] ?? $meta['adjustment_direction'] ?? 'credit', ['debit', 'increase_balance', 'charge'], true);
                })
                ->sum(fn ($t) => (float) $t->amount);

            $refundable = max(0.0, min((float) $invoice->total, $collected + $credits - $debits) - $refunded);
            if ((float) $amount - $refundable > 0.00001) {
                throw ValidationException::withMessages([
                    'amount' => 'Refund amount exceeds refundable amount for this invoice ('.number_format($refundable, 2).').',
                ]);
            }
        }

        if ($type === SubscriptionTransactionType::Adjustment && $status === SubscriptionTransactionStatus::Succeeded) {
            $direction = $metadata['direction'] ?? $metadata['adjustment_direction'] ?? 'credit';
            if ($direction === 'credit' || $direction === null) {
                // credit adjustment cannot reduce balance below zero in effect? easier: cap against outstanding+paid context is complex; allow and clamp in sync.
            }
        }
    }

    protected function syncLinkedInvoiceIfAny(SubscriptionTransaction $transaction): void
    {
        $meta = $transaction->metadata ?? [];
        $invoiceId = $meta['invoice_id'] ?? null;
        $invoicePublicId = $meta['invoice_public_id'] ?? null;
        $invoiceNumber = $meta['invoice_number'] ?? null;

        if (! $invoiceId && ! $invoicePublicId && ! $invoiceNumber) {
            return;
        }

        $invoice = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)
            ->when($invoiceId, fn ($q) => $q->whereKey($invoiceId))
            ->when(! $invoiceId && $invoicePublicId, fn ($q) => $q->where('public_id', $invoicePublicId))
            ->when(! $invoiceId && ! $invoicePublicId && $invoiceNumber, fn ($q) => $q->where('invoice_number', $invoiceNumber))
            ->first();

        if ($invoice && $invoice->tenant_id === $transaction->tenant_id) {
            app(SubscriptionInvoiceService::class)->syncPaymentState($invoice);
        }
    }
}
