@extends('public.menu.layout')

@section('title', 'Order Confirmed')

@section('content')
    <div class="text-center mb-4 pt-2">
        <div class="d-inline-flex align-items-center justify-content-center mb-3" style="width:64px;height:64px;border-radius:20px;background:var(--tt-success-soft);color:var(--tt-success);font-size:2rem;">
            <i class="bi bi-check-circle-fill"></i>
        </div>
        <h1 class="h4 fw-bold mb-1">Order Submitted</h1>
        <p class="text-muted mb-0">Order <strong style="color:var(--tt-text);">{{ $order->order_number }}</strong></p>
    </div>

    <div class="card mb-3">
        <div class="card-body d-flex justify-content-between align-items-center gap-3">
            <div>
                <div class="small text-muted mb-1">Status</div>
                <span class="badge rounded-pill px-3 py-2" style="background:var(--tt-primary-soft);color:var(--tt-primary);font-weight:600;">{{ ucfirst($order->status->value) }}</span>
            </div>
            <div class="text-end">
                <div class="small text-muted">Submitted</div>
                <div class="fw-semibold small">{{ $order->created_at?->format('M j, Y H:i') }}</div>
                @if ($order->diningTable)
                    <div class="small text-muted">Table {{ $order->diningTable->table_number }} · {{ $branch->name }}</div>
                @endif
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header"><h2 class="card-title mb-0 h6 fw-bold">Items</h2></div>
        <ul class="list-group list-group-flush">
            @foreach ($order->items as $item)
                <li class="list-group-item" style="border-color:var(--tt-border);">
                    <div class="d-flex justify-content-between gap-3">
                        <div>
                            <div class="fw-semibold">{{ rtrim(rtrim(number_format((float)$item->quantity,3,'.',''),'0'),'.') }} × {{ $item->item_name }}</div>
                            @if ($item->modifiers->isNotEmpty())
                                <small class="text-muted">{{ $item->modifiers->map(fn($m) => $m->group_name.': '.$m->option_name)->implode(', ') }}</small>
                            @endif
                        </div>
                        <div class="fw-semibold">{{ number_format((float)$item->line_total, 2) }}</div>
                    </div>
                </li>
            @endforeach
        </ul>
        <div class="card-body border-top" style="border-color:var(--tt-border)!important;">
            <div class="d-flex justify-content-between fw-bold"><span>Total</span><span style="color:var(--tt-primary);">{{ number_format((float)$order->grand_total, 2) }} {{ $order->currency }}</span></div>
        </div>
    </div>

    <a href="{{ route('public.track', ['tracking' => $tracking]) }}" class="btn btn-tt-primary w-100 mb-2 py-2">Track Order</a>
    <a href="{{ route('public.menu.show', ['token' => $token]) }}" class="btn btn-tt-outline w-100 py-2">Back to Menu</a>
@endsection
