<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Concerns\AuthorizesWorkspacePermissions;
use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use App\Support\Subscriptions\SubscriptionPlanChangeService;
use App\Support\Subscriptions\SubscriptionService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlanChangeController extends Controller
{
    use AuthorizesWorkspacePermissions;

    public function __construct(
        protected SubscriptionService $subscriptions,
        protected SubscriptionPlanChangeService $planChanges,
    ) {}

    public function index(TenantContext $context): View
    {
        $this->authorizePermission('subscriptions.manage');

        $tenant = $context->tenant();
        $current = $this->subscriptions->currentForTenant($tenant);

        $plans = SubscriptionPlan::query()
            ->active()
            ->public()
            ->ordered()
            ->with('currentVersion')
            ->get();

        return view('restaurant.subscription.change-plan', [
            'tenant' => $tenant,
            'current' => $current,
            'plans' => $plans,
            'pendingChange' => $current ? $this->planChanges->pendingChangeFor($current) : null,
        ]);
    }

    public function upgrade(TenantContext $context, Request $request): RedirectResponse
    {
        $this->authorizePermission('subscriptions.manage');

        $data = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:subscription_plans,id'],
            'notes' => ['nullable', 'string'],
        ]);

        $result = $this->planChanges->upgrade($context->tenant(), $data, $request->user());

        return redirect()
            ->route('subscription.index', $context->tenant())
            ->with('status', $result['invoice']
                ? 'Plan upgraded. A proration invoice has been issued.'
                : 'Plan upgraded.');
    }

    public function scheduleDowngrade(TenantContext $context, Request $request): RedirectResponse
    {
        $this->authorizePermission('subscriptions.manage');

        $data = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:subscription_plans,id'],
            'notes' => ['nullable', 'string'],
        ]);

        $this->planChanges->scheduleDowngrade($context->tenant(), $data, $request->user());

        return redirect()
            ->route('subscription.index', $context->tenant())
            ->with('status', 'Downgrade scheduled for the end of the current billing period.');
    }

    public function cancelScheduledDowngrade(TenantContext $context, Request $request): RedirectResponse
    {
        $this->authorizePermission('subscriptions.manage');

        $change = $this->planChanges->cancelScheduledDowngrade($context->tenant(), $request->user());

        return redirect()
            ->route('subscription.index', $context->tenant())
            ->with('status', $change
                ? 'Scheduled downgrade cancelled.'
                : 'No scheduled downgrade to cancel.');
    }
}
