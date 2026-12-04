<?php

namespace App\Support\Subscriptions;

use App\Enums\SubscriptionInvoiceStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Models\Tenant;
use App\Notifications\Billing\SubscriptionInvoiceDueSoon;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\TenantScope;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SubscriptionLifecycleService
{
    public function __construct(
        protected SubscriptionService $subscriptions,
        protected SubscriptionInvoiceService $invoices,
        protected SubscriptionPlanChangeService $planChanges,
    ) {}

    /**
     * Enforce time-based subscription lifecycle transitions.
     *
     * Idempotent: only transitions records whose dates/status require change.
     *
     * @return array{scanned:int, transitioned:int, transitions: array<string,int>, changes_applied:int, changes_failed:int}
     */
    public function enforce(?Carbon $now = null): array
    {
        $now = $now?->copy() ?? now();
        $changes = $this->planChanges->applyDueChanges($now);
        $summary = [
            'scanned' => 0,
            'transitioned' => 0,
            'transitions' => [],
            'changes_applied' => $changes['applied'],
            'changes_failed' => $changes['failed'],
        ];

        Subscription::withoutGlobalScope(TenantScope::class)
            ->canonical()
            ->whereIn('status', [
                SubscriptionStatus::Trialing->value,
                SubscriptionStatus::Active->value,
                SubscriptionStatus::PastDue->value,
                SubscriptionStatus::GracePeriod->value,
                SubscriptionStatus::Cancelled->value,
            ])
            ->orderBy('id')
            ->chunkById(100, function ($subscriptions) use ($now, &$summary): void {
                foreach ($subscriptions as $subscription) {
                    $summary['scanned']++;
                    $result = $this->enforceOne($subscription, $now);
                    if ($result !== null) {
                        $summary['transitioned']++;
                        $summary['transitions'][$result] = ($summary['transitions'][$result] ?? 0) + 1;
                    }
                }
            });

        $this->syncOverdueInvoices($now);

        return $summary;
    }

    protected function enforceOne(Subscription $subscription, Carbon $now): ?string
    {
        $status = $subscription->status instanceof SubscriptionStatus
            ? $subscription->status
            : SubscriptionStatus::from((string) $subscription->status);

        return match ($status) {
            SubscriptionStatus::Trialing => $this->enforceTrialing($subscription, $now),
            SubscriptionStatus::Active => $this->enforceActive($subscription, $now),
            SubscriptionStatus::PastDue => $this->enforcePastDue($subscription, $now),
            SubscriptionStatus::GracePeriod => $this->enforceGracePeriod($subscription, $now),
            SubscriptionStatus::Cancelled => $this->enforceCancelled($subscription, $now),
            default => null,
        };
    }

    protected function enforceTrialing(Subscription $subscription, Carbon $now): ?string
    {
        if (! $subscription->trial_ends_at || $subscription->trial_ends_at->gt($now)) {
            return null;
        }

        return $this->transition($subscription, SubscriptionStatus::Expired, $now, [
            'reason' => 'trial_ended',
        ], 'trialing->expired');
    }

    protected function enforceActive(Subscription $subscription, Carbon $now): ?string
    {
        if (! $subscription->current_period_ends_at || $subscription->current_period_ends_at->gt($now)) {
            return null;
        }

        if ($subscription->cancel_at_period_end) {
            return $this->transition($subscription, SubscriptionStatus::Expired, $now, [
                'reason' => 'cancelled_at_period_end',
                'cancelled_at' => $subscription->cancelled_at ?? $now,
            ], 'active->expired(cancelled)');
        }

        $this->ensurePeriodInvoice($subscription);

        $graceEndsAt = $subscription->grace_ends_at;
        if (! $graceEndsAt || $graceEndsAt->lte($subscription->current_period_ends_at)) {
            $graceEndsAt = $now->copy()->addDays(7);
        }

        return $this->transition($subscription, SubscriptionStatus::PastDue, $now, [
            'reason' => 'period_ended',
            'grace_ends_at' => $graceEndsAt,
        ], 'active->past_due');
    }

    protected function enforcePastDue(Subscription $subscription, Carbon $now): ?string
    {
        if ($subscription->grace_ends_at && $subscription->grace_ends_at->lte($now)) {
            $this->ensurePeriodInvoice($subscription);

            return $this->transition($subscription, SubscriptionStatus::Suspended, $now, [
                'reason' => 'grace_ended',
            ], 'past_due->suspended');
        }

        if (! $subscription->grace_ends_at) {
            $this->ensurePeriodInvoice($subscription);

            return $this->transition($subscription, SubscriptionStatus::PastDue, $now, [
                'reason' => 'grace_window_defaulted',
                'grace_ends_at' => $now->copy()->addDays(7),
            ], 'past_due->grace_defaulted');
        }

        $this->ensurePeriodInvoice($subscription);

        return null;
    }

    protected function enforceGracePeriod(Subscription $subscription, Carbon $now): ?string
    {
        if ($subscription->grace_ends_at && $subscription->grace_ends_at->lte($now)) {
            $this->ensurePeriodInvoice($subscription);

            return $this->transition($subscription, SubscriptionStatus::Suspended, $now, [
                'reason' => 'grace_ended',
            ], 'grace_period->suspended');
        }

        $this->ensurePeriodInvoice($subscription);

        return null;
    }

    protected function enforceCancelled(Subscription $subscription, Carbon $now): ?string
    {
        if (! $subscription->current_period_ends_at || $subscription->current_period_ends_at->gt($now)) {
            return null;
        }

        return $this->transition($subscription, SubscriptionStatus::Expired, $now, [
            'reason' => 'cancelled_period_ended',
            'cancelled_at' => $subscription->cancelled_at ?? $now,
        ], 'cancelled->expired');
    }

    /**
     * @param  array<string,mixed>  $attributes
     */
    protected function transition(Subscription $subscription, SubscriptionStatus $to, Carbon $now, array $attributes, string $label): ?string
    {
        $from = $subscription->status instanceof SubscriptionStatus
            ? $subscription->status
            : SubscriptionStatus::from((string) $subscription->status);

        if ($from === $to && empty($attributes)) {
            return null;
        }

        return DB::transaction(function () use ($subscription, $from, $to, $attributes, $label): ?string {
            $fresh = Subscription::withoutGlobalScope(TenantScope::class)
                ->whereKey($subscription->id)
                ->lockForUpdate()
                ->first();

            if (! $fresh) {
                return null;
            }

            $current = $fresh->status instanceof SubscriptionStatus
                ? $fresh->status
                : SubscriptionStatus::from((string) $fresh->status);

            // Re-check idempotency under lock.
            if ($current === $to && $this->attributesAlreadyApplied($fresh, $attributes)) {
                return null;
            }

            $before = $fresh->only(['status', 'trial_ends_at', 'current_period_ends_at', 'grace_ends_at', 'cancelled_at', 'cancel_at_period_end']);

            $payload = ['status' => $to->value];
            foreach ($attributes as $key => $value) {
                if ($key === 'reason') {
                    continue;
                }
                $payload[$key] = $value;
            }

            $fresh->forceFill($payload)->save();

            AuditLogger::log(
                event: 'subscription.lifecycle.transition',
                entityType: Subscription::class,
                entityId: (string) $fresh->id,
                before: $before,
                after: $fresh->only(['status', 'trial_ends_at', 'current_period_ends_at', 'grace_ends_at', 'cancelled_at', 'cancel_at_period_end']),
                description: "Subscription lifecycle: {$from->value} -> {$to->value}".(isset($attributes['reason']) ? " ({$attributes['reason']})" : ''),
            );

            return $label;
        });
    }

    protected function ensurePeriodInvoice(Subscription $subscription): void
    {
        if (! $subscription->current_period_starts_at || ! $subscription->current_period_ends_at) {
            return;
        }

        $tenant = Tenant::withoutGlobalScope(TenantScope::class)->find($subscription->tenant_id);
        if (! $tenant) {
            return;
        }

        $this->invoices->ensureForCurrentPeriod($tenant, ['issue' => true]);
    }

    protected function syncOverdueInvoices(Carbon $now): void
    {
        SubscriptionInvoice::withoutGlobalScope(TenantScope::class)
            ->whereIn('status', [
                SubscriptionInvoiceStatus::Issued->value,
                SubscriptionInvoiceStatus::PartiallyPaid->value,
            ])
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', $now->toDateString())
            ->where('balance_due', '>', 0)
            ->orderBy('id')
            ->chunkById(100, function ($invoices): void {
                foreach ($invoices as $invoice) {
                    $this->invoices->syncPaymentState($invoice);
                }
            });

        $dueSoonConfig = config('subscriptions.invoice_due_soon_days', 3);

        if (is_array($dueSoonConfig)) {
            $thresholds = array_values(array_unique(array_filter(array_map('intval', $dueSoonConfig), fn ($d) => $d >= 0)));
            sort($thresholds);
            $maxDays = $thresholds === [] ? 0 : max($thresholds);

            if ($maxDays > 0) {
                $reminderUntil = $now->copy()->addDays($maxDays)->toDateString();
                SubscriptionInvoice::withoutGlobalScope(TenantScope::class)
                    ->with('tenant')
                    ->whereIn('status', [
                        SubscriptionInvoiceStatus::Issued->value,
                        SubscriptionInvoiceStatus::PartiallyPaid->value,
                    ])
                    ->whereNotNull('due_date')
                    ->whereDate('due_date', '>=', $now->toDateString())
                    ->whereDate('due_date', '<=', $reminderUntil)
                    ->where('balance_due', '>', 0)
                    ->orderBy('id')
                    ->chunkById(100, function ($invoices) use ($now, $thresholds): void {
                        $notifier = app(SubscriptionNotificationService::class);
                        foreach ($invoices as $invoice) {
                            $daysUntilDue = $now->copy()->startOfDay()->diffInDays($invoice->due_date->copy()->startOfDay(), false);
                            if (! in_array((int) $daysUntilDue, $thresholds, true)) {
                                continue;
                            }

                            $tenant = $invoice->tenant ?? Tenant::withoutGlobalScope(TenantScope::class)->find($invoice->tenant_id);
                            if (! $tenant) {
                                continue;
                            }

                            $notifier->notifyOnce(
                                $tenant,
                                new SubscriptionInvoiceDueSoon($invoice),
                                "invoice:{$invoice->id}:due_soon:{$invoice->due_date?->toDateString()}:{$daysUntilDue}"
                            );
                        }
                    });
            }
        } else {
            $dueSoonDays = max(0, (int) $dueSoonConfig);
            if ($dueSoonDays > 0) {
                $reminderUntil = $now->copy()->addDays($dueSoonDays)->toDateString();
                SubscriptionInvoice::withoutGlobalScope(TenantScope::class)
                    ->with('tenant')
                    ->whereIn('status', [
                        SubscriptionInvoiceStatus::Issued->value,
                        SubscriptionInvoiceStatus::PartiallyPaid->value,
                    ])
                    ->whereNotNull('due_date')
                    ->whereDate('due_date', '>=', $now->toDateString())
                    ->whereDate('due_date', '<=', $reminderUntil)
                    ->where('balance_due', '>', 0)
                    ->orderBy('id')
                    ->chunkById(100, function ($invoices): void {
                        $notifier = app(SubscriptionNotificationService::class);
                        foreach ($invoices as $invoice) {
                            $tenant = $invoice->tenant ?? Tenant::withoutGlobalScope(TenantScope::class)->find($invoice->tenant_id);
                            if (! $tenant) {
                                continue;
                            }
                            $notifier->notifyOnce(
                                $tenant,
                                new SubscriptionInvoiceDueSoon($invoice),
                                "invoice:{$invoice->id}:due_soon:{$invoice->due_date?->toDateString()}"
                            );
                        }
                    });
            }
        }
    }

    /**
     * @param  array<string,mixed>  $attributes
     */
    protected function attributesAlreadyApplied(Subscription $subscription, array $attributes): bool
    {
        foreach ($attributes as $key => $value) {
            if ($key === 'reason') {
                continue;
            }
            $current = $subscription->getAttribute($key);
            if ($value instanceof Carbon && $current instanceof Carbon) {
                if (! $value->equalTo($current)) {
                    return false;
                }

                continue;
            }
            if ($current != $value) {
                return false;
            }
        }

        return true;
    }
}
