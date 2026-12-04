<?php

namespace App\Support\Subscriptions;

use App\Enums\BillingCycle;
use App\Enums\SubscriptionInvoiceStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\SubscriptionChange;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionPlanVersion;
use App\Models\Tenant;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\TenantScope;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubscriptionPlanChangeService
{
    public function __construct(
        protected SubscriptionService $subscriptions,
        protected SubscriptionPlanService $plans,
        protected SubscriptionInvoiceService $invoices,
    ) {}

    /**
     * @param  array{plan_id:int,effective_at?:string|null,notes?:string|null}  $data
     * @return array{subscription:Subscription,invoice:?SubscriptionInvoice,proration_amount:string}
     */
    public function upgrade(Tenant $tenant, array $data, mixed $actor = null): array
    {
        return DB::transaction(function () use ($tenant, $data, $actor): array {
            $current = $this->subscriptions->currentForTenant($tenant, true);

            if (! $current) {
                throw ValidationException::withMessages(['subscription' => 'No current subscription found for tenant.']);
            }

            if (! in_array($current->status, [SubscriptionStatus::Active, SubscriptionStatus::Trialing, SubscriptionStatus::PastDue, SubscriptionStatus::GracePeriod], true)) {
                throw ValidationException::withMessages(['subscription' => 'Only active or trialing subscriptions can be upgraded.']);
            }

            $plan = SubscriptionPlan::query()->findOrFail($data['plan_id']);
            $version = $this->plans->currentVersionFor($plan);

            if (! $version) {
                throw ValidationException::withMessages(['plan_id' => 'The selected plan has no active version.']);
            }

            if ($plan->id === $current->plan_id && $version->id === $current->plan_version_id) {
                throw ValidationException::withMessages(['plan_id' => 'The tenant is already on this plan version.']);
            }

            $cycle = $current->billing_cycle ?: BillingCycle::Monthly;
            $effectiveAt = ! empty($data['effective_at']) ? Carbon::parse($data['effective_at']) : now();
            $periodStart = $current->current_period_starts_at ?: $effectiveAt->copy();
            $periodEnd = $current->current_period_ends_at ?: $this->subscriptions->periodEndFor($effectiveAt, $cycle);

            $proration = $this->calculateProration(
                (float) $current->price_amount,
                $this->priceFor($version, $cycle),
                $effectiveAt,
                $periodStart,
                $periodEnd,
            );

            $before = $current->only(['plan_id', 'plan_version_id', 'price_amount', 'status']);

            $subscription = $this->subscriptions->assign($tenant, [
                'plan_id' => $plan->id,
                'plan_version_id' => $version->id,
                'change_type' => 'upgrade',
                'status' => $current->status->value,
                'billing_cycle' => $cycle->value,
                'current_period_starts_at' => $effectiveAt->toDateTimeString(),
                'current_period_ends_at' => $periodEnd->toDateTimeString(),
                'trial_ends_at' => $current->trial_ends_at?->toDateTimeString(),
            ], $actor);

            $invoice = null;
            $delta = (float) $proration['amount'];

            if ($delta > 0.00001) {
                $invoice = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)->create([
                    'tenant_id' => $tenant->id,
                    'subscription_id' => $subscription->id,
                    'invoice_number' => $this->invoices->nextInvoiceNumber(now()),
                    'status' => SubscriptionInvoiceStatus::Draft->value,
                    'currency' => $subscription->currency ?: ($plan->currency ?: $tenant->default_currency ?: 'TZS'),
                    'billing_period_start' => $effectiveAt->toDateString(),
                    'billing_period_end' => $periodEnd->toDateString(),
                    'subtotal' => number_format($delta, 2, '.', ''),
                    'discount_total' => '0.00',
                    'tax_total' => '0.00',
                    'total' => number_format($delta, 2, '.', ''),
                    'amount_paid' => '0.00',
                    'balance_due' => number_format($delta, 2, '.', ''),
                    'notes' => $data['notes'] ?? "Upgrade proration from {$current->plan->name} to {$plan->name}.",
                    'metadata' => [
                        'plan_id' => $plan->id,
                        'plan_name' => $plan->name,
                        'billing_cycle' => $cycle->value,
                        'generated_from' => 'plan_upgrade',
                        'change_type' => 'upgrade',
                        'proration_policy' => 'adjustment_only',
                        'proration' => $proration,
                    ],
                    'created_by_user_id' => is_object($actor) ? ($actor->id ?? null) : null,
                ]);

                $invoice->items()->create([
                    'description' => "Proration credit for unused old plan ({$proration['days']}/{$proration['total_days']} days)",
                    'item_type' => 'proration_credit',
                    'quantity' => '1.00',
                    'unit_price' => '-'.$proration['credit'],
                    'discount_amount' => '0.00',
                    'tax_amount' => '0.00',
                    'line_total' => '-'.$proration['credit'],
                    'metadata' => ['type' => 'proration_credit', 'from_subscription_id' => $current->id],
                ]);

                $invoice->items()->create([
                    'description' => "Proration charge for unused new plan ({$proration['days']}/{$proration['total_days']} days)",
                    'item_type' => 'proration_charge',
                    'quantity' => '1.00',
                    'unit_price' => $proration['charge'],
                    'discount_amount' => '0.00',
                    'tax_amount' => '0.00',
                    'line_total' => $proration['charge'],
                    'metadata' => ['type' => 'proration_charge', 'to_subscription_id' => $subscription->id],
                ]);

                $invoice = $this->invoices->issue($invoice, [], $actor);

                AuditLogger::log(
                    event: 'subscription.invoice.created',
                    entityType: SubscriptionInvoice::class,
                    entityId: (string) $invoice->id,
                    before: null,
                    after: $invoice->only(['invoice_number', 'status', 'total', 'currency', 'subscription_id']),
                    description: "Upgrade proration invoice created: {$invoice->invoice_number}",
                );
            }

            AuditLogger::log('subscription.plan_changed', Subscription::class, (string) $subscription->id, $before, [
                'plan_id' => $subscription->plan_id,
                'plan_version_id' => $subscription->plan_version_id,
                'price_amount' => $subscription->price_amount,
                'change_type' => 'upgrade',
                'proration_amount' => $proration['amount'],
            ], "Plan upgraded to {$plan->name} with proration.");

            return [
                'subscription' => $subscription,
                'invoice' => $invoice,
                'proration_amount' => $proration['amount'],
            ];
        });
    }

    public function pendingChangeFor(Subscription $subscription): ?SubscriptionChange
    {
        return SubscriptionChange::withoutGlobalScope(TenantScope::class)
            ->where('subscription_id', $subscription->id)
            ->scheduled()
            ->orderByDesc('id')
            ->first();
    }

    /**
     * @param  array{plan_id:int,notes?:string|null}  $data
     */
    public function scheduleDowngrade(Tenant $tenant, array $data, mixed $actor = null): Subscription
    {
        return DB::transaction(function () use ($tenant, $data): Subscription {
            $current = $this->subscriptions->currentForTenant($tenant, true);

            if (! $current) {
                throw ValidationException::withMessages(['subscription' => 'No current subscription found for tenant.']);
            }

            if (! in_array($current->status, [SubscriptionStatus::Active, SubscriptionStatus::Trialing], true)) {
                throw ValidationException::withMessages(['subscription' => 'Only active subscriptions can schedule a downgrade.']);
            }

            if (! $current->current_period_ends_at || $current->current_period_ends_at->lessThanOrEqualTo(now())) {
                throw ValidationException::withMessages(['subscription' => 'A future billing period is required to schedule a downgrade.']);
            }

            $plan = SubscriptionPlan::query()->findOrFail($data['plan_id']);

            if (! $plan->is_active || ! $plan->is_public) {
                throw ValidationException::withMessages(['plan_id' => 'The selected plan is not available for public signup.']);
            }

            if ($plan->id === $current->plan_id) {
                throw ValidationException::withMessages(['plan_id' => 'Choose a different plan to downgrade to.']);
            }

            $version = $this->plans->currentVersionFor($plan);

            if (! $version) {
                throw ValidationException::withMessages(['plan_id' => 'The selected plan has no active version.']);
            }

            $cycle = $current->billing_cycle ?: BillingCycle::Monthly;
            $currentPrice = (float) $current->price_amount;
            $newPrice = $this->priceFor($version, $cycle);

            if ($newPrice >= $currentPrice) {
                throw ValidationException::withMessages(['plan_id' => 'The selected plan does not cost less than the current plan.']);
            }

            $duplicateExists = SubscriptionChange::withoutGlobalScope(TenantScope::class)
                ->where('subscription_id', $current->id)
                ->scheduled()
                ->lockForUpdate()
                ->exists();

            if ($duplicateExists) {
                throw ValidationException::withMessages(['subscription' => 'A downgrade is already scheduled for this subscription.']);
            }

            $change = SubscriptionChange::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $tenant->id,
                'subscription_id' => $current->id,
                'type' => SubscriptionChange::TYPE_DOWNGRADE,
                'status' => SubscriptionChange::STATUS_SCHEDULED,
                'from_plan_id' => $current->plan_id,
                'to_plan_id' => $plan->id,
                'from_plan_version_id' => $current->plan_version_id,
                'to_plan_version_id' => $version->id,
                'billing_cycle' => $cycle->value,
                'effective_at' => $current->current_period_ends_at->copy(),
                'metadata' => [
                    'notes' => $data['notes'] ?? null,
                    'from_price' => number_format($currentPrice, 2, '.', ''),
                    'to_price' => number_format($newPrice, 2, '.', ''),
                ],
            ]);

            AuditLogger::log('subscription.downgrade_scheduled', SubscriptionChange::class, (string) $change->id, null, [
                'subscription_id' => $current->id,
                'from_plan_id' => $current->plan_id,
                'to_plan_id' => $plan->id,
                'to_plan_version_id' => $version->id,
                'effective_at' => $change->effective_at->toDateTimeString(),
                'notes' => $data['notes'] ?? null,
            ], "Downgrade to {$plan->name} scheduled for {$change->effective_at->toDateTimeString()}.");

            return $current->fresh(['plan']);
        });
    }

    public function cancelScheduledDowngrade(Tenant $tenant, mixed $actor = null): ?SubscriptionChange
    {
        return DB::transaction(function () use ($tenant): ?SubscriptionChange {
            $current = $this->subscriptions->currentForTenant($tenant, true);

            if (! $current) {
                return null;
            }

            $change = SubscriptionChange::withoutGlobalScope(TenantScope::class)
                ->where('subscription_id', $current->id)
                ->scheduled()
                ->lockForUpdate()
                ->first();

            if (! $change) {
                return null;
            }

            $before = $change->only(['status', 'cancelled_at']);
            $change->forceFill([
                'status' => SubscriptionChange::STATUS_CANCELLED,
                'cancelled_at' => now(),
            ])->save();

            AuditLogger::log('subscription.downgrade_cancelled', SubscriptionChange::class, (string) $change->id, $before, [
                'status' => $change->status,
                'cancelled_at' => $change->cancelled_at?->toDateTimeString(),
            ], 'Scheduled downgrade cancelled.');

            return $change;
        });
    }

    /**
     * @return array{applied:int,failed:int}
     */
    public function applyDueChanges(?Carbon $now = null): array
    {
        $now = $now?->copy() ?? now();
        $summary = ['applied' => 0, 'failed' => 0];

        $dueChangeIds = SubscriptionChange::withoutGlobalScope(TenantScope::class)
            ->scheduled()
            ->where('effective_at', '<=', $now)
            ->orderBy('effective_at')
            ->orderBy('id')
            ->pluck('id');

        foreach ($dueChangeIds as $changeId) {
            $result = $this->applyDueChange((int) $changeId, $now);

            if (isset($summary[$result])) {
                $summary[$result]++;
            }
        }

        return $summary;
    }

    protected function applyDueChange(int $changeId, Carbon $now): string
    {
        return DB::transaction(function () use ($changeId, $now): string {
            $change = SubscriptionChange::withoutGlobalScope(TenantScope::class)
                ->whereKey($changeId)
                ->lockForUpdate()
                ->first();

            if (! $change || $change->status !== SubscriptionChange::STATUS_SCHEDULED || $change->effective_at->gt($now)) {
                return 'skipped';
            }

            $subscription = Subscription::withoutGlobalScope(TenantScope::class)
                ->whereKey($change->subscription_id)
                ->lockForUpdate()
                ->first();

            if (! $subscription || ! $subscription->is_current) {
                return $this->finishChange($change, SubscriptionChange::STATUS_CANCELLED, $now);
            }

            $status = $subscription->status instanceof SubscriptionStatus
                ? $subscription->status
                : SubscriptionStatus::from((string) $subscription->status);

            $allowedStatuses = [
                SubscriptionStatus::Active,
                SubscriptionStatus::Trialing,
                SubscriptionStatus::PastDue,
                SubscriptionStatus::GracePeriod,
                SubscriptionStatus::PendingPayment,
                SubscriptionStatus::Suspended,
            ];

            if (! in_array($status, $allowedStatuses, true)) {
                return $this->finishChange($change, SubscriptionChange::STATUS_CANCELLED, $now);
            }

            $plan = SubscriptionPlan::query()->find($change->to_plan_id);
            $version = $change->to_plan_version_id
                ? SubscriptionPlanVersion::query()->find($change->to_plan_version_id)
                : null;

            if (! $plan || ! $version || $version->subscription_plan_id !== $plan->id) {
                return $this->finishChange($change, SubscriptionChange::STATUS_FAILED, $now);
            }

            $tenant = Tenant::withoutGlobalScope(TenantScope::class)->find($subscription->tenant_id);
            if (! $tenant) {
                return $this->finishChange($change, SubscriptionChange::STATUS_FAILED, $now);
            }

            $cycle = $change->billing_cycle
                ? BillingCycle::from($change->billing_cycle)
                : ($subscription->billing_cycle ?: BillingCycle::Monthly);

            $effectiveAt = $change->effective_at->copy();
            $periodEnd = $this->subscriptions->periodEndFor($effectiveAt, $cycle);
            $newStatus = in_array($status, [SubscriptionStatus::Active, SubscriptionStatus::Trialing], true)
                ? SubscriptionStatus::Active
                : $status;

            $before = $subscription->only(['plan_id', 'plan_version_id', 'status', 'price_amount', 'current_period_starts_at', 'current_period_ends_at']);

            $this->subscriptions->assign($tenant, [
                'plan_id' => $plan->id,
                'plan_version_id' => $version->id,
                'change_type' => 'downgrade_applied',
                'status' => $newStatus->value,
                'billing_cycle' => $cycle->value,
                'current_period_starts_at' => $effectiveAt->toDateTimeString(),
                'current_period_ends_at' => $periodEnd->toDateTimeString(),
                'trial_ends_at' => $subscription->trial_ends_at?->toDateTimeString(),
                'grace_ends_at' => $subscription->grace_ends_at?->toDateTimeString(),
                'cancel_at_period_end' => (bool) $subscription->cancel_at_period_end,
            ]);

            $change->forceFill([
                'status' => SubscriptionChange::STATUS_APPLIED,
                'applied_at' => $now,
                'failed_at' => null,
                'cancelled_at' => null,
            ])->save();

            AuditLogger::log('subscription.downgrade_applied', Subscription::class, (string) $subscription->id, $before, [
                'subscription_change_id' => $change->id,
                'plan_id' => $plan->id,
                'plan_version_id' => $version->id,
                'status' => $newStatus->value,
                'current_period_starts_at' => $effectiveAt->toDateTimeString(),
                'current_period_ends_at' => $periodEnd->toDateTimeString(),
            ], "Scheduled downgrade applied to {$plan->name}.");

            return 'applied';
        });
    }

    /**
     * @return array{amount:string,charge:string,credit:string,days:int,total_days:int,ratio:string}
     */
    public function calculateProration(float $currentPrice, float $newPrice, Carbon $effectiveAt, Carbon $periodStart, Carbon $periodEnd): array
    {
        $totalDays = max(1, (int) $periodStart->copy()->startOfDay()->diffInDays($periodEnd->copy()->startOfDay()));
        $remainingDays = max(0, (int) $effectiveAt->copy()->startOfDay()->diffInDays($periodEnd->copy()->startOfDay(), false));
        $remainingDays = min($totalDays, $remainingDays);

        $ratio = $totalDays > 0 ? $remainingDays / $totalDays : 0.0;
        $ratio = max(0.0, min(1.0, $ratio));

        $credit = round($currentPrice * $ratio, 2);
        $charge = round($newPrice * $ratio, 2);
        $amount = round($charge - $credit, 2);

        return [
            'amount' => number_format($amount, 2, '.', ''),
            'charge' => number_format($charge, 2, '.', ''),
            'credit' => number_format($credit, 2, '.', ''),
            'days' => $remainingDays,
            'total_days' => $totalDays,
            'ratio' => number_format($ratio, 6, '.', ''),
        ];
    }

    protected function finishChange(SubscriptionChange $change, string $status, Carbon $now): string
    {
        $before = $change->only(['status', 'applied_at', 'cancelled_at', 'failed_at']);
        $payload = ['status' => $status];

        if ($status === SubscriptionChange::STATUS_FAILED) {
            $payload['failed_at'] = $now;
        } else {
            $payload['cancelled_at'] = $now;
        }

        $change->forceFill($payload)->save();

        AuditLogger::log('subscription.downgrade_apply_failed', SubscriptionChange::class, (string) $change->id, $before, $change->only(['status', 'failed_at', 'cancelled_at']), 'Scheduled downgrade could not be applied.');

        return $status === SubscriptionChange::STATUS_FAILED ? 'failed' : 'cancelled';
    }

    protected function priceFor(SubscriptionPlanVersion $version, BillingCycle $cycle): float
    {
        return (float) ($cycle === BillingCycle::Annually && $version->annual_price !== null
            ? $version->annual_price
            : $version->monthly_price);
    }
}
