<?php

namespace App\Http\Controllers\Platform;

use App\Enums\TenantStatus;
use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\TenantScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TenantController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Tenant::class);
        $status = $request->query('status');

        $tenants = Tenant::withoutGlobalScope(TenantScope::class)
            ->when($status, fn ($q) => $q->where('status', $status))
            ->withCount(['restaurants', 'memberships'])
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('platform.tenants.index', [
            'tenants' => $tenants,
            'status' => $status,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Tenant::class);

        return view('platform.tenants.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Tenant::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'slug' => ['required', 'string', 'max:120', 'alpha_dash', Rule::unique('tenants', 'slug')],
            'legal_name' => ['nullable', 'string', 'max:200'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'timezone' => ['required', 'string', 'max:64'],
            'default_currency' => ['required', 'string', 'size:3'],
            'status' => ['required', Rule::enum(TenantStatus::class)],
            'owner_name' => ['nullable', 'string', 'max:150'],
            'owner_email' => ['nullable', 'email', 'max:190'],
        ]);

        $ownerEmail = $data['owner_email'] ?? null;
        unset($data['owner_email']);

        $tenant = DB::transaction(function () use ($data, $ownerEmail, $request) {
            $tenant = Tenant::create($data);

            Restaurant::create([
                'tenant_id' => $tenant->id,
                'name' => $tenant->name,
                'slug' => $tenant->slug.'-main',
                'email' => $tenant->email,
                'phone' => $tenant->phone,
                'is_active' => true,
            ]);

            if ($ownerEmail) {
                $owner = User::firstOrCreate(
                    ['email' => $ownerEmail],
                    [
                        'name' => $request->input('owner_name') ?: $ownerEmail,
                        'password' => Str::random(16),
                        'status' => 'active',
                    ],
                );

                $membership = TenantMembership::firstOrCreate(
                    ['tenant_id' => $tenant->id, 'user_id' => $owner->id],
                    ['status' => 'active', 'joined_at' => now()],
                );

                $ownerRole = Role::query()
                    ->whereNull('tenant_id')
                    ->where('slug', 'owner')
                    ->first();

                if ($ownerRole) {
                    $membership->roles()->syncWithoutDetaching([
                        $ownerRole->id => ['tenant_id' => $tenant->id],
                    ]);
                }
            }

            return $tenant;
        });

        AuditLogger::log(
            event: 'tenant.created',
            entityType: Tenant::class,
            entityId: (string) $tenant->id,
            after: $tenant->only(['name', 'slug', 'status', 'timezone', 'default_currency']),
            description: "Tenant {$tenant->name} created via platform",
        );

        return redirect()
            ->route('platform.tenants.edit', $tenant)
            ->with('status', "Tenant {$tenant->name} created.");
    }

    public function edit(Tenant $tenant): View
    {
        $this->authorize('update', $tenant);

        return view('platform.tenants.edit', ['tenant' => $tenant]);
    }

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        $this->authorize('update', $tenant);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'slug' => ['required', 'string', 'max:120', 'alpha_dash', Rule::unique('tenants', 'slug')->ignore($tenant->id)],
            'legal_name' => ['nullable', 'string', 'max:200'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'timezone' => ['required', 'string', 'max:64'],
            'default_currency' => ['required', 'string', 'size:3'],
            'status' => ['required', Rule::enum(TenantStatus::class)],
        ]);

        $before = $tenant->only(array_keys($data));

        $tenant->update($data);

        AuditLogger::log(
            event: 'tenant.updated',
            entityType: Tenant::class,
            entityId: (string) $tenant->id,
            before: $before,
            after: $tenant->refresh()->only(array_keys($data)),
            description: "Tenant {$tenant->name} updated via platform",
        );

        return back()->with('status', 'Tenant updated.');
    }

    public function destroy(Tenant $tenant): RedirectResponse
    {
        $this->authorize('delete', $tenant);

        $before = $tenant->only(['name', 'slug', 'status']);

        // Soft delete only — tenant data is retained for recovery (SS-SRS retention).
        $tenant->delete();

        AuditLogger::log(
            event: 'tenant.deleted',
            entityType: Tenant::class,
            entityId: (string) $tenant->id,
            before: $before,
            description: "Tenant {$tenant->name} soft-deleted via platform",
        );

        return redirect()
            ->route('platform.tenants.index')
            ->with('status', "Tenant {$tenant->name} deleted.");
    }
}
