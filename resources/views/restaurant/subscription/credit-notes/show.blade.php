@extends('layouts.restaurant')

@section('title', 'Credit Note '.$creditNote->credit_note_number)
@section('page-title', 'Credit Note '.$creditNote->credit_note_number)
@section('page-subtitle', 'Subscription credit note details.')

@section('content')
    <div class="col-12">
        <div class="mb-3 d-flex gap-2">
            <a href="{{ '/'.$tenant->slug.'/subscription/credit-notes' }}" class="btn btn-outline-secondary btn-sm">&larr; All credit notes</a>
            @if ($creditNote->invoice)
                <a href="{{ '/'.$tenant->slug.'/subscription/invoices/'.$creditNote->invoice->public_id }}" class="btn btn-outline-secondary btn-sm">Invoice {{ $creditNote->invoice->invoice_number }}</a>
            @endif
            <a href="{{ '/'.$tenant->slug.'/subscription/credit-notes/'.$creditNote->public_id.'/print' }}" target="_blank" class="btn btn-outline-primary btn-sm">Print</a>
            <a href="{{ '/'.$tenant->slug.'/subscription/credit-notes/'.$creditNote->public_id.'/download' }}" class="btn btn-outline-secondary btn-sm">Download</a>
        </div>

        <div class="card mb-4">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h2 class="card-title mb-0">Credit Note Details</h2>
                <span class="badge {{ $creditNote->status->badgeClass() }}">{{ $creditNote->status->label() }}</span>
            </div>
            <div class="card-body">
                <dl class="row small mb-0">
                    <dt class="col-sm-3 text-muted">Credit note #</dt>
                    <dd class="col-sm-9 fw-semibold">{{ $creditNote->credit_note_number }}</dd>
                    <dt class="col-sm-3 text-muted">Invoice</dt>
                    <dd class="col-sm-9">{{ $creditNote->invoice?->invoice_number ?? '—' }}</dd>
                    <dt class="col-sm-3 text-muted">Plan</dt>
                    <dd class="col-sm-9">{{ $creditNote->subscription?->plan?->name ?? '—' }}</dd>
                    <dt class="col-sm-3 text-muted">Issue date</dt>
                    <dd class="col-sm-9">{{ $creditNote->issue_date?->format('M j, Y') ?? '—' }}</dd>
                    <dt class="col-sm-3 text-muted">Amount</dt>
                    <dd class="col-sm-9 fw-semibold">{{ number_format((float) $creditNote->total, 2) }} {{ $creditNote->currency }}</dd>
                    <dt class="col-sm-3 text-muted">Reason</dt>
                    <dd class="col-sm-9">{{ $creditNote->reason ?: '—' }}</dd>
                    <dt class="col-sm-3 text-muted">Notes</dt>
                    <dd class="col-sm-9">{{ $creditNote->notes ?: '—' }}</dd>
                </dl>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title mb-0">Credited Items (Snapshot)</h2>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-vcenter mb-0">
                        <thead><tr><th>Description</th><th>Type</th><th class="text-end">Amount</th></tr></thead>
                        <tbody>
                            @forelse ($creditNote->items as $item)
                                <tr>
                                    <td>{{ $item->description }}</td>
                                    <td class="text-muted small">{{ $item->item_type ?: '—' }}</td>
                                    <td class="text-end fw-semibold">{{ number_format((float) $item->line_total, 2) }} {{ $creditNote->currency }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted p-4">No credited item snapshot.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
