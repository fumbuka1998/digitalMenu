@extends('layouts.restaurant')

@section('title', 'Change Plan')
@section('page-title', 'Change Plan')
@section('page-subtitle', 'Upgrades apply immediately with a prorated invoice; downgrades take effect at renewal.')

@section('content')
    <div class="col-12">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        @if (($pendingChange ?? null))
            <div class="alert alert-info d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div>
                    <strong>Scheduled downgrade:</strong>
                    {{ $pendingChange->toPlan?->name ?? 'Unknown plan' }}
                    effective {{ $pendingChange->effective_at?->format('M j, Y g:i A') ?? '—' }}.
                    <span class="d-block small text-muted">This is separate from cancellation; your current plan stays active until then.</span>
                </div>
                <form method="POST" action="{{ '/'.$tenant->slug.'/subscription/change-plan/cancel-downgrade' }}">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-info">Cancel scheduled downgrade</button>
                </form>
            </div>
        @endif

        <div class="card">
            <div class="card-header"><h2 class="card-title">Available Plans</h2></div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr><th>Plan</th><th>Price</th><th>Limits</th><th class="text-end">Action</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($plans as $plan)
                            @php
                                $isCurrent = $current && $current->plan_id === $plan->id;
                                $isUpgrade = $current && (float) $plan->monthly_price > (float) $current->price_amount;
                            @endphp
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $plan->name }} @if ($isCurrent)<span class="badge bg-primary-subtle text-primary">Current</span>@endif</div>
                                    <small class="text-muted">{{ $plan->description }}</small>
                                </td>
                                <td>
                                    {{ number_format((float) $plan->monthly_price, 2) }} {{ $plan->currency }}/mo
                                    @if ($plan->annual_price !== null)
                                        <br><small class="text-muted">{{ number_format((float) $plan->annual_price, 2) }} /yr</small>
                                    @endif
                                </td>
                                <td>
                                    <small class="text-muted">
                                        {{ $plan->featureValue('max_branches', '—') }} branches ·
                                        {{ $plan->featureValue('max_staff', '—') }} staff ·
                                        {{ $plan->featureValue('max_menu_items', '—') }} items
                                    </small>
                                </td>
                                <td class="text-end">
                                    @if ($isCurrent)
                                        <span class="text-muted">—</span>
                                    @elseif ($isUpgrade || ! $current)
                                        <form method="POST" action="{{ route('subscription.change-plan.upgrade', $tenant) }}">
                                            @csrf
                                            <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                                            <button type="submit" class="btn btn-sm btn-dark"
                                                    onclick="return confirm('Upgrade to {{ $plan->name }}? A prorated invoice will be issued.')">
                                                Upgrade
                                            </button>
                                        </form>
                                    @elseif (($pendingChange ?? null))
                                        <span class="text-muted small">Downgrade already scheduled</span>
                                    @else
                                        <form method="POST" action="{{ route('subscription.change-plan.downgrade', $tenant) }}">
                                            @csrf
                                            <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                                            <button type="submit" class="btn btn-sm btn-outline-secondary"
                                                    onclick="return confirm('Schedule downgrade to {{ $plan->name }} at the end of the current period?')">
                                                Schedule Downgrade
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">No plans available.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
