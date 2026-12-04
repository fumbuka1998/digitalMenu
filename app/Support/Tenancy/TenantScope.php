<?php

namespace App\Support\Tenancy;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Fail-closed tenant isolation scope (SS-SRS SS-FR-TEN-005, SS-SEC-006).
 *
 * - With a resolved tenant context: every query is forced to that tenant.
 * - Without a context (including platform scope): tenant-owned tables match
 *   nothing, so a missing/failed tenant resolution can never leak rows.
 *
 * Platform-wide reads of tenant-owned models must opt out explicitly via
 * `withoutGlobalScope(TenantScope::class)` inside an audited platform action.
 */
class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $context = app(TenantContext::class);

        if ($context->hasTenant()) {
            $builder->where($model->qualifyColumn('tenant_id'), $context->tenantId());

            return;
        }

        $builder->whereRaw('1 = 0');
    }
}
