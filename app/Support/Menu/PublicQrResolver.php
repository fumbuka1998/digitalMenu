<?php

namespace App\Support\Menu;

use App\Models\Branch;
use App\Models\DiningTable;
use App\Models\QrToken;
use App\Models\Tenant;
use App\Support\Tenancy\TenantScope;

class PublicQrResolver
{
    /**
     * Resolve and validate a raw QR token for public access.
     *
     * @return array{token: QrToken, tenant: Tenant, branch: Branch, table: ?DiningTable}
     */
    public function resolve(string $rawToken): array
    {
        $token = QrToken::withoutGlobalScope(TenantScope::class)
            ->with([
                'tenant',
                'branch' => fn ($q) => $q->withoutGlobalScope(TenantScope::class),
                'diningTable' => fn ($q) => $q->withoutGlobalScope(TenantScope::class),
            ])
            ->where('token_hash', QrToken::hashToken($rawToken))
            ->first();

        if (! $token || ! $token->isUsable()) {
            abort(404, 'This QR code is invalid or has been revoked.');
        }

        $tenant = $token->tenant;
        $branch = $token->branch;

        if (! $tenant || ! $tenant->status->allowsOperations()) {
            abort(404, 'This menu is currently unavailable.');
        }

        if (! $branch || ! $branch->is_active) {
            abort(404, 'This menu is currently unavailable.');
        }

        $table = $token->diningTable;
        if ($table && ! $table->is_active) {
            abort(404, 'This menu is currently unavailable.');
        }

        return [
            'token' => $token,
            'tenant' => $tenant,
            'branch' => $branch,
            'table' => $table,
        ];
    }
}
