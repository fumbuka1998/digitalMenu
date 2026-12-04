<?php

namespace App\Support\Audit;

use App\Models\AuditLog;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * Append-only audit trail writer (SS-SRS SS-FR-AUD-009, SS-DDD-003 §14.2).
 * Records who did what, to which entity, with before/after values.
 */
class AuditLogger
{
    public static function log(
        string $event,
        ?string $entityType = null,
        ?string $entityId = null,
        ?array $before = null,
        ?array $after = null,
        ?string $description = null,
    ): AuditLog {
        $context = app(TenantContext::class);

        return AuditLog::query()->create([
            'tenant_id' => $context->hasTenant() ? $context->tenantId() : null,
            'branch_id' => $context->branchId(),
            'user_id' => Auth::id(),
            'event' => $event,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'description' => $description,
            'before_values' => $before,
            'after_values' => $after,
            'ip_address' => Request::ip(),
            'user_agent' => str((string) Request::userAgent())->limit(500, ''),
            'request_id' => Request::header('X-Request-Id'),
            'created_at' => now(),
        ]);
    }
}
