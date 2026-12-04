<?php

namespace App\Http\Controllers\Platform;

use App\Enums\TenantStatus;
use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\TenantScope;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        // Platform-wide reads opt out of the fail-closed tenant scope
        // inside audited platform actions only.
        $tenants = Tenant::withoutGlobalScope(TenantScope::class)
            ->get(['id', 'public_id', 'name', 'slug', 'status', 'created_at']);

        return view('platform.dashboard', [
            'totalTenants' => $tenants->count(),
            'activeTenants' => $tenants->where('status', TenantStatus::Active)->count(),
            'pendingTenants' => $tenants->where('status', TenantStatus::Pending)->count(),
            'suspendedTenants' => $tenants->where('status', TenantStatus::Suspended)->count(),
            'totalUsers' => User::count(),
            'recentTenants' => $tenants->sortByDesc('created_at')->take(5)->values(),
        ]);
    }
}
