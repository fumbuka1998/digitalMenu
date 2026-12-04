<?php

namespace Tests\Feature\Subscriptions;

use App\Enums\BillingCycle;
use App\Enums\SubscriptionStatus;
use App\Enums\TenantStatus;
use App\Models\Restaurant;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\SubscriptionChange;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\Subscriptions\SubscriptionPlanChangeService;
use App\Support\Subscriptions\SubscriptionService;
use App\Support\Tenancy\TenantScope;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SubscriptionFeatureSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Database\Seeders\SystemRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PlanChangeTest extends TestCase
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

    /**
     * @return array{0:Tenant,1:User,2:Subscription}
     */
    private function workspaceWithPlan(string $planCode): array
    {
        $tenant = Tenant::factory()->create(['status' => TenantStatus::Active]);
        Restaurant::factory()->create(['tenant_id' => $tenant->id]);

        $user = User::factory()->create();
        $membership = TenantMembership::factory()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
        ]);
        $membership->roles()->attach(Role::where('slug', 'owner')->firstOrFail(), ['tenant_id' => $tenant->id]);

        $plan = SubscriptionPlan::where('code', $planCode)->firstOrFail();
        $subscription = app(SubscriptionService::class)->assign($tenant, [
            'plan_id' => $plan->id,
            'status' => SubscriptionStatus::Active->value,
            'billing_cycle' => BillingCycle::Monthly->value,
            'current_period_starts_at' => now()->subDays(10)->toDateTimeString(),
            'current_period_ends_at' => now()->addDays(20)->toDateTimeString(),
        ], $user);

        return [$tenant, $user, $subscription];
    }

    public function test_upgrade_creates_prorated_invoice_and_pins_new_plan_version(): void
    {
        [$tenant, $user, $old] = $this->workspaceWithPlan('starter');
        $growth = SubscriptionPlan::where('code', 'growth')->firstOrFail();

        $this->actingAs($user)
            ->post("/{$tenant->slug}/subscription/change-plan/upgrade", [
                'plan_id' => $growth->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $new = Subscription::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame($growth->id, $new->plan_id);
        $this->assertNotNull($new->plan_version_id);
        $this->assertSame('upgrade', $new->change_type);
        $this->assertTrue($new->is_current);
        $old->refresh();
        $this->assertSame(SubscriptionStatus::Expired->value, $old->status->value);
        $this->assertFalse($old->is_current);
        $this->assertNotNull($old->current_period_ends_at);

        $invoice = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame('issued', $invoice->status->value);
        $this->assertTrue($invoice->items()->where('item_type', 'proration_charge')->exists());
        $this->assertTrue($invoice->items()->where('item_type', 'proration_credit')->exists());
        $this->assertFalse($invoice->items()->where('item_type', 'subscription')->exists());
        $this->assertGreaterThan(0, (float) $invoice->total);
        $this->assertLessThan((float) $growth->monthly_price, (float) $invoice->total);
        $this->assertSame($invoice->metadata['proration']['amount'], (string) $invoice->total);
    }

    public function test_downgrade_is_scheduled_without_changing_current_plan(): void
    {
        [$tenant, $user, $current] = $this->workspaceWithPlan('growth');
        $starter = SubscriptionPlan::where('code', 'starter')->firstOrFail();
        $periodEnd = $current->current_period_ends_at?->copy();

        $this->actingAs($user)
            ->post("/{$tenant->slug}/subscription/change-plan/downgrade", [
                'plan_id' => $starter->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $change = SubscriptionChange::withoutGlobalScope(TenantScope::class)
            ->where('subscription_id', $current->id)
            ->scheduled()
            ->firstOrFail();

        $this->assertSame(SubscriptionChange::TYPE_DOWNGRADE, $change->type);
        $this->assertSame($starter->id, $change->to_plan_id);
        $this->assertNotNull($change->to_plan_version_id);
        $this->assertSame($periodEnd?->toDateTimeString(), $change->effective_at?->toDateTimeString());

        $current->refresh();
        $this->assertSame($starter->id, $change->to_plan_id);
        $this->assertSame($current->plan_id, Subscription::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->value('plan_id'));
        $this->assertSame(1, Subscription::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->count());
        $this->assertTrue($current->is_current);
        $this->assertFalse($current->cancel_at_period_end);
        $this->assertNull($current->cancellation_effective_at);
    }

    public function test_duplicate_scheduled_downgrade_is_rejected(): void
    {
        [$tenant, $user, $current] = $this->workspaceWithPlan('growth');
        $starter = SubscriptionPlan::where('code', 'starter')->firstOrFail();
        $service = app(SubscriptionPlanChangeService::class);

        $service->scheduleDowngrade($tenant, ['plan_id' => $starter->id], $user);

        $this->expectException(ValidationException::class);
        $service->scheduleDowngrade($tenant, ['plan_id' => $starter->id], $user);
    }
}
