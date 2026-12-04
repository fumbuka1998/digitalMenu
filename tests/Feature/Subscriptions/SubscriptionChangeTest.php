<?php

namespace Tests\Feature\Subscriptions;

use App\Enums\BillingCycle;
use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\SubscriptionChange;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Support\Subscriptions\SubscriptionPlanChangeService;
use App\Support\Subscriptions\SubscriptionService;
use App\Support\Tenancy\TenantScope;
use Database\Seeders\SubscriptionFeatureSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SubscriptionChangeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SubscriptionFeatureSeeder::class);
        $this->seed(SubscriptionPlanSeeder::class);
    }

    private function tenant(): Tenant
    {
        return Tenant::factory()->create();
    }

    /**
     * @return array{0:Tenant,1:Subscription}
     */
    private function activeSubscription(string $planCode = 'growth'): array
    {
        $tenant = $this->tenant();
        $plan = SubscriptionPlan::where('code', $planCode)->firstOrFail();

        $subscription = app(SubscriptionService::class)->assign($tenant, [
            'plan_id' => $plan->id,
            'status' => SubscriptionStatus::Active->value,
            'billing_cycle' => BillingCycle::Monthly->value,
            'current_period_starts_at' => now()->subDays(10)->toDateTimeString(),
            'current_period_ends_at' => now()->addDays(20)->toDateTimeString(),
        ]);

        return [$tenant, $subscription];
    }

    public function test_current_resolution_ignores_legacy_scheduled_downgrade_clones(): void
    {
        [$tenant, $canonical] = $this->activeSubscription();

        $clone = Subscription::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'plan_id' => $canonical->plan_id,
            'status' => SubscriptionStatus::Active->value,
            'billing_cycle' => BillingCycle::Monthly->value,
            'currency' => 'TZS',
            'price_amount' => $canonical->price_amount,
            'current_period_starts_at' => $canonical->current_period_starts_at,
            'current_period_ends_at' => $canonical->current_period_ends_at,
            'change_type' => 'downgrade_scheduled',
            'is_current' => false,
            'cancel_at_period_end' => true,
        ]);

        $resolved = app(SubscriptionService::class)->currentForTenant($tenant);
        $scoped = Subscription::currentForTenant($tenant->id)->firstOrFail();

        $this->assertNotNull($resolved);
        $this->assertSame($canonical->id, $resolved->id);
        $this->assertSame($canonical->id, $scoped->id);
        $this->assertNotSame($clone->id, $resolved->id);
    }

    public function test_schedule_downgrade_rejects_invalid_plans_and_duplicates(): void
    {
        [$tenant, $subscription] = $this->activeSubscription();
        $service = app(SubscriptionPlanChangeService::class);
        $starter = SubscriptionPlan::where('code', 'starter')->firstOrFail();
        $growth = SubscriptionPlan::where('code', 'growth')->firstOrFail();
        $business = SubscriptionPlan::where('code', 'business')->firstOrFail();

        try {
            $service->scheduleDowngrade($tenant, ['plan_id' => $business->id]);
            $this->fail('A higher priced plan must not be accepted as a downgrade.');
        } catch (ValidationException) {
        }

        $starter->update(['is_public' => false]);

        try {
            $service->scheduleDowngrade($tenant, ['plan_id' => $starter->id]);
            $this->fail('A private plan must not be accepted as a downgrade.');
        } catch (ValidationException) {
        }

        $starter->update(['is_public' => true]);
        $service->scheduleDowngrade($tenant, ['plan_id' => $starter->id]);

        $this->assertSame(1, SubscriptionChange::withoutGlobalScope(TenantScope::class)
            ->where('subscription_id', $subscription->id)
            ->scheduled()
            ->count());
        $this->assertSame(1, Subscription::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->count());
        $subscription->refresh();
        $this->assertFalse($subscription->cancel_at_period_end);
        $this->assertNull($subscription->cancellation_effective_at);
        $this->assertSame($growth->id, $subscription->plan_id);

        $this->expectException(ValidationException::class);
        $service->scheduleDowngrade($tenant, ['plan_id' => $starter->id]);
    }

    public function test_due_downgrade_applies_once_with_pinned_version_and_new_period(): void
    {
        [$tenant, $subscription] = $this->activeSubscription();
        $service = app(SubscriptionPlanChangeService::class);
        $starter = SubscriptionPlan::where('code', 'starter')->firstOrFail();

        $service->scheduleDowngrade($tenant, ['plan_id' => $starter->id], null);
        $change = SubscriptionChange::withoutGlobalScope(TenantScope::class)->firstOrFail();
        $effectiveAt = $change->effective_at->copy();
        $pinnedVersionId = $change->to_plan_version_id;

        $first = $service->applyDueChanges($effectiveAt);
        $second = $service->applyDueChanges($effectiveAt);

        $this->assertSame(1, $first['applied']);
        $this->assertSame(0, $second['applied']);

        $change->refresh();
        $this->assertSame(SubscriptionChange::STATUS_APPLIED, $change->status);
        $this->assertNotNull($change->applied_at);

        $canonical = app(SubscriptionService::class)->currentForTenant($tenant);
        $this->assertNotNull($canonical);
        $this->assertNotSame($subscription->id, $canonical->id);
        $this->assertSame($starter->id, $canonical->plan_id);
        $this->assertSame($pinnedVersionId, $canonical->plan_version_id);
        $this->assertSame($effectiveAt->toDateString(), $canonical->current_period_starts_at?->toDateString());
        $this->assertTrue($canonical->current_period_ends_at->gt($effectiveAt));
        $this->assertSame(SubscriptionStatus::Active->value, $canonical->status->value);

        $subscription->refresh();
        $this->assertFalse($subscription->is_current);
        $this->assertSame(SubscriptionStatus::Expired->value, $subscription->status->value);
        $this->assertSame(1, SubscriptionChange::withoutGlobalScope(TenantScope::class)
            ->where('status', SubscriptionChange::STATUS_APPLIED)
            ->count());
    }

    public function test_due_downgrade_preserves_unpaid_status(): void
    {
        [$tenant, $subscription] = $this->activeSubscription();
        $service = app(SubscriptionPlanChangeService::class);
        $starter = SubscriptionPlan::where('code', 'starter')->firstOrFail();

        $service->scheduleDowngrade($tenant, ['plan_id' => $starter->id]);
        $graceEndsAt = now()->addDays(4);
        $subscription->forceFill([
            'status' => SubscriptionStatus::PastDue->value,
            'grace_ends_at' => $graceEndsAt,
        ])->save();

        $change = SubscriptionChange::withoutGlobalScope(TenantScope::class)->firstOrFail();
        $service->applyDueChanges($change->effective_at->copy());

        $canonical = app(SubscriptionService::class)->currentForTenant($tenant);
        $this->assertNotNull($canonical);
        $this->assertSame(SubscriptionStatus::PastDue->value, $canonical->status->value);
        $this->assertSame($graceEndsAt->toDateString(), $canonical->grace_ends_at?->toDateString());
    }

    public function test_missing_pinned_version_marks_change_failed_without_mutating_subscription(): void
    {
        [$tenant, $subscription] = $this->activeSubscription();
        $originalPlanId = $subscription->plan_id;
        $service = app(SubscriptionPlanChangeService::class);
        $starter = SubscriptionPlan::where('code', 'starter')->firstOrFail();

        $service->scheduleDowngrade($tenant, ['plan_id' => $starter->id]);
        $change = SubscriptionChange::withoutGlobalScope(TenantScope::class)->firstOrFail();
        $change->forceFill(['to_plan_version_id' => null])->save();

        $result = $service->applyDueChanges($change->effective_at->copy());

        $this->assertSame(1, $result['failed']);
        $change->refresh();
        $this->assertSame(SubscriptionChange::STATUS_FAILED, $change->status);
        $this->assertNotNull($change->failed_at);

        $subscription->refresh();
        $this->assertTrue($subscription->is_current);
        $this->assertSame($originalPlanId, $subscription->plan_id);
        $this->assertSame(1, Subscription::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->count());
    }

    public function test_renewal_refuses_to_advance_while_a_change_is_pending(): void
    {
        [$tenant, $subscription] = $this->activeSubscription();
        $service = app(SubscriptionPlanChangeService::class);
        $subscriptions = app(SubscriptionService::class);
        $starter = SubscriptionPlan::where('code', 'starter')->firstOrFail();

        $service->scheduleDowngrade($tenant, ['plan_id' => $starter->id]);
        $periodEnd = now()->subDay();
        $subscription->forceFill([
            'status' => SubscriptionStatus::PastDue->value,
            'current_period_starts_at' => now()->subMonth(),
            'current_period_ends_at' => $periodEnd,
        ])->save();

        $result = $subscriptions->renewAfterPeriodSettlement($subscription, $periodEnd->copy());

        $this->assertNotNull($result);
        $this->assertSame($periodEnd->toDateString(), $result->current_period_ends_at?->toDateString());
        $this->assertSame(SubscriptionStatus::PastDue->value, $result->status->value);
        $this->assertSame(1, SubscriptionChange::withoutGlobalScope(TenantScope::class)->scheduled()->count());
    }

    public function test_renewal_requires_matching_settled_period_end(): void
    {
        [$tenant, $subscription] = $this->activeSubscription();
        $service = app(SubscriptionService::class);
        $periodEnd = now()->subDay();
        $subscription->forceFill([
            'status' => SubscriptionStatus::PastDue->value,
            'current_period_starts_at' => now()->subMonth(),
            'current_period_ends_at' => $periodEnd,
            'grace_ends_at' => now()->addDays(5),
        ])->save();

        $stale = $service->renewAfterPeriodSettlement($subscription, now()->subDays(3));
        $this->assertNotNull($stale);
        $this->assertSame($periodEnd->toDateString(), $stale->current_period_ends_at?->toDateString());

        $renewed = $service->renewAfterPeriodSettlement($subscription, $periodEnd->copy());
        $this->assertNotNull($renewed);
        $this->assertSame(SubscriptionStatus::Active->value, $renewed->status->value);
        $this->assertTrue($renewed->current_period_ends_at->gt($periodEnd));
    }

    public function test_scheduled_downgrade_can_be_cancelled(): void
    {
        [$tenant, $subscription] = $this->activeSubscription();
        $service = app(SubscriptionPlanChangeService::class);
        $starter = SubscriptionPlan::where('code', 'starter')->firstOrFail();

        $service->scheduleDowngrade($tenant, ['plan_id' => $starter->id]);
        $change = $service->cancelScheduledDowngrade($tenant);

        $this->assertNotNull($change);
        $this->assertSame(SubscriptionChange::STATUS_CANCELLED, $change->status);
        $this->assertNotNull($change->cancelled_at);
        $this->assertNull($service->pendingChangeFor($subscription->fresh()));
        $this->assertSame(0, $service->applyDueChanges(now()->addYear())['applied']);
    }

    public function test_proration_uses_full_period_and_adjustment_amounts(): void
    {
        $service = app(SubscriptionPlanChangeService::class);
        $effectiveAt = Carbon::parse('2026-11-23 12:00:00');
        $result = $service->calculateProration(
            15000,
            35000,
            $effectiveAt,
            Carbon::parse('2026-11-13 12:00:00'),
            Carbon::parse('2026-12-23 12:00:00'),
        );

        $this->assertSame(40, $result['total_days']);
        $this->assertSame(30, $result['days']);
        $this->assertSame('0.750000', $result['ratio']);
        $this->assertSame('11250.00', $result['credit']);
        $this->assertSame('26250.00', $result['charge']);
        $this->assertSame('15000.00', $result['amount']);

        $expired = $service->calculateProration(
            15000,
            35000,
            Carbon::parse('2027-01-23 12:00:00'),
            Carbon::parse('2026-11-13 12:00:00'),
            Carbon::parse('2026-12-23 12:00:00'),
        );

        $this->assertSame('0.00', $expired['amount']);
        $this->assertSame('0.00', $expired['credit']);
        $this->assertSame('0.00', $expired['charge']);
    }
}
