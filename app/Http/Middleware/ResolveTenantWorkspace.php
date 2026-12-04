<?php

namespace App\Http\Middleware;

use App\Enums\TenantStatus;
use App\Models\Branch;
use App\Models\Tenant;
use App\Support\Subscriptions\SubscriptionService;
use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the restaurant workspace tenant from the `{tenant}` route slug and
 * binds it ONLY after verifying the authenticated user holds an active
 * membership for that exact tenant (SS-SATD-002 §6.3, SS-SEC-006).
 *
 * A tenant slug in the URL is never sufficient by itself: membership is the
 * authority. Tenant operational status and subscription service access are
 * enforced here (SS-BR-018 suspension and billing restrictions must not destroy
 * data).
 */
class ResolveTenantWorkspace
{
    public function __construct(
        protected TenantContext $context,
        protected SubscriptionService $subscriptions,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->guest(route('login'));
        }

        // The {tenant} binder (routes/web.php) already resolved the slug to
        // a Tenant instance before this middleware runs.
        $tenant = $request->route('tenant');

        if (! $tenant instanceof Tenant) {
            abort(404, 'Workspace not found.');
        }

        $membership = $user->membershipFor($tenant->id);

        if ($membership === null) {
            // Membership is the only source of tenant access — never the URL.
            abort(403, 'You do not have access to this workspace.');
        }

        if ($tenant->status === TenantStatus::Suspended) {
            return response()->view('workspace.suspended', [
                'tenant' => $tenant,
            ], 403);
        }

        if (! $tenant->isOperational()) {
            return response()->view('workspace.pending', [
                'tenant' => $tenant,
            ], 403);
        }

        $this->context->set($tenant, $membership);

        $subscriptionAccess = $this->subscriptions->accessState($tenant);
        if (! $subscriptionAccess['allowed'] && ! $this->routeAllowedDuringSubscriptionBlock($request)) {
            $subscription = $subscriptionAccess['subscription'];
            $status = $subscription?->status;
            $statusLabel = $status?->label() ?? ($status?->value ?? 'inactive');

            return response()->view('workspace.subscription-blocked', [
                'tenant' => $tenant,
                'subscription' => $subscription,
                'statusLabel' => $statusLabel,
            ], 403);
        }

        $this->resolveBranch($request);

        return $next($request);
    }

    /**
     * Keep billing/subscription management and sign-out reachable when
     * subscription service is blocked (data retained; recovery allowed).
     */
    protected function routeAllowedDuringSubscriptionBlock(Request $request): bool
    {
        $routeName = (string) ($request->route()?->getName() ?? '');

        if ($routeName === '') {
            return false;
        }

        if (str_starts_with($routeName, 'subscription.')) {
            return true;
        }

        return in_array($routeName, ['profile.edit', 'profile.update', 'logout'], true);
    }

    /**
     * Restore the previously selected branch from the session and re-validate
     * it against the membership on every request (SS-DDD-003 §6.2).
     */
    protected function resolveBranch(Request $request): void
    {
        $branchId = $request->session()->get('branch_id');

        if ($branchId === null) {
            return;
        }

        $branch = Branch::query()
            ->whereKey($branchId)
            ->active()
            ->first();

        if ($branch === null) {
            $request->session()->forget('branch_id');

            return;
        }

        try {
            $this->context->setBranch($branch);
        } catch (\RuntimeException) {
            // Branch no longer assigned to this membership.
            $request->session()->forget('branch_id');
        }
    }
}
