<?php

namespace App\Http\Controllers\Concerns;

use App\Support\Tenancy\TenantContext;

/**
 * Permission checks resolved from the current tenant membership's roles
 * (SS-DDD-003 §6.4). Never from client-supplied role names.
 */
trait AuthorizesWorkspacePermissions
{
    protected function authorizePermission(string $permission): void
    {
        $context = app(TenantContext::class);

        abort_unless(
            $context->can($permission),
            403,
            "Missing permission: {$permission}",
        );
    }
}
