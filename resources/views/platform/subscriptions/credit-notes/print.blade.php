@extends('layouts.base')

@section('title', 'Credit Note '.$creditNote->credit_note_number)

@push('styles')
<style>
    .invoice-wrap { max-width: 860px; margin: 24px auto; }
    .invoice { background: #fff; color: #111; padding: 32px; border: 1px solid #e5e7eb; }
    .invoice h1 { font-size: 28px; margin: 0; }
    .invoice .meta { font-size: 14px; color: #444; }
    .invoice table { width: 100%; border-collapse: collapse; }
    .invoice th, .invoice td { padding: 10px 8px; border-bottom: 1px solid #eee; vertical-align: top; }
    .invoice th { text-align: left; font-size: 13px; text-transform: uppercase; letter-spacing: .04em; color: #555; background: #fafafa; }
    .invoice .right { text-align: right; }
    .invoice .note-box { margin-top: 24px; padding: 12px 14px; background: #f8fafc; border: 1px solid #e5e7eb; border-radius: 8px; font-size: 13px; }
    @media print { body { background: #fff; } .no-print { display: none !important; } .invoice-wrap { margin: 0; max-width: 100%; } .invoice { border: none; padding: 0; } @page { margin: 12mm; } }
</style>
@endpush

@section('body-class', 'bg-light')
@section('app')
<div class="invoice-wrap">
    <div class="no-print d-flex justify-content-between align-items-center mb-3">
        <a href="{{ route('platform.subscriptions.credit-notes.show', [$tenant, $creditNote]) }}" class="btn btn-sm btn-outline-secondary">Back</a>
        <button onclick="window.print()" class="btn btn-sm btn-primary">Print</button>
    </div>

    <div class="invoice">
        <div class="d-flex justify-content-between align-items-start mb-4">
            <div>
                <h1>Credit Note</h1>
                <div class="meta mt-1"><strong>{{ $creditNote->credit_note_number }}</strong></div>
                <div class="meta">Status: {{ $creditNote->status->label() }}</div>
            </div>
            <div class="text-end meta">
                <div class="fw-semibold">{{ config('app.name') }}</div>
                <div>Subscription Billing</div>
                <div class="mt-2"><strong>Issued:</strong> {{ $creditNote->issue_date?->format('M j, Y') ?? '—' }}</div>
            </div>
        </div>

        <div class="row mb-4 meta">
            <div class="col-6">
                <div class="text-uppercase text-muted small mb-1">Bill To</div>
                <div class="fw-semibold">{{ $tenant->name }}</div>
                @if($tenant->legal_name)<div>{{ $tenant->legal_name }}</div>@endif
                @if($tenant->email)<div>{{ $tenant->email }}</div>@endif
            </div>
            <div class="col-6 text-end">
                <div class="text-uppercase text-muted small mb-1">Reference</div>
                <div><strong>Invoice:</strong> {{ $creditNote->invoice?->invoice_number ?? '—' }}</div>
                <div><strong>Plan:</strong> {{ $creditNote->subscription?->plan?->name ?? '—' }}</div>
            </div>
        </div>

        <table class="mb-3">
            <thead><tr><th>Description</th><th>Type</th><th class="right" style="width:180px;">Amount</th></tr></thead>
            <tbody>
                @forelse ($creditNote->items as $item)
                    <tr>
                        <td>{{ $item->description }}</td>
                        <td>{{ $item->item_type ?: '—' }}</td>
                        <td class="right">{{ number_format((float) $item->line_total, 2) }} {{ $creditNote->currency }}</td>
                    </tr>
                @empty
                    <tr>
                        <td>
                            Credit applied to invoice {{ $creditNote->invoice?->invoice_number ?? '—' }}
                            @if($creditNote->reason)<div class="text-muted small mt-1">Reason: {{ $creditNote->reason }}</div>@endif
                        </td>
                        <td>credit</td>
                        <td class="right fw-semibold">{{ number_format((float) $creditNote->total, 2) }} {{ $creditNote->currency }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if ($creditNote->reason)
            <div class="meta mb-2"><strong>Reason:</strong> {{ $creditNote->reason }}</div>
        @endif

        <div class="d-flex justify-content-end">
            <table style="max-width:320px;">
                <tr><td><strong>Credit total</strong></td><td class="right"><strong>{{ number_format((float) $creditNote->total, 2) }} {{ $creditNote->currency }}</strong></td></tr>
            </table>
        </div>

        @if ($creditNote->notes)
            <div class="note-box"><strong>Notes:</strong> {{ $creditNote->notes }}</div>
        @endif

        <div class="meta text-muted mt-4" style="font-size:12px;">This credit note is a subscription billing document issued by {{ config('app.name') }}. It is not a TRA-certified fiscal receipt.</div>
    </div>
</div>
@endsection
