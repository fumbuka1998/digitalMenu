<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Concerns\AuthorizesWorkspacePermissions;
use App\Http\Controllers\Controller;
use App\Models\DiningTable;
use App\Models\TableSession;
use App\Models\Tenant;
use App\Support\Tables\TableSessionService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TableSessionController extends Controller
{
    use AuthorizesWorkspacePermissions;

    public function open(
        Request $request,
        TenantContext $context,
        Tenant $tenant,
        DiningTable $table,
        TableSessionService $service,
    ): RedirectResponse {
        $this->authorizePermission('orders.create');

        $data = $request->validate([
            'guest_count' => ['nullable', 'integer', 'min:1', 'max:999'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $session = $service->open($table, $request->user(), $data);

        return redirect()
            ->route('tables.index', ['tenant' => $context->tenant()->slug])
            ->with('status', "Session opened for table {$session->diningTable?->table_number}.");
    }

    public function close(
        Request $request,
        TenantContext $context,
        Tenant $tenant,
        TableSession $session,
        TableSessionService $service,
    ): RedirectResponse {
        $this->authorizePermission('orders.create');

        $service->close($session, $request->user());

        return redirect()
            ->route('tables.index', ['tenant' => $context->tenant()->slug])
            ->with('status', 'Table session closed.');
    }

    public function transfer(
        Request $request,
        TenantContext $context,
        Tenant $tenant,
        TableSession $session,
        TableSessionService $service,
    ): RedirectResponse {
        $this->authorizePermission('tables.manage');

        $data = $request->validate([
            'target_table_public_id' => ['required', 'string'],
            'target_session_public_id' => ['nullable', 'string'],
        ]);

        $targetTable = DiningTable::query()
            ->where('public_id', $data['target_table_public_id'])
            ->firstOrFail();
        $targetSession = ! empty($data['target_session_public_id'])
            ? TableSession::query()->where('public_id', $data['target_session_public_id'])->firstOrFail()
            : null;

        $result = $service->transfer($session, $targetTable, $targetSession, $request->user());

        return redirect()
            ->route('tables.index', ['tenant' => $context->tenant()->slug])
            ->with('status', "Orders transferred to table {$result['target']->diningTable?->table_number}.");
    }

    public function merge(
        Request $request,
        TenantContext $context,
        Tenant $tenant,
        TableSession $session,
        TableSessionService $service,
    ): RedirectResponse {
        $this->authorizePermission('tables.manage');

        $data = $request->validate([
            'source_session_public_id' => ['required', 'string'],
        ]);

        $sourceSession = TableSession::query()
            ->where('public_id', $data['source_session_public_id'])
            ->firstOrFail();

        $service->merge($session, $sourceSession, $request->user());

        return redirect()
            ->route('tables.index', ['tenant' => $context->tenant()->slug])
            ->with('status', 'Table session merged.');
    }

    public function move(
        Request $request,
        TenantContext $context,
        Tenant $tenant,
        TableSession $session,
        TableSessionService $service,
    ): RedirectResponse {
        $this->authorizePermission('tables.manage');

        $data = $request->validate([
            'new_table_public_id' => ['required', 'string'],
        ]);

        $targetTable = DiningTable::query()
            ->where('public_id', $data['new_table_public_id'])
            ->firstOrFail();

        $service->move($session, $targetTable, $request->user());

        return redirect()
            ->route('tables.index', ['tenant' => $context->tenant()->slug])
            ->with('status', "Session moved to table {$targetTable->table_number}.");
    }
}
