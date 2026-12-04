@extends('layouts.platform')

@section('title', 'Tenants')
@section('page-title', 'Tenants')
@section('page-subtitle', 'All restaurants on the TamuTap platform.')

@section('page-header-actions')
    @can('create', App\Models\Tenant::class)
        <a href="{{ route('platform.tenants.create') }}" class="btn btn-dark">
            <i class="bi bi-plus-lg"></i> New Tenant
        </a>
    @endcan
@endsection

@section('content')
    <div class="col-12">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">All Tenants</h2>
                <div class="d-flex gap-2">
                    @foreach (['' => 'All', 'active' => 'Active', 'pending' => 'Pending', 'suspended' => 'Suspended'] as $value => $label)
                        <a href="{{ route('platform.tenants.index', array_filter(['status' => $value])) }}"
                           class="btn btn-sm {{ ($status ?? '') === $value ? 'btn-dark' : 'btn-outline-secondary' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Tenant</th>
                            <th>Status</th>
                            <th>Restaurants</th>
                            <th>Members</th>
                            <th>Created</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tenants as $tenant)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $tenant->name }}</div>
                                    <small class="text-muted"><code>{{ $tenant->slug }}</code></small>
                                </td>
                                <td>
                                    @php
                                        $badge = match ($tenant->status->value) {
                                            'active' => 'bg-success-subtle text-success',
                                            'pending' => 'bg-warning-subtle text-warning',
                                            'suspended' => 'bg-danger-subtle text-danger',
                                            default => 'bg-secondary-subtle text-secondary',
                                        };
                                    @endphp
                                    <span class="badge {{ $badge }}">{{ ucfirst($tenant->status->value) }}</span>
                                </td>
                                <td>{{ $tenant->restaurants_count }}</td>
                                <td>{{ $tenant->memberships_count }}</td>
                                <td>{{ $tenant->created_at->format('M j, Y') }}</td>
                                <td class="text-end">
                                    @can('update', $tenant)
                                        <a href="{{ route('platform.tenants.edit', $tenant) }}"
                                           class="btn btn-sm btn-outline-dark">Edit</a>
                                    @endcan
                                    @can('delete', $tenant)
                                        <form action="{{ route('platform.tenants.destroy', $tenant) }}"
                                              method="POST" class="d-inline"
                                              onsubmit="return confirm('Soft-delete this tenant?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-muted">No tenants found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="card-footer">
                {{ $tenants->links() }}
            </div>
        </div>
    </div>
@endsection
