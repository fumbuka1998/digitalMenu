@extends('layouts.restaurant')

@section('title', 'Subscription Invoices')
@section('page-title', 'Subscription Invoices')
@section('page-subtitle', 'Invoices issued for this workspace subscription.')

@section('content')
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h2 class="card-title mb-0">Invoices</h2>
                <div class="d-flex gap-2">
                    <a href="{{ $tenant ? '/'.$tenant->slug.'/subscription/billing' : '#' }}" class="btn btn-outline-secondary btn-sm">Billing history</a>
                    <a href="{{ $tenant ? '/'.$tenant->slug.'/subscription/credit-notes' : '#' }}" class="btn btn-outline-secondary btn-sm">Credit notes</a>
                    <a href="{{ $tenant ? '/'.$tenant->slug.'/subscription' : '#' }}" class="btn btn-outline-secondary btn-sm">Subscription</a>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Invoice #</th>
                            <th>Plan</th>
                            <th>Status</th>
                            <th class="text-end">Total</th>
                            <th class="text-end">Balance</th>
                            <th>Issued</th>
                            <th>Due</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($invoices as $invoice)
                            <tr>
                                <td class="fw-semibold">{{ $invoice->invoice_number }}</td>
                                <td>{{ $invoice->subscription?->plan?->name ?? '—' }}</td>
                                <td><span class="badge {{ $invoice->status->badgeClass() }}">{{ $invoice->status->label() }}</span></td>
                                <td class="text-end">{{ number_format((float) $invoice->total, 2) }} {{ $invoice->currency }}</td>
                                <td class="text-end">{{ number_format((float) $invoice->balance_due, 2) }} {{ $invoice->currency }}</td>
                                <td>{{ $invoice->issue_date?->format('M j, Y') ?? '—' }}</td>
                                <td>{{ $invoice->due_date?->format('M j, Y') ?? '—' }}</td>
                                <td class="text-end"><a href="{{ '/'.$tenant->slug.'/subscription/invoices/'.$invoice->public_id }}" class="btn btn-sm btn-outline-dark">View</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-muted">No invoices available yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
