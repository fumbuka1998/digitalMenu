@extends('layouts.restaurant')

@section('title', 'Subscription')
@section('page-title', 'Subscription')
@section('page-subtitle', 'Current plan, entitlements, and usage for this workspace.')

@section('content')
    <div class="col-12">
        @if (($outstandingInvoices ?? collect())->isNotEmpty())
            @php
                $balance = $outstandingInvoices->sum(fn ($i) => (float) $i->balance_due);
                $overdue = $outstandingInvoices->contains(fn ($i) => $i->status === \App\Enums\SubscriptionInvoiceStatus::Overdue);
            @endphp
            <div class="alert {{ $overdue ? 'alert-danger' : 'alert-warning' }} d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div>
                    <strong>{{ $overdue ? 'Overdue' : 'Outstanding' }} subscription invoice(s):</strong>
                    {{ $outstandingInvoices->count() }} invoice(s), balance {{ number_format($balance, 2) }} {{ $subscription?->currency ?? 'TZS' }}.
                    @if (! $overdue)
                        Please submit payment or ensure verification to keep service uninterrupted.
                    @else
                        Please settle outstanding balance to restore/maintain service access.
                    @endif
                </div>
                <a href="{{ '/'.$tenant->slug.'/subscription/invoices' }}" class="btn btn-sm {{ $overdue ? 'btn-danger' : 'btn-warning' }}">View invoices</a>
            </div>
        @endif

        <div class="row g-3">
            <div class="col-lg-5">
                <div class="card h-100">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <h2 class="card-title mb-0">Current Plan</h2>
                        <div class="d-flex gap-2">
                            @can('subscriptions.manage')
                                <a href="{{ route('subscription.change-plan', $tenant) }}" class="btn btn-outline-primary btn-sm">Change plan</a>
                            @endcan
                            <a href="{{ $tenant ? '/'.$tenant->slug.'/subscription/credit-notes' : '#' }}" class="btn btn-outline-secondary btn-sm">Credit notes</a>
                            <a href="{{ $tenant ? '/'.$tenant->slug.'/subscription/billing' : '#' }}" class="btn btn-outline-secondary btn-sm">
                                <i class="bi bi-receipt"></i> Billing History
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        @if (! $subscription)
                            <p class="text-muted mb-0">No subscription is assigned to this workspace yet. Contact the platform administrator to activate a plan.</p>
                        @else
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <div>
                                    <div class="h4 mb-0">{{ $plan?->name ?? 'Unknown plan' }}</div>
                                    <small class="text-muted">{{ $plan?->description }}</small>
                                </div>
                                <span class="badge {{ $subscription->status->badgeClass() }}">{{ $subscription->status->label() }}</span>
                            </div>

                            <dl class="row mb-0 small">
                                <dt class="col-6 text-muted">Billing cycle</dt>
                                <dd class="col-6">{{ ucfirst($subscription->billing_cycle->value) }}</dd>

                                <dt class="col-6 text-muted">Price</dt>
                                <dd class="col-6">{{ number_format((float) $subscription->price_amount, 2) }} {{ $subscription->currency }}</dd>

                                <dt class="col-6 text-muted">Period start</dt>
                                <dd class="col-6">{{ $subscription->current_period_starts_at?->format('M j, Y') ?? '—' }}</dd>

                                <dt class="col-6 text-muted">Period end</dt>
                                <dd class="col-6">{{ $subscription->current_period_ends_at?->format('M j, Y') ?? '—' }}</dd>

                                <dt class="col-6 text-muted">Trial ends</dt>
                                <dd class="col-6">{{ $subscription->trial_ends_at?->format('M j, Y') ?? '—' }}</dd>

                                <dt class="col-6 text-muted">Grace ends</dt>
                                <dd class="col-6">{{ $subscription->grace_ends_at?->format('M j, Y') ?? '—' }}</dd>

                                 <dt class="col-6 text-muted">Cancel at period end</dt>
                                 <dd class="col-6">{{ $subscription->cancel_at_period_end ? 'Yes' : 'No' }}</dd>

                                 <dt class="col-6 text-muted">Pending downgrade</dt>
                                 <dd class="col-6">
                                     @if ($pendingChange ?? null)
                                         {{ $pendingChange->toPlan?->name ?? 'Unknown plan' }} — effective
                                         {{ $pendingChange->effective_at?->format('M j, Y g:i A') ?? '—' }}
                                     @else
                                         None
                                     @endif
                                 </dd>

                                 <dt class="col-6 text-muted">Account credit</dt>

                                <dd class="col-6">{{ number_format((float) (($creditBalance['balance'] ?? 0)), 2) }} {{ $creditBalance['currency'] ?? $subscription->currency }}</dd>
                             </dl>

                             @if (($pendingChange ?? null))
                                 <div class="alert alert-info mt-3 mb-0">
                                     <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                         <div>
                                             <strong>Scheduled downgrade:</strong>
                                             {{ $pendingChange->toPlan?->name ?? 'Unknown plan' }}
                                             effective {{ $pendingChange->effective_at?->format('M j, Y g:i A') ?? '—' }}.
                                             <div class="small text-muted">Your current plan remains active until then. This is separate from cancellation.</div>
                                         </div>
                                         @can('subscriptions.manage')
                                             <form method="POST" action="{{ '/'.$tenant->slug.'/subscription/change-plan/cancel-downgrade' }}">
                                                 @csrf
                                                 <button type="submit" class="btn btn-sm btn-outline-info">Cancel scheduled downgrade</button>
                                             </form>
                                         @endcan
                                     </div>
                                 </div>
                             @endif
                         @endif
                     </div>
                 </div>
             </div>


            <div class="col-lg-7">
                <div class="card h-100">
                    <div class="card-header"><h2 class="card-title">Usage & Limits</h2></div>
                    <div class="table-responsive">
                        <table class="table mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th>Resource</th>
                                    <th class="text-end">Used</th>
                                    <th class="text-end">Limit</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $rows = [
                                        ['label' => 'Branches', 'used' => $usage['branches'], 'limit' => $plan?->featureValue('max_branches')],
                                        ['label' => 'Active staff', 'used' => $usage['staff'], 'limit' => $plan?->featureValue('max_staff')],
                                        ['label' => 'Menu items', 'used' => $usage['menu_items'], 'limit' => $plan?->featureValue('max_menu_items')],
                                    ];
                                @endphp
                                @foreach ($rows as $row)
                                    @php
                                        $limit = $row['limit'];
                                        $used = $row['used'];
                                        $over = is_numeric($limit) && $used >= (int) $limit;
                                    @endphp
                                    <tr>
                                        <td>{{ $row['label'] }}</td>
                                        <td class="text-end {{ $over ? 'text-danger fw-semibold' : '' }}">{{ $used }}</td>
                                        <td class="text-end">{{ is_numeric($limit) ? (int) $limit : '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <div class="card">
                    <div class="card-header"><h2 class="card-title">Plan Entitlements</h2></div>
                    <div class="table-responsive">
                        <table class="table mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th>Feature</th>
                                    <th>Value</th>
                                    <th>Description</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($features as $pf)
                                    @php
                                        $f = $pf->feature;
                                        $value = $plan?->featureValue($f?->code ?? '');
                                        if (is_bool($value)) {
                                            $display = $value ? 'Enabled' : 'Disabled';
                                        } elseif ($value === null) {
                                            $display = '—';
                                        } else {
                                            $display = (string) $value;
                                        }
                                    @endphp
                                    <tr>
                                        <td class="fw-semibold">{{ $f?->name ?? $f?->code }}</td>
                                        <td>
                                            @if (is_bool($value))
                                                <span class="badge {{ $value ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">{{ $display }}</span>
                                            @else
                                                {{ $display }}
                                            @endif
                                        </td>
                                        <td class="text-muted small">{{ $f?->description }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-muted">No plan entitlements available.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
