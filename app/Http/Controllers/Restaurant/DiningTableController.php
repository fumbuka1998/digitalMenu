<?php

namespace App\Http\Controllers\Restaurant;

use App\Enums\TableStatus;
use App\Http\Controllers\Concerns\AuthorizesWorkspacePermissions;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\DiningTable;
use App\Models\Tenant;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DiningTableController extends Controller
{
    use AuthorizesWorkspacePermissions;

    public function index(TenantContext $context): View
    {
        $this->authorizePermission('tables.view');

        $tables = DiningTable::query()
            ->with(['branch', 'activeQrToken', 'activeSession'])
            ->orderBy('branch_id')
            ->orderBy('sort_order')
            ->orderBy('table_number')
            ->get();

        return view('restaurant.tables.index', [
            'tenant' => $context->tenant(),
            'tables' => $tables,
        ]);
    }

    public function create(TenantContext $context): View
    {
        $this->authorizePermission('tables.manage');

        return view('restaurant.tables.create', [
            'tenant' => $context->tenant(),
            'branches' => Branch::query()->orderBy('name')->get(),
            'statuses' => TableStatus::cases(),
        ]);
    }

    public function store(Request $request, TenantContext $context): RedirectResponse
    {
        $this->authorizePermission('tables.manage');

        $data = $this->validated($request, $context);

        $table = DiningTable::create($data + [
            'tenant_id' => $context->tenantId(),
        ]);

        AuditLogger::log(
            event: 'table.created',
            entityType: DiningTable::class,
            entityId: (string) $table->id,
            after: $table->only(['branch_id', 'table_number', 'status', 'is_active']),
            description: "Table {$table->table_number} created",
        );

        return redirect()
            ->route('tables.index', ['tenant' => $context->tenant()->slug])
            ->with('status', "Table {$table->table_number} created.");
    }

    public function edit(Tenant $tenant, DiningTable $table, TenantContext $context): View
    {
        $this->authorizePermission('tables.manage');

        return view('restaurant.tables.edit', [
            'tenant' => $context->tenant(),
            'table' => $table,
            'branches' => Branch::query()->orderBy('name')->get(),
            'statuses' => TableStatus::cases(),
        ]);
    }

    public function update(Request $request, Tenant $tenant, DiningTable $table, TenantContext $context): RedirectResponse
    {
        $this->authorizePermission('tables.manage');

        $data = $this->validated($request, $context, $table);
        $before = $table->only(array_keys($data));
        $table->update($data);

        AuditLogger::log(
            event: 'table.updated',
            entityType: DiningTable::class,
            entityId: (string) $table->id,
            before: $before,
            after: $table->refresh()->only(array_keys($data)),
            description: "Table {$table->table_number} updated",
        );

        return redirect()
            ->route('tables.index', ['tenant' => $context->tenant()->slug])
            ->with('status', 'Table updated.');
    }

    public function destroy(Tenant $tenant, DiningTable $table, TenantContext $context): RedirectResponse
    {
        $this->authorizePermission('tables.manage');

        $before = $table->only(['table_number', 'is_active', 'status']);
        $table->delete();

        AuditLogger::log(
            event: 'table.deleted',
            entityType: DiningTable::class,
            entityId: (string) $table->id,
            before: $before,
            description: "Table {$table['table_number']} archived",
        );

        return redirect()
            ->route('tables.index', ['tenant' => $context->tenant()->slug])
            ->with('status', 'Table archived.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, TenantContext $context, ?DiningTable $table = null): array
    {
        $branchId = $request->input('branch_id');

        $data = $request->validate([
            'branch_id' => ['required', 'integer',
                Rule::exists('branches', 'id')->where(fn ($q) => $q->where('tenant_id', $context->tenantId()))],
            'table_number' => ['required', 'string', 'max:30',
                Rule::unique('dining_tables', 'table_number')
                    ->where(fn ($q) => $q->where('branch_id', $branchId))
                    ->ignore($table?->id)],
            'name' => ['nullable', 'string', 'max:100'],
            'capacity' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'area' => ['nullable', 'string', 'max:100'],
            'status' => ['required', Rule::in(array_map(fn ($c) => $c->value, TableStatus::cases()))],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active', $table?->is_active ?? true);
        $data['capacity'] = isset($data['capacity']) ? (int) $data['capacity'] : null;

        return $data;
    }
}
