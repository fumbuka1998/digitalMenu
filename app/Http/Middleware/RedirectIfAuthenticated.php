<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Redirects already-authenticated users away from guest-only routes
 * (login, register, password reset).
 */
class RedirectIfAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() !== null) {
            $defaultPath = $this->defaultPath($request);
            $intended = $request->session()->pull('url.intended', $defaultPath);
            if ($this->isUnsafeIntendedUrl($intended)) {
                $intended = $defaultPath;
            }

            return redirect()->to($intended);
        }

        return $next($request);
    }

    protected function defaultPath(Request $request): string
    {
        $user = $request->user();

        if ($user !== null && $user->isPlatformAdmin()) {
            return '/platform';
        }

        $membership = $user?->activeMemberships()->with('tenant')->first();

        if ($membership !== null) {
            return '/'.$membership->tenant->slug;
        }

        return '/platform';
    }

    protected function isUnsafeIntendedUrl(string $url): bool
    {
        $path = parse_url($url, PHP_URL_PATH) ?? $url;

        return (bool) preg_match('#/(?:sw\.js|[^/]*\.(?:js|mjs|css|map|json|png|jpe?g|gif|svg|ico|webp|avif|woff2?|ttf|eot))$#i', $path);
    }
}
