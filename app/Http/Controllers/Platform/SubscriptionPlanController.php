<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionFeature;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Support\Audit\AuditLogger;
use App\Support\Subscriptions\SubscriptionPlanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class SubscriptionPlanController extends Controller
{
    public function __construct(protected SubscriptionPlanService $plans) {}

    protected function authorizePlatformAdmin(): void
    {
        if (Gate::denies('viewAny', Tenant::class)) {
            abort(Response::HTTP_FORBIDDEN);
        }
    }

    public function index(): View
    {
        $this->authorizePlatformAdmin();

        $plans = SubscriptionPlan::with(['currentVersion', 'planFeatures.feature'])
            ->ordered()
            ->paginate(15);

        return view('platform.subscription-plans.index', ['plans' => $plans]);
    }

    public function create(): View
    {
        $this->authorizePlatformAdmin();

        return view('platform.subscription-plans.create', [
            'plan' => new SubscriptionPlan,
            'features' => SubscriptionFeature::orderBy('code')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizePlatformAdmin();

        $data = $this->validatePlan($request);
        $features = $this->validateFeatures($request);

        $plan = $this->plans->createPlan($data, $features, $request->user());

        return redirect()
            ->route('platform.subscription-plans.edit', $plan)
            ->with('status', "Plan {$plan->name} created with version 1.");
    }

    public function edit(SubscriptionPlan $plan): View
    {
        $this->authorizePlatformAdmin();

        $plan->load(['versions' => fn ($q) => $q->orderByDesc('version_number'), 'planFeatures.feature', 'currentVersion']);

        return view('platform.subscription-plans.edit', [
            'plan' => $plan,
            'features' => SubscriptionFeature::orderBy('code')->get(),
        ]);
    }

    public function update(Request $request, SubscriptionPlan $plan): RedirectResponse
    {
        $this->authorizePlatformAdmin();

        $data = $this->validatePlan($request, $plan);
        $features = $this->validateFeatures($request);

        $this->plans->updatePlan($plan, $data, $features, $request->user());

        return back()->with('status', 'Plan updated and a new version was recorded.');
    }

    public function toggleActive(SubscriptionPlan $plan): RedirectResponse
    {
        $this->authorizePlatformAdmin();

        $before = ['is_active' => $plan->is_active];
        $plan->update(['is_active' => ! $plan->is_active]);

        AuditLogger::log('subscription.plan.availability_changed', 'subscription_plan', (string) $plan->id, $before, ['is_active' => $plan->is_active]);

        return back()->with('status', $plan->is_active ? 'Plan activated.' : 'Plan deactivated.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validatePlan(Request $request, ?SubscriptionPlan $plan = null): array
    {
        return $request->validate([
            'code' => array_filter([
                'required', 'string', 'max:50', 'alpha_dash',
                $plan ? Rule::unique('subscription_plans', 'code')->ignore($plan->id) : Rule::unique('subscription_plans', 'code'),
            ]),
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'monthly_price' => ['required', 'numeric', 'min:0'],
            'annual_price' => ['nullable', 'numeric', 'min:0', 'gte:monthly_price'],
            'currency' => ['required', 'string', 'size:3'],
            'trial_days' => ['required', 'integer', 'min:0', 'max:365'],
            'is_active' => ['sometimes', 'boolean'],
            'is_public' => ['sometimes', 'boolean'],
            'sort_order' => ['required', 'integer'],
            'effective_from' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);
    }

    /**
     * @return array<int, array{code:string,value:mixed}>
     */
    protected function validateFeatures(Request $request): array
    {
        $data = $request->validate([
            'features' => ['nullable', 'array'],
            'features.*.code' => ['required_with:features', 'string', Rule::exists('subscription_features', 'code')],
            'features.*.value' => ['nullable'],
        ]);

        return collect($data['features'] ?? [])
            ->filter(fn ($feature) => filled($feature['code'] ?? null))
            ->values()
            ->map(fn ($feature) => [
                'code' => $feature['code'],
                'value' => $feature['value'] ?? null,
            ])
            ->all();
    }
}
