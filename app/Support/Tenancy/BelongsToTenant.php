<?php

namespace App\Support\Tenancy;

use Illuminate\Database\Eloquent\Builder;

/**
 * Apply to every tenant-owned Eloquent model.
 * Guarantees each query carries the resolved tenant scope (SS-SRS SS-BR-001/002).
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);
    }

    public function scopeOfTenant(Builder $query, int $tenantId): Builder
    {
        return $query->withoutGlobalScope(TenantScope::class)
            ->where($query->qualifyColumn('tenant_id'), $tenantId);
    }
}
