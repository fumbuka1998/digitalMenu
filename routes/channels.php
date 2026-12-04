<?php

use App\Models\Branch;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\Subscriptions\SubscriptionService;
use App\Support\Tenancy\TenantScope;
use Illuminate\Support\Facades\Broadcast;

$authorizeTenantBranchChannel = function (User $user, int $tenantId, int $branchId): bool {
    $tenant = Tenant::query()
        ->whereKey($tenantId)
        ->operational()
        ->first();

    if ($tenant === null || ! app(SubscriptionService::class)->accessState($tenant)['allowed']) {
        return false;
    }

    $branch = Branch::query()
        ->withoutGlobalScope(TenantScope::class)
        ->whereKey($branchId)
        ->where('tenant_id', $tenantId)
        ->active()
        ->first();

    if ($branch === null) {
        return false;
    }

    $membership = TenantMembership::query()
        ->withoutGlobalScope(TenantScope::class)
        ->active()
        ->where('tenant_id', $tenantId)
        ->where('user_id', $user->id)
        ->first();

    if ($membership === null || ! $membership->hasPermission('orders.view')) {
        return false;
    }

    if ($membership->hasAllBranchesScope()) {
        return true;
    }

    return $membership->branches()
        ->withoutGlobalScope(TenantScope::class)
        ->where('branches.id', $branchId)
        ->wherePivot('tenant_id', $tenantId)
        ->exists();
};

Broadcast::channel('tenant.{tenantId}.branch.{branchId}.kitchen', $authorizeTenantBranchChannel);
Broadcast::channel('tenant.{tenantId}.branch.{branchId}.orders', $authorizeTenantBranchChannel);
