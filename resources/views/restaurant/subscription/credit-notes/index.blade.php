@extends('layouts.restaurant')

@section('title', 'Credit Notes')
@section('page-title', 'Credit Notes')
@section('page-subtitle', 'Credit notes issued for this workspace.')

@section('content')
    <div class="col-12">
        <div class="mb-3 d-flex gap-2">
            <a href="{{ '/'.$tenant->slug.'/subscription/invoices' }}" class="btn btn-outline-secondary btn-sm">Invoices</a>
            <a href="{{ '/'.$tenant->slug.'/subscription/billing' }}" class="btn btn-outline-secondary btn-sm">Billing history</a>
        </div>

        <div class="card">
            <div class="card-header"><h2 class="card-title mb-0">Credit Notes</h2></div>
            <div class="table-responsive">
                <table class="table mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Credit Note #</th>
                            <th>Invoice</th>
                            <th>Status</th>
                            <th class="text-end">Amount</th>
                            <th>Issued</th>
                            <th>Reason</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($creditNotes as $creditNote)
                            <tr>
                                <td class="fw-semibold">{{ $creditNote->credit_note_number }}</td>
                                <td>{{ $creditNote->invoice?->invoice_number ?? '—' }}</td>
                                <td><span class="badge {{ $creditNote->status->badgeClass() }}">{{ $creditNote->status->label() }}</span></td>
                                <td class="text-end">{{ number_format((float) $creditNote->total, 2) }} {{ $creditNote->currency }}</td>
                                <td>{{ $creditNote->issue_date?->format('M j, Y') ?? '—' }}</td>
                                <td class="small">{{ $creditNote->reason ?: '—' }}</td>
                                <td class="text-end"><a href="{{ '/'.$tenant->slug.'/subscription/credit-notes/'.$creditNote->public_id }}" class="btn btn-sm btn-outline-dark">View</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-muted">No credit notes available.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
