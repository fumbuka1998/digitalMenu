@extends('layouts.platform')

@section('title', 'Platform Dashboard')
@section('page-title', 'Platform Dashboard')
@section('page-subtitle', 'Tenant overview and SaaS operations.')

@section('content')
    <div class="col-12">
        <div class="row g-4">
            <div class="col-md-3">
                <div class="card card-stat">
                    <div class="card-header">
                        <span class="stat-label">Total Tenants</span>
                        <i class="bi bi-buildings text-muted"></i>
                    </div>
                    <div class="stat-value">{{ $totalTenants }}</div>
                    <div class="trend-badge trend-up"><span>Registered restaurants</span></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card card-stat">
                    <div class="card-header">
                        <span class="stat-label">Active</span>
                        <i class="bi bi-check-circle text-success"></i>
                    </div>
                    <div class="stat-value">{{ $activeTenants }}</div>
                    <div class="trend-badge trend-up"><span>Operational tenants</span></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card card-stat">
                    <div class="card-header">
                        <span class="stat-label">Pending</span>
                        <i class="bi bi-hourglass-split text-warning"></i>
                    </div>
                    <div class="stat-value">{{ $pendingTenants }}</div>
                    <div class="trend-badge"><span>Awaiting onboarding</span></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card card-stat">
                    <div class="card-header">
                        <span class="stat-label">Suspended</span>
                        <i class="bi bi-pause-circle text-danger"></i>
                    </div>
                    <div class="stat-value">{{ $suspendedTenants }}</div>
                    <div class="trend-badge trend-down"><span>Access restricted</span></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Recent Tenants</h2>
                <a href="{{ route('platform.tenants.index') }}" class="btn btn-sm btn-outline-secondary">View all</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Slug</th>
                            <th>Status</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentTenants as $t)
                            <tr>
                                <td>
                                    @can('update', $t)
                                        <a href="{{ route('platform.tenants.edit', $t) }}">{{ $t->name }}</a>
                                    @else
                                        <span class="fw-semibold">{{ $t->name }}</span>
                                    @endcan
                                </td>
                                <td><code>{{ $t->slug }}</code></td>
                                <td>
                                    @php
                                        $badge = match ($t->status->value) {
                                            'active' => 'bg-success-subtle text-success',
                                            'pending' => 'bg-warning-subtle text-warning',
                                            'suspended' => 'bg-danger-subtle text-danger',
                                            default => 'bg-secondary-subtle text-secondary',
                                        };
                                    @endphp
                                    <span class="badge {{ $badge }}">{{ ucfirst($t->status->value) }}</span>
                                </td>
                                <td>{{ $t->created_at->diffForHumans() }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted">No tenants yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">
                <h2 class="card-title">Platform</h2>
            </div>
            <div class="d-flex flex-column gap-3">
                <div class="d-flex justify-content-between">
                    <span class="text-muted">Registered users</span>
                    <strong>{{ $totalUsers }}</strong>
                </div>
                <div class="d-flex justify-content-between">
                    <span class="text-muted">Tenants</span>
                    <strong>{{ $totalTenants }}</strong>
                </div>
                @can('create', App\Models\Tenant::class)
                    <a href="{{ route('platform.tenants.create') }}" class="btn btn-dark w-100 mt-2">
                        <i class="bi bi-plus-lg"></i> New Tenant
                    </a>
                @endcan
            </div>
        </div>
    </div>
@endsection
