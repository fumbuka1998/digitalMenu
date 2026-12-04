@extends('public.menu.layout')

@section('title', 'Cart')

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h1 class="h5 mb-0 fw-bold">Your Cart</h1>
        <a href="{{ route('public.menu.show', ['token' => $token]) }}" class="btn-tt-ghost small">&larr; Menu</a>
    </div>

    @if (empty($lines))
        <div class="card">
            <div class="card-body py-5 text-center">
                <div class="mb-2" style="font-size:2rem;color:var(--tt-primary);"><i class="bi bi-bag"></i></div>
                <p class="text-muted mb-3">Your cart is empty.</p>
                <a href="{{ route('public.menu.show', ['token' => $token]) }}" class="btn btn-tt-primary">Browse menu</a>
            </div>
        </div>
    @else
        @foreach ($lines as $line)
            <div class="card mb-2">
                <div class="card-body py-3">
                    <div class="d-flex justify-content-between gap-3">
                        <div class="min-w-0">
                            <div class="fw-semibold">{{ $line['item']->name }}</div>
                            @if (!empty($line['selections']))
                                <small class="text-muted d-block">{{ collect($line['selections'])->map(fn($s) => $s['group']->name.': '.$s['option']->name)->implode(', ') }}</small>
                            @endif
                            @if (!empty($line['note']))
                                <div><small class="text-muted">Note: {{ $line['note'] }}</small></div>
                            @endif
                            @unless ($line['available'])
                                <div class="mt-1"><span class="badge rounded-pill" style="background:#FEF2F2;color:#991B1B;border:1px solid #FECACA;">Unavailable — remove to checkout</span></div>
                            @endunless
                        </div>
                        <div class="text-end flex-shrink-0">
                            <div class="fw-semibold">{{ number_format($line['line_total'], 2) }} {{ $tenant->default_currency }}</div>
                            <form action="{{ route('public.menu.cart.remove', ['token' => $token]) }}" method="POST" class="d-inline">
                                @csrf
                                <input type="hidden" name="line_id" value="{{ $line['line_id'] }}">
                                <button type="submit" class="btn btn-sm btn-link p-0 text-decoration-none" style="color:#B91C1C;">Remove</button>
                            </form>
                        </div>
                    </div>
                    <form action="{{ route('public.menu.cart.update', ['token' => $token]) }}" method="POST" class="d-flex align-items-center gap-2 mt-3">
                        @csrf
                        <input type="hidden" name="line_id" value="{{ $line['line_id'] }}">
                        <label class="small text-muted mb-0">Qty</label>
                        <input type="number" name="quantity" value="{{ $line['quantity'] }}" min="1" max="99" class="form-control form-control-sm" style="width:84px;">
                        <button type="submit" class="btn btn-sm btn-tt-outline">Update</button>
                    </form>
                </div>
            </div>
        @endforeach

        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between mb-1"><span class="text-muted">Subtotal</span><span>{{ number_format($totals['subtotal'], 2) }}</span></div>
                @if ($totals['tax'] > 0)
                    <div class="d-flex justify-content-between mb-1"><span class="text-muted">Tax{{ !empty($settings['tax_inclusive']) ? ' (included)' : '' }}</span><span>{{ number_format($totals['tax'], 2) }}</span></div>
                @endif
                @if ($totals['service'] > 0)
                    <div class="d-flex justify-content-between mb-1"><span class="text-muted">Service charge</span><span>{{ number_format($totals['service'], 2) }}</span></div>
                @endif
                <hr style="border-color:var(--tt-border);">
                <div class="d-flex justify-content-between fw-bold fs-6"><span>Total</span><span style="color:var(--tt-primary);">{{ number_format($totals['grand'], 2) }} {{ $tenant->default_currency }}</span></div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><h2 class="card-title mb-0 h6 fw-bold">Checkout</h2></div>
            <div class="card-body">
                <form action="{{ route('public.menu.checkout', ['token' => $token]) }}" method="POST">
                    @csrf
                    <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                    @if (!$table)
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Order type</label>
                            <select name="order_type" class="form-select form-select-sm">
                                <option value="takeaway" @selected(old('order_type', $settings['default_order_type'] ?? 'takeaway') === 'takeaway')>Takeaway</option>
                                <option value="dine_in">Dine in</option>
                            </select>
                        </div>
                    @endif
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Name <span class="text-muted fw-normal">(optional)</span></label>
                        <input type="text" name="customer_name" value="{{ old('customer_name') }}" maxlength="150" class="form-control form-control-sm">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Phone <span class="text-muted fw-normal">(optional)</span></label>
                        <input type="text" name="customer_phone" value="{{ old('customer_phone') }}" maxlength="30" class="form-control form-control-sm">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Order note</label>
                        <textarea name="customer_note" rows="2" maxlength="500" class="form-control form-control-sm" placeholder="Any special requests?">{{ old('customer_note') }}</textarea>
                    </div>
                    @php $hasUnavailable = collect($lines)->contains(fn($l) => !$l['available']); @endphp
                    <button type="submit" class="btn btn-tt-primary w-100 py-2" {{ $hasUnavailable ? 'disabled' : '' }}>
                        Place Order
                    </button>
                    @if ($hasUnavailable)
                        <small class="text-danger d-block mt-2">Remove unavailable items to continue.</small>
                    @endif
                </form>
                <form action="{{ route('public.menu.cart.clear', ['token' => $token]) }}" method="POST" class="mt-2">
                    @csrf
                    <button type="submit" class="btn btn-tt-outline btn-sm w-100">Clear Cart</button>
                </form>
            </div>
        </div>
    @endif
@endsection
