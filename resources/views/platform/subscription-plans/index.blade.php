@extends('layouts.platform')

@section('title', 'Subscription Plans')
@section('page-title', 'Subscription Plans')
@section('page-subtitle', 'Manage plan pricing, visibility, feature entitlements and versions.')

@section('page-header-actions')
    @can('viewAny', App\Models\Tenant::class)
        <a href="{{ route('platform.subscription-plans.create') }}" class="btn btn-dark">
            <i class="bi bi-plus-lg"></i> New Plan
        </a>
    @endcan
@endsection

@section('content')
    <div class="col-12">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        <div class="card">
            <div class="card-header"><h2 class="card-title">Plans</h2></div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Plan</th>
                            <th>Code</th>
                            <th>Monthly</th>
                            <th>Annual</th>
                            <th>Version</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($plans as $plan)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $plan->name }}</div>
                                    @if ($plan->description)
                                        <small class="text-muted">{{ Str::limit($plan->description, 80) }}</small>
                                    @endif
                                </td>
                                <td><code>{{ $plan->code }}</code></td>
                                <td>{{ number_format((float) $plan->monthly_price, 2) }} {{ $plan->currency }}</td>
                                <td>{{ $plan->annual_price !== null ? number_format((float) $plan->annual_price, 2).' '.$plan->currency : '—' }}</td>
                                <td>v{{ $plan->currentVersion?->version_number ?? '—' }}</td>
                                <td>
                                    <span class="badge {{ $plan->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                        {{ $plan->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                    @unless ($plan->is_public)
                                        <span class="badge bg-warning-subtle text-warning">Private</span>
                                    @endunless
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('platform.subscription-plans.edit', $plan) }}" class="btn btn-sm btn-outline-dark">Edit</a>
                                    @can('viewAny', App\Models\Tenant::class)
                                        <form action="{{ route('platform.subscription-plans.toggle-active', $plan) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-secondary">
                                                {{ $plan->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">No plans yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer">{{ $plans->links() }}</div>
        </div>
    </div>
@endsection
