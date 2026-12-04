<?php

namespace Tests\Feature\Subscriptions;

use App\Models\SubscriptionFeature;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Subscriptions\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantSubscriptionViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_view_workspace_subscription_page(): void
    {
        $this->seed();

        $tenant = Tenant::query()->where('slug', 'saola-bistro')->firstOrFail();
        $owner = User::query()->where('email', 'owner@saolabistro.test')->firstOrFail();

        $response = $this->actingAs($owner)->get("/{$tenant->slug}/subscription");

        $response->assertOk()
            ->assertSee('Current Plan')
            ->assertSeeText('Usage & Limits')
            ->assertSee('Plan Entitlements');
    }

    public function test_reports_are_forbidden_when_plan_disables_reports_feature(): void
    {
        $this->seed();

        $tenant = Tenant::query()->where('slug', 'saola-bistro')->firstOrFail();
        $owner = User::query()->where('email', 'owner@saolabistro.test')->firstOrFail();

        $reports = SubscriptionFeature::query()->where('code', 'reports')->firstOrFail();
        $plan = SubscriptionPlan::query()->create([
            'code' => 'no-reports',
            'name' => 'No Reports',
            'monthly_price' => 0,
            'currency' => 'TZS',
            'is_active' => true,
            'sort_order' => 99,
        ]);
        $plan->planFeatures()->create([
            'subscription_feature_id' => $reports->id,
            'feature_value' => false,
        ]);

        app(SubscriptionService::class)->assign($tenant, [
            'plan_id' => $plan->id,
            'status' => 'active',
            'billing_cycle' => 'monthly',
        ]);

        $this->actingAs($owner)
            ->get("/{$tenant->slug}/reports")
            ->assertForbidden();
    }
}
