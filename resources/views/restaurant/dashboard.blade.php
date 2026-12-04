@extends('layouts.restaurant')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')
@section('page-subtitle', $tenant->name.' — overview.')

@section('content')
    <div class="col-12">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        <div class="row g-4">
            @if (isset($branchCount))
                <div class="col-md-4">
                    <div class="card card-stat">
                        <div class="card-header">
                            <span class="stat-label">Branches</span>
                            <i class="bi bi-geo-alt text-muted"></i>
                        </div>
                        <div class="stat-value">{{ $branchCount }}</div>
                        <a href="/{{ $tenant->slug }}/branches" class="alert-green-link">
                            <span>{{ isset($permissionSet['branches.manage']) ? 'Manage branches' : 'View branches' }}</span><i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            @endif

            @if (isset($memberCount))
                <div class="col-md-4">
                    <div class="card card-stat">
                        <div class="card-header">
                            <span class="stat-label">Team Members</span>
                            <i class="bi bi-people text-muted"></i>
                        </div>
                        <div class="stat-value">{{ $memberCount }}</div>
                        <a href="/{{ $tenant->slug }}/staff" class="alert-green-link">
                            <span>{{ isset($permissionSet['staff.manage']) ? 'Manage staff' : 'View staff' }}</span><i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            @endif

            <div class="col-md-4">
                <div class="card card-stat">
                    <div class="card-header">
                        <span class="stat-label">Your Roles</span>
                        <i class="bi bi-shield-check text-muted"></i>
                    </div>
                    <div class="d-flex flex-wrap gap-2 mt-2">
                        @forelse ($roles as $role)
                            <span class="badge bg-dark">{{ $role->name }}</span>
                        @empty
                            <span class="text-muted">No roles assigned</span>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if ($quickActions->isNotEmpty())
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Quick actions</h2>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    @foreach ($quickActions as $action)
                        <a href="{{ route($action['route'], ['tenant' => $tenant->slug]) }}"
                           class="btn btn-outline-dark btn-sm">
                            <i class="{{ $action['icon'] }}"></i> {{ $action['label'] }}
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Welcome to {{ $tenant->name }}</h2>
            </div>
            <p class="text-muted mb-2">
                Phase 1 foundation is live: tenancy, roles, branches and staff management.
            </p>
            <p class="text-muted small mb-0">
                @if ($restaurant && isset($permissionSet['settings.view']))
                    Restaurant profile: <strong>{{ $restaurant->name }}</strong>
                    · slug <code>{{ $restaurant->slug }}</code>
                    ·
                @endif
                Timezone {{ $tenant->timezone }} · Currency {{ $tenant->default_currency }}
            </p>
        </div>
    </div>

    @if (isset($permissionSet['subscriptions.view']) && (($subscription && $subscription->status && $subscription->status->value !== 'active') || ($billingNotifications ?? collect())->isNotEmpty()))
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h2 class="card-title mb-0">Billing & Subscription Alerts</h2>
                <a href="{{ '/'.$tenant->slug.'/subscription' }}" class="btn btn-outline-secondary btn-sm">Subscription</a>
            </div>
            <div class="card-body">
                @if ($subscription && $subscription->status && $subscription->status->value !== 'active')
                    <div class="alert alert-{{ $subscription->status->allowsService() ? 'warning' : 'danger' }} mb-3">
                        Subscription status: <strong>{{ $subscription->status->label() }}</strong>.
                        @if (! $subscription->status->allowsService())
                            Service access may be restricted until billing is resolved.
                        @else
                            Action may be required to keep service uninterrupted.
                        @endif
                        <a href="{{ '/'.$tenant->slug.'/subscription/invoices' }}" class="alert-link ms-1">View invoices</a>
                    </div>
                @endif

                @if (($billingNotifications ?? collect())->isNotEmpty())
                    <div class="list-group list-group-flush">
                        @foreach ($billingNotifications as $n)
                            @php($data = $n->data ?? [])
                            <div class="list-group-item px-0 d-flex justify-content-between align-items-start gap-2">
                                <div>
                                    <div class="fw-semibold small">{{ $data['title'] ?? 'Notification' }}</div>
                                    <div class="text-muted small">{{ $data['message'] ?? '' }}</div>
                                </div>
                                <form method="POST" action="{{ '/'.$tenant->slug.'/notifications/'.$n->id.'/read' }}">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-dark">Open</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-2">
                        <a href="{{ '/'.$tenant->slug.'/notifications' }}" class="small">View all notifications</a>
                    </div>
                @else
                    <p class="text-muted mb-0 small">No unread billing notifications.</p>
                @endif
            </div>
        </div>
    </div>
    @endif
@endsection
