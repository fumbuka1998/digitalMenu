<?php

namespace App\Support\Tenancy;

use App\Models\Branch;
use App\Models\Tenant;
use App\Models\TenantMembership;
use RuntimeException;

/**
 * Request-scoped holder for the resolved tenant context.
 *
 * Tenant context is derived exclusively from a verified membership
 * (SS-SATD-002 §6.3, SS-SEC-006 zero trust for client-supplied identifiers).
 * A tenant id submitted by the browser never grants access by itself.
 */
class TenantContext
{
    protected ?Tenant $tenant = null;

    protected ?TenantMembership $membership = null;

    protected ?Branch $branch = null;

    protected bool $platformScope = false;

    public function set(Tenant $tenant, TenantMembership $membership): void
    {
        if ($membership->tenant_id !== $tenant->id) {
            throw new RuntimeException('Membership does not belong to the resolved tenant.');
        }

        $this->tenant = $tenant;
        $this->membership = $membership;
        $this->branch = null;
        $this->platformScope = false;
    }

    /**
     * Platform administration operates outside any single tenant.
     * Tenant-owned model queries fail closed until a tenant is resolved.
     */
    public function enterPlatformScope(): void
    {
        $this->tenant = null;
        $this->membership = null;
        $this->branch = null;
        $this->platformScope = true;
    }

    public function clear(): void
    {
        $this->tenant = null;
        $this->membership = null;
        $this->branch = null;
        $this->platformScope = false;
    }

    public function hasTenant(): bool
    {
        return $this->tenant !== null;
    }

    public function tenant(): Tenant
    {
        if ($this->tenant === null) {
            throw new RuntimeException('No tenant context resolved for this request.');
        }

        return $this->tenant;
    }

    public function tenantId(): int
    {
        return $this->tenant()->id;
    }

    public function membership(): TenantMembership
    {
        if ($this->membership === null) {
            throw new RuntimeException('No tenant membership resolved for this request.');
        }

        return $this->membership;
    }

    public function membershipId(): int
    {
        return $this->membership()->id;
    }

    public function isPlatformScope(): bool
    {
        return $this->platformScope;
    }

    public function branch(): ?Branch
    {
        return $this->branch;
    }

    public function branchId(): ?int
    {
        return $this->branch?->id;
    }

    /**
     * Select the active branch. The branch must belong to the current tenant
     * and, unless the membership holds an all-branches scope, must be assigned
     * to the membership (SS-DDD-003 §6.2).
     */
    public function setBranch(Branch $branch): void
    {
        if (! $this->hasTenant() || $branch->tenant_id !== $this->tenantId()) {
            throw new RuntimeException('Branch does not belong to the current tenant.');
        }

        $membership = $this->membership();

        if (! $membership->hasAllBranchesScope()
            && ! $membership->branches()->whereKey($branch->id)->exists()) {
            throw new RuntimeException('Membership is not assigned to this branch.');
        }

        $this->branch = $branch;
    }

    public function clearBranch(): void
    {
        $this->branch = null;
    }

    /**
     * Permission check against the current membership's roles.
     */
    public function can(string $permission): bool
    {
        return $this->hasTenant() && $this->membership()->hasPermission($permission);
    }
}
