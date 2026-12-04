<?php

namespace App\Policies;

use App\Models\Tenant;
use App\Models\User;

/**
 * Platform-area authorization for tenants (SS-SRS §5.2).
 * Any platform role may view; only Platform Super Admin may mutate tenants.
 */
class TenantPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isPlatformAdmin();
    }

    public function view(User $user, Tenant $tenant): bool
    {
        return $user->isPlatformAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isPlatformSuperAdmin();
    }

    public function update(User $user, Tenant $tenant): bool
    {
        return $user->isPlatformSuperAdmin();
    }

    public function delete(User $user, Tenant $tenant): bool
    {
        return $user->isPlatformSuperAdmin();
    }
}
