<?php

namespace App\Providers;

use App\Models\Permission;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /** @var array<string, bool>|null */
    protected static ?array $permissionSlugs = null;

    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One context instance per request/CLI run; never shared across requests.
        $this->app->scoped(TenantContext::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        /*
         * Bridge membership permission slugs into Blade @can() checks.
         * Unknown abilities (policy methods like 'update') fall through by
         * returning null so policies keep working normally.
         */
        Gate::before(function (User $user, string $ability) {
            $context = app(TenantContext::class);

            if (! $context->hasTenant() || ! $this->isPermissionSlug($ability)) {
                return null;
            }

            return $context->can($ability);
        });
    }

    protected function isPermissionSlug(string $ability): bool
    {
        if (self::$permissionSlugs === null) {
            self::$permissionSlugs = array_fill_keys(
                Permission::query()->pluck('name')->all(),
                true,
            );
        }

        return isset(self::$permissionSlugs[$ability]);
    }
}
