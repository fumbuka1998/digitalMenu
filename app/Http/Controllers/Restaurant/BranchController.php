<?php

namespace App\Http\Controllers\Restaurant;

use App\Enums\QrTokenStatus;
use App\Http\Controllers\Concerns\AuthorizesWorkspacePermissions;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Tenant;
use App\Support\Audit\AuditLogger;
use App\Support\Subscriptions\SubscriptionEnforcer;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BranchController extends Controller
{
    use AuthorizesWorkspacePermissions;

    public function index(TenantContext $context): View
    {
        $this->authorizePermission('branches.view');

        $branches = Branch::query()
            ->withCount('members')
            ->with(['qrTokens' => fn ($q) => $q->where('status', QrTokenStatus::Active->value)->whereNull('dining_table_id')])
            ->orderBy('name')
            ->get();

        return view('restaurant.branches.index', [
            'tenant' => $context->tenant(),
            'branches' => $branches,
        ]);
    }

    public function create(TenantContext $context): View
    {
        $this->authorizePermission('branches.manage');

        return view('restaurant.branches.create', ['tenant' => $context->tenant()]);
    }

    public function store(Request $request, TenantContext $context, SubscriptionEnforcer $enforcer): RedirectResponse
    {
        $this->authorizePermission('branches.manage');

        $enforcer->ensureCanCreateBranch($context->tenant());

        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'code' => ['required', 'string', 'max:30',
                Rule::unique('branches', 'code')->where(fn ($q) => $q->where('tenant_id', $context->tenantId()))],
            'city' => ['nullable', 'string', 'max:100'],
            'address_line' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:190'],
        ]);

        $restaurant = $context->tenant()->restaurants()->firstOrFail();

        $branch = Branch::create($data + [
            'tenant_id' => $context->tenantId(),
            'restaurant_id' => $restaurant->id,
            'slug' => Str::slug($data['code'].'-'.$data['name']).'-'.Str::lower(Str::random(4)),
            'timezone' => $context->tenant()->timezone,
            'currency' => $context->tenant()->default_currency,
            'is_active' => true,
        ]);

        AuditLogger::log(
            event: 'branch.created',
            entityType: Branch::class,
            entityId: (string) $branch->id,
            after: $branch->only(['name', 'code', 'city', 'slug']),
            description: "Branch {$branch->name} created",
        );

        return redirect()
            ->route('branches.index', ['tenant' => $context->tenant()->slug])
            ->with('status', "Branch {$branch->name} created.");
    }

    public function edit(Tenant $tenant, Branch $branch, TenantContext $context): View
    {
        $this->authorizePermission('branches.manage');

        return view('restaurant.branches.edit', [
            'tenant' => $context->tenant(),
            'branch' => $branch,
        ]);
    }

    public function update(Request $request, Tenant $tenant, Branch $branch, TenantContext $context): RedirectResponse
    {
        $this->authorizePermission('branches.manage');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'code' => ['required', 'string', 'max:30',
                Rule::unique('branches', 'code')
                    ->where(fn ($q) => $q->where('tenant_id', $context->tenantId()))
                    ->ignore($branch->id)],
            'city' => ['nullable', 'string', 'max:100'],
            'address_line' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:190'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $before = $branch->only(array_keys($data));

        $branch->update($data);

        AuditLogger::log(
            event: 'branch.updated',
            entityType: Branch::class,
            entityId: (string) $branch->id,
            before: $before,
            after: $branch->refresh()->only(array_keys($data)),
            description: "Branch {$branch->name} updated",
        );

        return redirect()
            ->route('branches.index', ['tenant' => $context->tenant()->slug])
            ->with('status', 'Branch updated.');
    }

    public function destroy(Tenant $tenant, Branch $branch, TenantContext $context): RedirectResponse
    {
        $this->authorizePermission('branches.manage');

        $before = $branch->only(['name', 'code', 'is_active']);

        $branch->delete();

        AuditLogger::log(
            event: 'branch.deleted',
            entityType: Branch::class,
            entityId: (string) $branch->id,
            before: $before,
            description: "Branch {$branch['name']} archived",
        );

        return redirect()
            ->route('branches.index', ['tenant' => $context->tenant()->slug])
            ->with('status', 'Branch archived.');
    }
}
