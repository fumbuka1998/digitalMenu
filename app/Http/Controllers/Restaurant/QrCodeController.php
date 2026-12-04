<?php

namespace App\Http\Controllers\Restaurant;

use App\Enums\QrTokenStatus;
use App\Http\Controllers\Concerns\AuthorizesWorkspacePermissions;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\DiningTable;
use App\Models\QrToken;
use App\Models\Tenant;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class QrCodeController extends Controller
{
    use AuthorizesWorkspacePermissions;

    public function generateForTable(Tenant $tenant, DiningTable $table, TenantContext $context): RedirectResponse
    {
        $this->authorizePermission('tables.manage');
        $raw = $this->rotateToken([
            'tenant_id' => $context->tenantId(),
            'branch_id' => $table->branch_id,
            'dining_table_id' => $table->id,
            'token_type' => 'table',
            'created_by' => auth()->id(),
        ], 'dining_table_id', $table->id);

        AuditLogger::log('table.qr_generated', DiningTable::class, (string) $table->id, null, [
            'token_type' => 'table',
        ], "QR generated for table {$table->table_number}");

        return redirect()->route('tables.index', ['tenant' => $context->tenant()->slug])
            ->with('status', 'QR code generated.')
            ->with('new_qr_url', $this->publicUrl($raw));
    }

    public function revokeForTable(Tenant $tenant, DiningTable $table, TenantContext $context): RedirectResponse
    {
        $this->authorizePermission('tables.manage');
        $this->revokeActive('dining_table_id', $table->id);

        AuditLogger::log('table.qr_revoked', DiningTable::class, (string) $table->id, null, null, "QR revoked for table {$table->table_number}");

        return redirect()->route('tables.index', ['tenant' => $context->tenant()->slug])
            ->with('status', 'QR code revoked.');
    }

    public function downloadForTable(Tenant $tenant, DiningTable $table, TenantContext $context): Response
    {
        $this->authorizePermission('tables.view');
        $raw = $this->ensureRawToken('dining_table_id', $table->id, [
            'tenant_id' => $context->tenantId(),
            'branch_id' => $table->branch_id,
            'dining_table_id' => $table->id,
            'token_type' => 'table',
            'created_by' => auth()->id(),
        ]);

        return $this->svgDownload($this->publicUrl($raw), 'table-'.$table->table_number.'.svg');
    }

    public function printForTable(Tenant $tenant, DiningTable $table, TenantContext $context)
    {
        $this->authorizePermission('tables.view');
        $raw = $this->ensureRawToken('dining_table_id', $table->id, [
            'tenant_id' => $context->tenantId(),
            'branch_id' => $table->branch_id,
            'dining_table_id' => $table->id,
            'token_type' => 'table',
            'created_by' => auth()->id(),
        ]);

        return view('restaurant.tables.qr_print', [
            'tenant' => $context->tenant(),
            'title' => 'Table '.$table->table_number,
            'subtitle' => $table->branch?->name,
            'url' => $this->publicUrl($raw),
        ]);
    }

    public function generateForBranch(Tenant $tenant, Branch $branch, TenantContext $context): RedirectResponse
    {
        $this->authorizePermission('branches.manage');
        $raw = $this->rotateToken([
            'tenant_id' => $context->tenantId(),
            'branch_id' => $branch->id,
            'dining_table_id' => null,
            'token_type' => 'branch',
            'created_by' => auth()->id(),
        ], 'branch_id', $branch->id, true);

        AuditLogger::log('branch.qr_generated', Branch::class, (string) $branch->id, null, ['token_type' => 'branch'], "QR generated for branch {$branch->name}");

        return redirect()->route('branches.index', ['tenant' => $context->tenant()->slug])
            ->with('status', 'Branch QR generated.')
            ->with('new_qr_url', $this->publicUrl($raw));
    }

    public function revokeForBranch(Tenant $tenant, Branch $branch, TenantContext $context): RedirectResponse
    {
        $this->authorizePermission('branches.manage');
        $this->revokeActiveBranch($branch->id);

        AuditLogger::log('branch.qr_revoked', Branch::class, (string) $branch->id, null, null, "QR revoked for branch {$branch->name}");

        return redirect()->route('branches.index', ['tenant' => $context->tenant()->slug])
            ->with('status', 'Branch QR revoked.');
    }

    public function downloadForBranch(Tenant $tenant, Branch $branch, TenantContext $context): Response
    {
        $this->authorizePermission('branches.view');
        $raw = $this->ensureRawTokenBranch($branch, $context);

        return $this->svgDownload($this->publicUrl($raw), 'branch-'.$branch->code.'.svg');
    }

    public function printForBranch(Tenant $tenant, Branch $branch, TenantContext $context)
    {
        $this->authorizePermission('branches.view');
        $raw = $this->ensureRawTokenBranch($branch, $context);

        return view('restaurant.tables.qr_print', [
            'tenant' => $context->tenant(),
            'title' => $branch->name,
            'subtitle' => 'Branch menu QR',
            'url' => $this->publicUrl($raw),
        ]);
    }

    private function publicUrl(string $rawToken): string
    {
        return url('/menu/'.$rawToken);
    }

    private function svgDownload(string $url, string $filename): Response
    {
        $svg = QrCode::format('svg')->size(400)->margin(1)->generate($url);

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Revoke active and issue new token.
     */
    private function rotateToken(array $attributes, string $scopeColumn, int $scopeId, bool $branchOnly = false): string
    {
        if ($branchOnly) {
            $this->revokeActiveBranch($scopeId);
        } else {
            $this->revokeActive($scopeColumn, $scopeId);
        }

        [, $raw] = QrToken::issue($attributes);

        return $raw;
    }

    private function revokeActive(string $scopeColumn, int $scopeId): void
    {
        QrToken::query()
            ->where($scopeColumn, $scopeId)
            ->where('status', QrTokenStatus::Active->value)
            ->each(fn (QrToken $t) => $t->revoke());
    }

    private function revokeActiveBranch(int $branchId): void
    {
        QrToken::query()
            ->where('branch_id', $branchId)
            ->whereNull('dining_table_id')
            ->where('status', QrTokenStatus::Active->value)
            ->each(fn (QrToken $t) => $t->revoke());
    }

    /**
     * Raw token cannot be recovered from DB; if no active token exists, issue one and store in session for this response cycle.
     */
    private function ensureRawToken(string $scopeColumn, int $scopeId, array $attributes): string
    {
        $sessionKey = 'qr_raw_'.$scopeColumn.'_'.$scopeId;
        $raw = session($sessionKey);
        $active = QrToken::query()->where($scopeColumn, $scopeId)->where('status', QrTokenStatus::Active->value)->first();

        if ($active && $raw && QrToken::hashToken($raw) === $active->token_hash) {
            return $raw;
        }

        if ($active) {
            $active->revoke();
        }

        [$token, $raw] = QrToken::issue($attributes);
        session([$sessionKey => $raw]);

        return $raw;
    }

    private function ensureRawTokenBranch(Branch $branch, TenantContext $context): string
    {
        $sessionKey = 'qr_raw_branch_'.$branch->id;
        $raw = session($sessionKey);
        $active = QrToken::query()
            ->where('branch_id', $branch->id)
            ->whereNull('dining_table_id')
            ->where('status', QrTokenStatus::Active->value)
            ->first();

        if ($active && $raw && QrToken::hashToken($raw) === $active->token_hash) {
            return $raw;
        }

        if ($active) {
            $active->revoke();
        }

        [, $raw] = QrToken::issue([
            'tenant_id' => $context->tenantId(),
            'branch_id' => $branch->id,
            'dining_table_id' => null,
            'token_type' => 'branch',
            'created_by' => auth()->id(),
        ]);
        session([$sessionKey => $raw]);

        return $raw;
    }
}
