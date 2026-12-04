@extends('layouts.restaurant')

@section('title', 'Billing History')
@section('page-title', 'Billing History')
@section('page-subtitle', 'Subscription payment transactions for this workspace.')

@section('content')
    <div class="col-12">
        @if (($outstandingInvoices ?? collect())->isNotEmpty())
            @php
                $balance = $outstandingInvoices->sum(fn ($i) => (float) $i->balance_due);
                $overdue = $outstandingInvoices->contains(fn ($i) => $i->status === \App\Enums\SubscriptionInvoiceStatus::Overdue);
            @endphp
            <div class="alert {{ $overdue ? 'alert-danger' : 'alert-warning' }} d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                <div>
                    <strong>Outstanding balance:</strong> {{ number_format($balance, 2) }} {{ $subscription?->currency ?? 'TZS' }} across {{ $outstandingInvoices->count() }} invoice(s).
                </div>
                <a href="{{ '/'.$tenant->slug.'/subscription/invoices' }}" class="btn btn-sm {{ $overdue ? 'btn-danger' : 'btn-warning' }}">Manage invoices</a>
            </div>
        @endif

        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card h-100">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <h2 class="card-title mb-0">Billing History</h2>
                        <div class="d-flex gap-2">
                            <a href="{{ $tenant ? '/'.$tenant->slug.'/subscription/invoices' : '#' }}" class="btn btn-outline-dark btn-sm">Invoices</a>
                            <a href="{{ $tenant ? '/'.$tenant->slug.'/subscription/credit-notes' : '#' }}" class="btn btn-outline-dark btn-sm">Credit notes</a>
                            <a href="{{ $tenant ? '/'.$tenant->slug.'/subscription' : '#' }}" class="btn btn-outline-secondary btn-sm">
                                <i class="bi bi-arrow-left"></i> Back to Subscription
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        @if (! $subscription)
                            <div class="alert alert-info">
                                No active subscription found. Billing history will appear once a plan is assigned.
                            </div>
                        @elseif ($transactions->isEmpty())
                            <div class="alert alert-info">
                                No billing transactions recorded yet.
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table mb-0 align-middle">
                                    <thead>
                                        <tr>
                                            <th>Transaction #</th>
                                            <th class="text-end">Type</th>
                                            <th class="text-end">Amount</th>
                                            <th class="text-end">Status</th>
                                            <th class="text-end">Date</th>
                                            <th>Invoice</th>
                                            <th>Reference</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($transactions as $txn)
                                            <tr>
                                                <td class="fw-semibold">{{ $txn->transaction_number }}</td>
                                                <td class="text-end">
                                                    <span class="badge bg-{{ $txn->transaction_type->value === 'charge' ? 'primary' : ($txn->transaction_type->value === 'renewal' ? 'info' : ($txn->transaction_type->value === 'refund' ? 'success' : 'secondary')) }}">{{ ucfirst($txn->transaction_type->value) }}</span>
                                                </td>
                                                <td class="text-end">{{ number_format((float) $txn->amount, 2) }} {{ $txn->currency }}</td>
                                                <td class="text-end">
                                                    <span class="badge {{ $txn->status->badgeClass() }}">{{ $txn->status->label() }}</span>
                                                </td>
                                                <td class="text-end">{{ $txn->paid_at?->format('M j, Y') ?? $txn->created_at->format('M j, Y') }}</td>
                                                <td class="small">{{ $txn->metadata['invoice_number'] ?? '—' }}</td>
                                                <td class="text-muted small">{{ $txn->provider_reference ?? '—' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card mb-3">
                    <div class="card-header"><h2 class="card-title">Account Credit</h2></div>
                    <div class="card-body">
                        <div class="h4 mb-1">{{ number_format((float) (($creditBalance['balance'] ?? 0)), 2) }} {{ $creditBalance['currency'] ?? ($subscription?->currency ?? 'TZS') }}</div>
                        <p class="text-muted small mb-0">Available balance can be applied to outstanding invoices from invoice details.</p>
                    </div>
                </div>
                <div class="card h-100">
                    <div class="card-header"><h2 class="card-title">Summary</h2></div>
                    <div class="card-body">
                        @php
                            $succeeded = $transactions->filter(fn ($t) => $t->status === \App\Enums\SubscriptionTransactionStatus::Succeeded);
                            $totalCharged = $succeeded->filter(fn ($t) => in_array($t->transaction_type, [\App\Enums\SubscriptionTransactionType::Charge, \App\Enums\SubscriptionTransactionType::Renewal], true))->sum(fn ($t) => (float) $t->amount);
                            $totalRefunded = $succeeded->filter(fn ($t) => $t->transaction_type === \App\Enums\SubscriptionTransactionType::Refund)->sum(fn ($t) => (float) $t->amount);
                            $pending = $transactions->filter(fn ($t) => $t->status === \App\Enums\SubscriptionTransactionStatus::Pending)->count();
                            $failed = $transactions->filter(fn ($t) => $t->status === \App\Enums\SubscriptionTransactionStatus::Failed)->count();
                        @endphp
                        <dl class="row mb-0 small">
                            <dt class="col-6 text-muted">Total charged</dt>
                            <dd class="col-6">{{ number_format($totalCharged, 2) }} {{ $subscription?->currency ?? 'TZS' }}</dd>

                            <dt class="col-6 text-muted">Total refunded</dt>
                            <dd class="col-6">{{ number_format($totalRefunded, 2) }} {{ $subscription?->currency ?? 'TZS' }}</dd>

                            <dt class="col-6 text-muted">Pending</dt>
                            <dd class="col-6">{{ $pending }}</dd>

                            <dt class="col-6 text-muted">Failed</dt>
                            <dd class="col-6">{{ $failed }}</dd>
                        </dl>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <div class="card">
                    <div class="card-header"><h2 class="card-title mb-0">Credit Ledger</h2></div>
                    <div class="table-responsive">
                        <table class="table mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Type</th>
                                    <th class="text-end">Amount</th>
                                    <th class="text-end">Balance after</th>
                                    <th>Description</th>
                                    <th>Invoice</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse (($ledgerEntries ?? collect()) as $entry)
                                    <tr>
                                        <td>{{ $entry->created_at?->format('M j, Y H:i') ?? '—' }}</td>
                                        <td><span class="badge bg-light text-dark border">{{ str_replace('_', ' ', $entry->entry_type) }}</span></td>
                                        <td class="text-end {{ (float) $entry->amount >= 0 ? 'text-success' : 'text-danger' }}">{{ (float) $entry->amount >= 0 ? '+' : '' }}{{ number_format((float) $entry->amount, 2) }} {{ $entry->currency }}</td>
                                        <td class="text-end">{{ number_format((float) $entry->balance_after, 2) }} {{ $entry->currency }}</td>
                                        <td class="small">{{ $entry->description ?: '—' }}</td>
                                        <td class="small">{{ $entry->metadata['invoice_number'] ?? ($entry->invoice?->invoice_number ?? '—') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-muted">No credit ledger entries yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
