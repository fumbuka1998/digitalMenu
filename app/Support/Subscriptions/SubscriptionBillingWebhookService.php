<?php

namespace App\Support\Subscriptions;

use App\Enums\SubscriptionTransactionStatus;
use App\Enums\SubscriptionTransactionType;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionTransaction;
use App\Models\Tenant;
use App\Support\Tenancy\TenantScope;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class SubscriptionBillingWebhookService
{
    public function __construct(protected SubscriptionService $subscriptions) {}

    /**
     * Handle a generic provider webhook payload (token-authenticated, idempotent-oriented).
     *
     * Supported payload fields (flexible/common aliases):
     * - provider_reference|reference|transaction_reference|transaction_id (required for reconciliation)
     * - status: succeeded|success|paid|completed|pending|failed|cancelled|refunded
     * - transaction_type|type: charge|renewal|refund|adjustment (default charge)
     * - amount, currency
     * - paid_at
     * - provider|payment_provider
     * - invoice_public_id|invoice_id|invoice_number (+ optional tenant_slug|tenant_public_id)
     * - event_id/idempotency_key (stored in metadata if provided)
     * - adjustment_direction: credit|debit (for adjustments)
     *
     * @param  array<string,mixed>  $payload
     * @return array<string,mixed>
     */
    public function handle(array $payload): array
    {
        $providerReference = $this->stringValue($payload, ['provider_reference', 'reference', 'transaction_reference', 'transaction_id', 'provider_transaction_id']);
        $rawStatus = $this->stringValue($payload, ['status', 'payment_status', 'transaction_status']);
        $status = $rawStatus !== null ? $this->normalizeStatus($rawStatus) : null;
        $rawType = $this->stringValue($payload, ['transaction_type', 'type']);
        $type = $rawType !== null ? $this->normalizeType($rawType) : SubscriptionTransactionType::Charge;

        $invoice = $this->resolveInvoice($payload);
        $transaction = $this->findTransaction($providerReference, $invoice, $payload);

        if ($transaction) {
            $updated = $this->updateExisting($transaction, $status, $payload);

            return [
                'ok' => true,
                'action' => $updated ? 'updated' : 'noop',
                'transaction_public_id' => $transaction->fresh()?->public_id,
                'transaction_number' => $transaction->fresh()?->transaction_number,
                'invoice_public_id' => $invoice?->public_id ?? ($transaction->metadata['invoice_public_id'] ?? null),
            ];
        }

        if (! $invoice) {
            throw ValidationException::withMessages([
                'webhook' => 'No matching transaction found and invoice could not be resolved for recording.',
            ]);
        }

        if (! $providerReference) {
            throw ValidationException::withMessages([
                'provider_reference' => 'provider_reference is required to record a new transaction from webhook.',
            ]);
        }

        $status = $status ?? SubscriptionTransactionStatus::Pending;
        $amount = $this->stringValue($payload, ['amount', 'amount_paid', 'value']);
        if ($amount === null || $amount === '') {
            $amount = $status === SubscriptionTransactionStatus::Succeeded ? (string) $invoice->balance_due : '0.00';
        }

        $tenant = Tenant::withoutGlobalScope(TenantScope::class)->findOrFail($invoice->tenant_id);
        $metadata = array_filter([
            'invoice_id' => $invoice->id,
            'invoice_public_id' => $invoice->public_id,
            'invoice_number' => $invoice->invoice_number,
            'provider_event_id' => $this->stringValue($payload, ['event_id', 'id', 'webhook_id']),
            'webhook' => true,
            'direction' => $type === SubscriptionTransactionType::Adjustment ? ($this->stringValue($payload, ['adjustment_direction', 'direction']) ?: 'credit') : null,
            'notes' => $this->stringValue($payload, ['notes', 'description', 'reason']),
            'webhook_event_ids' => array_values(array_filter([$this->stringValue($payload, ['event_id', 'id', 'webhook_id'])])),
        ], fn ($v) => $v !== null && $v !== '' && $v !== []);

        $data = [
            'transaction_type' => $type->value,
            'amount' => $amount,
            'currency' => $this->stringValue($payload, ['currency']) ?: $invoice->currency,
            'status' => $status->value,
            'payment_provider' => $this->stringValue($payload, ['payment_provider', 'provider', 'gateway']),
            'provider_reference' => $providerReference,
            'paid_at' => $this->stringValue($payload, ['paid_at', 'paid_on']),
            'metadata' => $metadata,
        ];

        try {
            $created = $this->subscriptions->recordTransaction($tenant, $data, null);
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['webhook' => $e->getMessage()]);
        } catch (ValidationException $e) {
            throw $e;
        }

        return [
            'ok' => true,
            'action' => 'created',
            'transaction_public_id' => $created->public_id,
            'transaction_number' => $created->transaction_number,
            'invoice_public_id' => $invoice->public_id,
        ];
    }

    protected function updateExisting(SubscriptionTransaction $transaction, ?SubscriptionTransactionStatus $status, array $payload): bool
    {
        $before = $transaction->only(['status', 'payment_provider', 'provider_reference', 'paid_at']);
        $data = [];

        if ($status !== null) {
            $data['status'] = $status->value;
        }
        $provider = $this->stringValue($payload, ['payment_provider', 'provider', 'gateway']);
        if ($provider !== null) {
            $data['payment_provider'] = $provider;
        }
        $paidAt = $this->stringValue($payload, ['paid_at', 'paid_on']);
        if ($paidAt !== null) {
            $data['paid_at'] = $paidAt;
        }

        // Merge webhook metadata idempotently.
        $eventId = $this->stringValue($payload, ['event_id', 'id', 'webhook_id']);
        if ($eventId) {
            $meta = $transaction->metadata ?? [];
            $seen = (array) ($meta['webhook_event_ids'] ?? []);
            if (! in_array($eventId, $seen, true)) {
                $seen[] = $eventId;
                $meta['webhook_event_ids'] = array_values(array_unique($seen));
                $transaction->forceFill(['metadata' => $meta])->save();
            }
        }

        $targetStatus = $status ?? $transaction->status;
        $targetProvider = array_key_exists('payment_provider', $data) ? $data['payment_provider'] : $transaction->payment_provider;
        $targetPaidAt = array_key_exists('paid_at', $data) ? Carbon::parse($data['paid_at']) : $transaction->paid_at;

        $unchangedStatus = ($targetStatus?->value ?? $targetStatus) === ($transaction->status?->value ?? $transaction->status);
        $unchangedProvider = (string) $targetProvider === (string) $transaction->payment_provider;
        $paidAtEqual = (! $targetPaidAt && ! $transaction->paid_at)
            || ($targetPaidAt && $transaction->paid_at && $targetPaidAt->equalTo($transaction->paid_at));

        if ($unchangedStatus && $unchangedProvider && $paidAtEqual && empty(array_intersect_key($data, ['status' => 1, 'payment_provider' => 1, 'paid_at' => 1]))) {
            return false;
        }
        if ($unchangedStatus && $unchangedProvider && $paidAtEqual) {
            return false;
        }

        if (! array_key_exists('status', $data)) {
            $data['status'] = $transaction->status->value;
        }

        $this->subscriptions->updateTransactionStatus($transaction, $data, null);

        return true;
    }

    protected function findTransaction(?string $providerReference, ?SubscriptionInvoice $invoice, array $payload): ?SubscriptionTransaction
    {
        if ($providerReference) {
            $q = SubscriptionTransaction::withoutGlobalScope(TenantScope::class)
                ->where('provider_reference', $providerReference);

            if ($invoice) {
                $q->where('tenant_id', $invoice->tenant_id);
            }

            $found = $q->latest('id')->first();
            if ($found) {
                return $found;
            }
        }

        $publicId = $this->stringValue($payload, ['transaction_public_id']);
        if ($publicId) {
            return SubscriptionTransaction::withoutGlobalScope(TenantScope::class)
                ->where('public_id', $publicId)
                ->first();
        }

        return null;
    }

    protected function resolveInvoice(array $payload): ?SubscriptionInvoice
    {
        $invoicePublicId = $this->stringValue($payload, ['invoice_public_id']);
        $invoiceNumber = $this->stringValue($payload, ['invoice_number']);
        $invoiceId = $this->stringValue($payload, ['invoice_id']);

        $q = SubscriptionInvoice::withoutGlobalScope(TenantScope::class);
        $found = null;

        if ($invoicePublicId) {
            $found = (clone $q)->where('public_id', $invoicePublicId)->first();
        }
        if (! $found && $invoiceNumber) {
            $found = (clone $q)->where('invoice_number', $invoiceNumber)->first();
        }
        if (! $found && $invoiceId) {
            $found = (clone $q)->whereKey($invoiceId)->first();
        }

        if (! $found) {
            return null;
        }

        $tenantSlug = $this->stringValue($payload, ['tenant_slug']);
        $tenantPublicId = $this->stringValue($payload, ['tenant_public_id', 'tenant_id_public']);
        if ($tenantSlug || $tenantPublicId) {
            $tenant = Tenant::withoutGlobalScope(TenantScope::class)->find($found->tenant_id);
            if ($tenantSlug && $tenant && $tenant->slug !== $tenantSlug) {
                return null;
            }
            if ($tenantPublicId && $tenant && $tenant->public_id !== $tenantPublicId) {
                return null;
            }
        }

        return $found;
    }

    protected function normalizeStatus(?string $status): SubscriptionTransactionStatus
    {
        $status = strtolower(trim((string) $status));

        return match ($status) {
            'succeeded', 'success', 'successful', 'paid', 'completed', 'complete', 'confirmed' => SubscriptionTransactionStatus::Succeeded,
            'failed', 'failure', 'declined', 'error', 'cancelled', 'canceled', 'voided' => SubscriptionTransactionStatus::Failed,
            'refunded' => SubscriptionTransactionStatus::Refunded,
            default => SubscriptionTransactionStatus::Pending,
        };
    }

    protected function normalizeType(?string $type): SubscriptionTransactionType
    {
        $type = strtolower(trim((string) $type));

        return match ($type) {
            'renewal' => SubscriptionTransactionType::Renewal,
            'refund' => SubscriptionTransactionType::Refund,
            'adjustment', 'credit', 'debit' => SubscriptionTransactionType::Adjustment,
            default => SubscriptionTransactionType::Charge,
        };
    }

    protected function stringValue(array $payload, array $keys): ?string
    {
        foreach ($keys as $key) {
            $value = Arr::get($payload, $key);
            if ($value === null) {
                continue;
            }
            $value = is_scalar($value) ? (string) $value : null;
            if ($value !== null && $value !== '') {
                return $value;
            }
        }

        return null;
    }
}
