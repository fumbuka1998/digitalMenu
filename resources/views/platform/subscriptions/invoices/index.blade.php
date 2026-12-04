@extends('layouts.platform')

@section('title', 'Subscription Invoices')
@section('page-title', 'Subscription Invoices')
@section('page-subtitle', 'All tenant subscription invoices.')

@section('content')
    <div class="col-12">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h2 class="card-title mb-0">Invoices</h2>
                <a href="{{ route('platform.subscriptions.index') }}" class="btn btn-outline-secondary btn-sm">Back to subscriptions</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Invoice #</th>
                            <th>Tenant</th>
                            <th>Plan</th>
                            <th>Status</th>
                            <th class="text-end">Total</th>
                            <th class="text-end">Balance</th>
                            <th>Issued</th>
                            <th>Due</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($invoices as $invoice)
                            <tr>
                                <td class="fw-semibold">
                                    <a href="{{ route('platform.subscriptions.invoices.show', [$invoice->tenant, $invoice]) }}">{{ $invoice->invoice_number }}</a>
                                </td>
                                <td>{{ $invoice->tenant?->name ?? '—' }}</td>
                                <td>{{ $invoice->subscription?->plan?->name ?? '—' }}</td>
                                <td><span class="badge {{ $invoice->status->badgeClass() }}">{{ $invoice->status->label() }}</span></td>
                                <td class="text-end">{{ number_format((float) $invoice->total, 2) }} {{ $invoice->currency }}</td>
                                <td class="text-end">{{ number_format((float) $invoice->balance_due, 2) }} {{ $invoice->currency }}</td>
                                <td>{{ $invoice->issue_date?->format('M j, Y') ?? '—' }}</td>
                                <td>{{ $invoice->due_date?->format('M j, Y') ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-muted">No invoices found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if (method_exists($invoices, 'links'))
                <div class="card-footer">{{ $invoices->links() }}</div>
            @endif
        </div>
    </div>
@endsection
