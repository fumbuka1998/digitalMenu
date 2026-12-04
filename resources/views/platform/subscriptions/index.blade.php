@extends('layouts.platform')

@section('title', 'Subscriptions')
@section('page-title', 'Subscriptions')
@section('page-subtitle', 'Assign plans and manage tenant subscription status.')

@section('content')
    <div class="col-12">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="card mb-3">
            <div class="card-header"><h2 class="card-title">Assign / Update Subscription</h2></div>
            <div class="card-body">
                <form method="POST" action="{{ route('platform.subscriptions.store') }}" class="row g-3">
                    @csrf
                    <div class="col-md-4">
                        <label class="form-label">Tenant</label>
                        <select name="tenant_id" class="form-select" required>
                            <option value="">Select tenant</option>
                            @foreach ($tenants as $tenant)
                                <option value="{{ $tenant->id }}" @selected(old('tenant_id') == $tenant->id)>{{ $tenant->name }} ({{ $tenant->slug }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Plan</label>
                        <select name="plan_id" class="form-select" required>
                            @foreach ($plans as $plan)
                                <option value="{{ $plan->id }}" @selected(old('plan_id') == $plan->id)>
                                    {{ $plan->name }} — {{ number_format((float) $plan->monthly_price, 0) }} {{ $plan->currency }}/mo
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select" required>
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}" @selected(old('status', 'active') === $status->value)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Billing cycle</label>
                        <select name="billing_cycle" class="form-select" required>
                            @foreach ($cycles as $cycle)
                                <option value="{{ $cycle->value }}" @selected(old('billing_cycle', 'monthly') === $cycle->value)>{{ ucfirst($cycle->value) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Period start</label>
                        <input type="date" name="current_period_starts_at" class="form-control" value="{{ old('current_period_starts_at', now()->toDateString()) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Period end</label>
                        <input type="date" name="current_period_ends_at" class="form-control" value="{{ old('current_period_ends_at') }}">
                        <small class="text-muted">Leave blank to auto-calculate.</small>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Trial ends</label>
                        <input type="date" name="trial_ends_at" class="form-control" value="{{ old('trial_ends_at') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Grace ends</label>
                        <input type="date" name="grace_ends_at" class="form-control" value="{{ old('grace_ends_at') }}">
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" value="1" id="cancel_at_period_end" name="cancel_at_period_end" @checked(old('cancel_at_period_end'))>
                            <label class="form-check-label" for="cancel_at_period_end">Cancel at period end</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-dark">Save Subscription</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2 class="card-title">Tenant Subscriptions</h2></div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Tenant</th>
                            <th>Plan</th>
                            <th>Status</th>
                            <th>Cycle</th>
                            <th>Price</th>
                            <th>Period end</th>
                            <th>Pending downgrade</th>
                            <th>Limits</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tenants as $tenant)
                            @php $sub = $tenant->current_subscription; @endphp
                            <tr>
                                <td>
                                    <div class="fw-semibold">
                                        <a href="{{ route('platform.subscriptions.show', $tenant) }}">{{ $tenant->name }}</a>
                                    </div>
                                    <small class="text-muted"><code>{{ $tenant->slug }}</code></small>
                                </td>
                                <td>{{ $sub?->plan?->name ?? '—' }}</td>
                                <td>
                                    @if ($sub)
                                        <span class="badge {{ $sub->status->badgeClass() }}">{{ $sub->status->label() }}</span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary">None</span>
                                    @endif
                                </td>
                                <td>{{ $sub ? ucfirst($sub->billing_cycle->value) : '—' }}</td>
                                <td>{{ $sub ? number_format((float) $sub->price_amount, 2).' '.$sub->currency : '—' }}</td>
                                <td>{{ $sub?->current_period_ends_at?->format('M j, Y') ?? '—' }}</td>
                                <td>
                                    @php $pendingChange = $tenant->pending_subscription_change; @endphp
                                    @if ($pendingChange)
                                        <div class="small fw-semibold">{{ $pendingChange->toPlan?->name ?? 'Unknown plan' }}</div>
                                        <small class="text-muted">{{ $pendingChange->effective_at?->format('M j, Y g:i A') ?? '—' }}</small>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>
                                    @if ($sub?->plan)
                                        <small class="text-muted">
                                            B: {{ $sub->plan->featureValue('max_branches', '—') }} ·
                                            S: {{ $sub->plan->featureValue('max_staff', '—') }} ·
                                            M: {{ $sub->plan->featureValue('max_menu_items', '—') }}
                                        </small>
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-muted">No tenants found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
