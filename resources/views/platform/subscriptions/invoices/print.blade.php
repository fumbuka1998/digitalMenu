@extends('layouts.base')

@section('title', 'Invoice '.$invoice->invoice_number)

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
    .invoice .totals td { border-bottom: none; padding: 6px 8px; }
    .invoice .grand td { font-weight: 700; font-size: 16px; border-top: 2px solid #ddd; padding-top: 10px; }
    .invoice .badge-status { display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; }
    .invoice .note-box { margin-top: 24px; padding: 12px 14px; background: #f8fafc; border: 1px solid #e5e7eb; border-radius: 8px; font-size: 13px; }
    @media print {
        body { background: #fff; }
        .no-print { display: none !important; }
        .invoice-wrap { margin: 0; max-width: 100%; }
        .invoice { border: none; padding: 0; }
        @page { margin: 12mm; }
    }
</style>
@endpush

@section('body-class', 'bg-light')
@section('app')
<div class="invoice-wrap">
    <div class="no-print d-flex justify-content-between align-items-center mb-3">
        <a href="{{ route('platform.subscriptions.invoices.show', [$tenant, $invoice]) }}" class="btn btn-sm btn-outline-secondary">Back</a>
        <button onclick="window.print()" class="btn btn-sm btn-primary">Print</button>
    </div>

    <div class="invoice">
        <div class="d-flex justify-content-between align-items-start mb-4">
            <div>
                <h1>Invoice</h1>
                <div class="meta mt-1"><strong>{{ $invoice->invoice_number }}</strong></div>
                <div class="meta">Status: {{ $invoice->status->label() }}</div>
            </div>
            <div class="text-end meta">
                <div class="fw-semibold">{{ config('app.name') }}</div>
                <div>Subscription Billing</div>
                <div class="mt-2"><strong>Issued:</strong> {{ $invoice->issue_date?->format('M j, Y') ?? '—' }}</div>
                <div><strong>Due:</strong> {{ $invoice->due_date?->format('M j, Y') ?? '—' }}</div>
            </div>
        </div>

        <div class="row mb-4 meta">
            <div class="col-6">
                <div class="text-uppercase text-muted small mb-1">Bill To</div>
                <div class="fw-semibold">{{ $tenant->name }}</div>
                @if($tenant->legal_name)<div>{{ $tenant->legal_name }}</div>@endif
                @if($tenant->email)<div>{{ $tenant->email }}</div>@endif
                @if($tenant->phone)<div>{{ $tenant->phone }}</div>@endif
                <div class="text-muted">{{ $tenant->slug }}</div>
            </div>
            <div class="col-6 text-end">
                <div class="text-uppercase text-muted small mb-1">Subscription</div>
                <div><strong>Plan:</strong> {{ $invoice->subscription?->plan?->name ?? '—' }}</div>
                <div><strong>Billing cycle:</strong> {{ ucfirst($invoice->subscription?->billing_cycle?->value ?? ($invoice->metadata['billing_cycle'] ?? '—')) }}</div>
                <div><strong>Period:</strong> {{ $invoice->billing_period_start?->format('M j, Y') ?? '—' }} — {{ $invoice->billing_period_end?->format('M j, Y') ?? '—' }}</div>
            </div>
        </div>

        <table class="mb-3">
            <thead>
                <tr>
                    <th>Description</th>
                    <th class="right" style="width:100px;">Qty</th>
                    <th class="right" style="width:140px;">Unit Price</th>
                    <th class="right" style="width:150px;">Line Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($invoice->items as $item)
                    <tr>
                        <td>{{ $item->description }}</td>
                        <td class="right">{{ rtrim(rtrim(number_format((float) $item->quantity, 2), '0'), '.') }}</td>
                        <td class="right">{{ number_format((float) $item->unit_price, 2) }} {{ $invoice->currency }}</td>
                        <td class="right">{{ number_format((float) $item->line_total, 2) }} {{ $invoice->currency }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-muted">No line items.</td></tr>
                @endforelse
            </tbody>
        </table>

        <div class="d-flex justify-content-end">
            <table style="max-width:360px;">
                <tr class="totals"><td>Subtotal</td><td class="right">{{ number_format((float) $invoice->subtotal, 2) }} {{ $invoice->currency }}</td></tr>
                @if(((float) $invoice->discount_total) > 0)
                    <tr class="totals"><td>Discount</td><td class="right">-{{ number_format((float) $invoice->discount_total, 2) }} {{ $invoice->currency }}</td></tr>
                @endif
                @if(((float) $invoice->tax_total) > 0)
                    <tr class="totals"><td>Tax</td><td class="right">{{ number_format((float) $invoice->tax_total, 2) }} {{ $invoice->currency }}</td></tr>
                @endif
                <tr class="totals grand"><td>Total</td><td class="right">{{ number_format((float) $invoice->total, 2) }} {{ $invoice->currency }}</td></tr>
                <tr class="totals"><td>Amount paid</td><td class="right">{{ number_format((float) $invoice->amount_paid, 2) }} {{ $invoice->currency }}</td></tr>
                <tr class="totals"><td><strong>Balance due</strong></td><td class="right"><strong>{{ number_format((float) $invoice->balance_due, 2) }} {{ $invoice->currency }}</strong></td></tr>
            </table>
        </div>

        @if ($invoice->notes)
            <div class="note-box"><strong>Notes:</strong> {{ $invoice->notes }}</div>
        @endif

        <div class="meta text-muted mt-4" style="font-size:12px;">
            This document is a subscription billing invoice issued by {{ config('app.name') }}. It is not a TRA-certified fiscal receipt.
        </div>
    </div>
</div>
@endsection
