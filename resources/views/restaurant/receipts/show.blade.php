@extends('layouts.base')

@section('title', 'Receipt '.$receipt->receipt_number)

@push('styles')
<style>
    .receipt-wrap { max-width: 380px; margin: 24px auto; }
    .receipt { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 13px; color: #111; background: #fff; padding: 16px; border: 1px dashed #ccc; }
    .receipt h1 { font-size: 16px; margin: 0 0 4px; text-align: center; }
    .receipt .center { text-align: center; }
    .receipt .muted { color: #555; }
    .receipt .line { border-top: 1px dashed #999; margin: 8px 0; }
    .receipt table { width: 100%; border-collapse: collapse; }
    .receipt td { padding: 2px 0; vertical-align: top; }
    .receipt .right { text-align: right; }
    .receipt .notice { font-size: 11px; color: #b00; text-align: center; margin-top: 8px; font-weight: 600; }
    @media print {
        body { background: #fff; }
        .no-print { display: none !important; }
        .receipt-wrap { margin: 0; max-width: 80mm; }
        .receipt { border: none; padding: 0; }
        @page { margin: 4mm; }
    }
</style>
@endpush

@section('body-class', 'bg-light')
@section('app')
<div class="receipt-wrap">
    <div class="no-print d-flex justify-content-between align-items-center mb-3">
        <a href="/{{ $tenant->slug }}/orders/{{ $order->public_id }}" class="btn btn-sm btn-outline-secondary">Back to Order</a>
        <div>
            <button onclick="window.print()" class="btn btn-sm btn-primary">Print</button>
        </div>
    </div>

    @php($snap = $receipt->content_snapshot)
    <div class="receipt">
        <h1>{{ $snap['restaurant']['name'] ?? $snap['branch']['name'] ?? config('app.name') }}</h1>
        <div class="center muted">{{ $snap['branch']['name'] ?? '' }}</div>
        @if(!empty($snap['branch']['address']))<div class="center muted">{{ $snap['branch']['address'] }}</div>@endif
        @if(!empty($snap['branch']['phone']))<div class="center muted">{{ $snap['branch']['phone'] }}</div>@endif

        <div class="line"></div>
        <table>
            <tr><td>Receipt #</td><td class="right">{{ $receipt->receipt_number }}</td></tr>
            <tr><td>Order #</td><td class="right">{{ $snap['order_number'] ?? $order->order_number }}</td></tr>
            <tr><td>Date</td><td class="right">{{ $receipt->issued_at?->format('Y-m-d H:i') }}</td></tr>
            <tr><td>Type</td><td class="right">{{ ucfirst(str_replace('_',' ', $snap['order_type'] ?? '')) }}</td></tr>
            @if(!empty($snap['customer']['name']))<tr><td>Customer</td><td class="right">{{ $snap['customer']['name'] }}</td></tr>@endif
        </table>

        <div class="line"></div>
        <table>
            @foreach (($snap['items'] ?? []) as $item)
                <tr>
                    <td>
                        <div>{{ $item['name'] }} x {{ rtrim(rtrim(number_format((float)($item['quantity'] ?? 1),3,'.',''),'0'),'.') }}</div>
                        @foreach (($item['modifiers'] ?? []) as $m)
                            <div class="muted" style="font-size:11px;">+ {{ $m['group'] }}: {{ $m['option'] }}</div>
                        @endforeach
                        @if(!empty($item['note']))<div class="muted" style="font-size:11px;">Note: {{ $item['note'] }}</div>@endif
                    </td>
                    <td class="right">{{ number_format((float)($item['line_total'] ?? 0), 2) }}</td>
                </tr>
            @endforeach
        </table>

        <div class="line"></div>
        @php($tot = $snap['totals'] ?? [])
        <table>
            <tr><td>Subtotal</td><td class="right">{{ number_format((float)($tot['subtotal'] ?? 0),2) }}</td></tr>
            @if(((float)($tot['tax_total'] ?? 0)) > 0)<tr><td>Tax</td><td class="right">{{ number_format((float)$tot['tax_total'],2) }}</td></tr>@endif
            @if(((float)($tot['service_charge_total'] ?? 0)) > 0)<tr><td>Service</td><td class="right">{{ number_format((float)$tot['service_charge_total'],2) }}</td></tr>@endif
            <tr><td><strong>Total</strong></td><td class="right"><strong>{{ number_format((float)($tot['grand_total'] ?? 0),2) }} {{ $snap['currency'] ?? 'TZS' }}</strong></td></tr>
            <tr><td>Paid</td><td class="right">{{ number_format((float)($tot['amount_paid'] ?? 0),2) }}</td></tr>
            @if(((float)($tot['amount_refunded'] ?? 0)) > 0)<tr><td>Refunded</td><td class="right">{{ number_format((float)$tot['amount_refunded'],2) }}</td></tr>@endif
            <tr><td>Balance</td><td class="right">{{ number_format((float)($tot['balance_due'] ?? 0),2) }}</td></tr>
        </table>

        @if(!empty($snap['payments']))
            <div class="line"></div>
            <div class="muted" style="margin-bottom:4px;">Payments</div>
            <table>
                @foreach ($snap['payments'] as $p)
                    <tr>
                        <td>{{ $p['method'] }}@if(!empty($p['reference'])) ({{ $p['reference'] }})@endif</td>
                        <td class="right">{{ number_format((float)($p['amount'] ?? 0),2) }}</td>
                    </tr>
                @endforeach
            </table>
        @endif

        <div class="line"></div>
        <div class="center muted">Thank you</div>
        <div class="notice">{{ $snap['non_fiscal_notice'] ?? 'This is an operational receipt and not a TRA fiscal receipt.' }}</div>
    </div>
</div>
@endsection
