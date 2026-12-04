<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Concerns\AuthorizesWorkspacePermissions;
use App\Http\Controllers\Controller;
use App\Models\ModifierGroup;
use App\Models\ModifierOption;
use App\Models\Tenant;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\TenantContext;
use App\Support\Tenancy\TenantScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ModifierGroupController extends Controller
{
    use AuthorizesWorkspacePermissions;

    public function index(TenantContext $context): View
    {
        $this->authorizePermission('menu.view');

        $groups = ModifierGroup::query()
            ->with('options')
            ->ordered()
            ->get();

        return view('restaurant.menu.modifiers.index', [
            'tenant' => $context->tenant(),
            'groups' => $groups,
        ]);
    }

    public function create(TenantContext $context): View
    {
        $this->authorizePermission('menu.manage');

        return view('restaurant.menu.modifiers.create', [
            'tenant' => $context->tenant(),
        ]);
    }

    public function store(Request $request, TenantContext $context): RedirectResponse
    {
        $this->authorizePermission('menu.manage');

        $data = $this->validated($request);

        $group = ModifierGroup::create($data + [
            'tenant_id' => $context->tenantId(),
        ]);

        $this->syncOptions($request, $group, $context);

        AuditLogger::log(
            event: 'menu.modifier_group_created',
            entityType: ModifierGroup::class,
            entityId: (string) $group->id,
            after: $group->only(['name', 'selection_type', 'min_select', 'max_select', 'is_required', 'is_active']),
            description: "Modifier group {$group->name} created",
        );

        return redirect()
            ->route('menu.modifiers.index', ['tenant' => $context->tenant()->slug])
            ->with('status', "Modifier group {$group->name} created.");
    }

    public function edit(Tenant $tenant, ModifierGroup $modifier, TenantContext $context): View
    {
        $this->authorizePermission('menu.manage');

        return view('restaurant.menu.modifiers.edit', [
            'tenant' => $context->tenant(),
            'group' => $modifier,
        ]);
    }

    public function update(Request $request, Tenant $tenant, ModifierGroup $modifier, TenantContext $context): RedirectResponse
    {
        $this->authorizePermission('menu.manage');

        $data = $this->validated($request);

        $before = $modifier->only(array_keys($data));

        $modifier->update($data);

        $this->syncOptions($request, $modifier, $context);

        AuditLogger::log(
            event: 'menu.modifier_group_updated',
            entityType: ModifierGroup::class,
            entityId: (string) $modifier->id,
            before: $before,
            after: $modifier->refresh()->only(array_keys($data)),
            description: "Modifier group {$modifier->name} updated",
        );

        return redirect()
            ->route('menu.modifiers.index', ['tenant' => $context->tenant()->slug])
            ->with('status', 'Modifier group updated.');
    }

    public function destroy(Tenant $tenant, ModifierGroup $modifier, TenantContext $context): RedirectResponse
    {
        $this->authorizePermission('menu.manage');

        $before = $modifier->only(['name', 'selection_type', 'is_active']);

        // Options cascade via FK; item assignments cascade too (SS-DDD-003 §7.7).
        $modifier->delete();

        AuditLogger::log(
            event: 'menu.modifier_group_deleted',
            entityType: ModifierGroup::class,
            entityId: (string) $modifier->id,
            before: $before,
            description: "Modifier group {$modifier->name} deleted",
        );

        return redirect()
            ->route('menu.modifiers.index', ['tenant' => $context->tenant()->slug])
            ->with('status', 'Modifier group deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'selection_type' => ['required', Rule::in([ModifierGroup::TYPE_SINGLE, ModifierGroup::TYPE_MULTIPLE])],
            'min_select' => ['required', 'integer', 'min:0', 'max:99'],
            'max_select' => ['required', 'integer', 'min:0', 'max:99', 'gte:min_select'],
            'is_required' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'options' => ['nullable', 'array'],
            'options.*.id' => ['nullable', 'integer'],
            'options.*.name' => ['nullable', 'string', 'max:120'],
            'options.*.price_adjustment' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'options.*.is_available' => ['nullable', 'boolean'],
            'options.*.sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $data['min_select'] = (int) $data['min_select'];
        $data['max_select'] = (int) $data['max_select'];
        $data['is_required'] = $request->boolean('is_required');
        $data['is_active'] = $request->boolean('is_active', true);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }

    private function syncOptions(Request $request, ModifierGroup $group, TenantContext $context): void
    {
        $rows = $request->input('options', []);
        $keepIds = [];

        foreach ($rows as $index => $row) {
            if (blank($row['name'] ?? null)) {
                continue;
            }

            $attributes = [
                'name' => $row['name'],
                'price_adjustment' => number_format((float) ($row['price_adjustment'] ?? 0), 2, '.', ''),
                'is_available' => (bool) ($row['is_available'] ?? true),
                'sort_order' => (int) ($row['sort_order'] ?? $index),
            ];

            $existingId = (int) ($row['id'] ?? 0);

            if ($existingId > 0) {
                $option = ModifierOption::query()
                    ->withoutGlobalScope(TenantScope::class)
                    ->where('modifier_group_id', $group->id)
                    ->where('id', $existingId)
                    ->first();

                if ($option !== null) {
                    $option->update($attributes);
                    $keepIds[] = $option->id;

                    continue;
                }
            }

            $option = $group->options()->create($attributes + ['tenant_id' => $context->tenantId()]);

            $keepIds[] = $option->id;
        }

        ModifierOption::query()
            ->withoutGlobalScope(TenantScope::class)
            ->where('modifier_group_id', $group->id)
            ->when($keepIds, fn ($q) => $q->whereNotIn('id', $keepIds))
            ->delete();
    }
}
