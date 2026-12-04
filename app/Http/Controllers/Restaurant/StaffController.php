<?php

namespace App\Http\Controllers\Restaurant;

use App\Enums\MembershipStatus;
use App\Http\Controllers\Concerns\AuthorizesWorkspacePermissions;
use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Subscriptions\SubscriptionEnforcer;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffController extends Controller
{
    use AuthorizesWorkspacePermissions;

    public function index(TenantContext $context): View
    {
        $this->authorizePermission('staff.view');

        $memberships = TenantMembership::query()
            ->with(['user', 'roles', 'branches'])
            ->orderByDesc('created_at')
            ->get();

        return view('restaurant.staff.index', [
            'tenant' => $context->tenant(),
            'memberships' => $memberships,
            'roles' => Role::query()->forTenant($context->tenantId())->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, TenantContext $context, SubscriptionEnforcer $enforcer): RedirectResponse
    {
        $this->authorizePermission('staff.manage');

        $enforcer->ensureCanAddStaff($context->tenant());

        $tenantId = $context->tenantId();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190',
                Rule::unique('users', 'email')],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['integer', Rule::exists('roles', 'id')->where(fn ($q) => $q->whereNull('tenant_id'))],
        ]);

        $result = DB::transaction(function () use ($data, $tenantId) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make(Str::random(16)),
                'status' => 'active',
            ]);

            $membership = TenantMembership::create([
                'tenant_id' => $tenantId,
                'user_id' => $user->id,
                'status' => MembershipStatus::Active->value,
                'invited_by' => auth()->id(),
                'invited_at' => now(),
                'joined_at' => now(),
            ]);

            $membership->roles()->sync(
                Role::whereIn('id', $data['roles'])->pluck('id')->mapWithKeys(
                    fn ($id) => [$id => ['tenant_id' => $tenantId]],
                )->all(),
            );

            return [$user, $membership];
        });

        [$user, $membership] = $result;

        AuditLogger::log(
            event: 'staff.invited',
            entityType: TenantMembership::class,
            entityId: (string) $membership->id,
            after: [
                'email' => $user->email,
                'name' => $user->name,
                'roles' => Role::whereIn('id', $data['roles'])->pluck('slug')->all(),
            ],
            description: "Staff {$user->email} invited",
        );

        return back()->with('status', "{$user->email} added to the team.");
    }

    public function updateRoles(Request $request, Tenant $tenant, TenantMembership $membership, TenantContext $context): RedirectResponse
    {
        $this->authorizePermission('staff.manage');

        abort_unless($membership->tenant_id === $context->tenantId(), 404);

        $data = $request->validate([
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['integer', Rule::exists('roles', 'id')->where(fn ($q) => $q->whereNull('tenant_id'))],
        ]);

        $before = $membership->roles()->pluck('slug')->all();

        $membership->roles()->sync(
            Role::whereIn('id', $data['roles'])->pluck('id')->mapWithKeys(
                fn ($id) => [$id => ['tenant_id' => $context->tenantId()]],
            )->all(),
        );

        $after = $membership->roles()->pluck('slug')->all();

        AuditLogger::log(
            event: 'staff.roles_changed',
            entityType: TenantMembership::class,
            entityId: (string) $membership->id,
            before: ['roles' => $before],
            after: ['roles' => $after],
            description: 'Staff roles changed',
        );

        return back()->with('status', 'Roles updated.');
    }

    public function updateStatus(Request $request, Tenant $tenant, TenantMembership $membership, TenantContext $context): RedirectResponse
    {
        $this->authorizePermission('staff.manage');

        abort_unless($membership->tenant_id === $context->tenantId(), 404);

        $data = $request->validate([
            'status' => ['required', Rule::in(['active', 'suspended', 'removed'])],
        ]);

        $before = ['status' => $membership->status->value];

        $membership->update(['status' => $data['status']]);

        AuditLogger::log(
            event: 'staff.status_changed',
            entityType: TenantMembership::class,
            entityId: (string) $membership->id,
            before: $before,
            after: ['status' => $data['status']],
            description: "Membership status changed to {$data['status']}",
        );

        return back()->with('status', 'Staff status updated.');
    }
}
