<?php

namespace App\Http\Middleware;

use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards the SaaS platform administration area (/platform).
 * Requires an authenticated user holding a platform-scoped role
 * (roles.tenant_id IS NULL, e.g. Platform Super Admin) — SS-SRS §5.2.
 *
 * Puts the TenantContext into platform scope so tenant-owned model queries
 * fail closed instead of leaking across tenants.
 */
class EnsurePlatformAdmin
{
    public function __construct(protected TenantContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->guest(route('login'));
        }

        if (! $user->isPlatformAdmin()) {
            abort(403, 'Platform administration access is required.');
        }

        $this->context->enterPlatformScope();

        return $next($request);
    }
}
