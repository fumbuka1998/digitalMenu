@extends('layouts.restaurant')

@section('title', 'Order '.$order->order_number)
@section('page-title', 'Order '.$order->order_number)
@section('page-subtitle', ucfirst(str_replace('_',' ',$order->order_type)).' · '.ucfirst($order->source).' · '.($order->branch?->name ?? ''))

@section('content')
    <div class="col-lg-8">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="card-title mb-0">Items</h2>
                <span class="badge bg-secondary-subtle text-secondary fs-6">{{ ucfirst($order->status->value) }}</span>
            </div>
            <div class="table-responsive">
                <table class="table mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th class="text-center">Qty</th>
                            <th class="text-end">Unit</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($order->items as $item)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $item->item_name }}</div>
                                    @if ($item->modifiers->isNotEmpty())
                                        <small class="text-muted">{{ $item->modifiers->map(fn($m) => $m->group_name.': '.$m->option_name)->implode(', ') }}</small>
                                    @endif
                                    @if ($item->special_instructions)
                                        <div><small class="text-muted">Note: {{ $item->special_instructions }}</small></div>
                                    @endif
                                </td>
                                <td class="text-center">{{ rtrim(rtrim(number_format((float)$item->quantity,3,'.',''),'0'),'.') }}</td>
                                <td class="text-end">{{ number_format((float)$item->unit_price + (float)$item->modifier_total, 2) }}</td>
                                <td class="text-end">{{ number_format((float)$item->line_total, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @if ($transitions->isNotEmpty())
            <div class="card mb-3">
                <div class="card-header"><h2 class="card-title mb-0">Actions</h2></div>
                <div class="card-body">
                    <div class="d-flex flex-wrap gap-2">
                        @foreach ($transitions as $t)
                            @php
                                $btnClass = match($t->value) {
                                    'cancelled', 'rejected' => 'btn-outline-danger',
                                    'completed' => 'btn-success',
                                    'preparing' => 'btn-primary',
                                    'ready', 'served' => 'btn-info',
                                    default => 'btn-outline-dark',
                                };
                                $label = match($t->value) {
                                    'confirmed' => 'Accept / Confirm',
                                    'preparing' => 'Send to Kitchen',
                                    'ready' => 'Mark Ready',
                                    'served' => 'Mark Served',
                                    'completed' => 'Complete Order',
                                    'cancelled' => 'Cancel Order',
                                    'rejected' => 'Reject Order',
                                    default => ucfirst($t->value),
                                };
                                $needsReason = in_array($t->value, ['cancelled','rejected'], true);
                            @endphp
                            @if ($needsReason)
                                <form method="POST" action="/{{ $tenant->slug }}/orders/{{ $order->public_id }}/transition" class="d-inline-flex gap-2 align-items-center">
                                    @csrf
                                    <input type="hidden" name="to_status" value="{{ $t->value }}">
                                    <input type="text" name="reason" class="form-control form-control-sm" placeholder="Reason (optional)" style="max-width:220px;">
                                    <button type="submit" class="btn btn-sm {{ $btnClass }}" onclick="return confirm('Move order to {{ $t->value }}?')">{{ $label }}</button>
                                </form>
                            @else
                                <form method="POST" action="/{{ $tenant->slug }}/orders/{{ $order->public_id }}/transition" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="to_status" value="{{ $t->value }}">
                                    <button type="submit" class="btn btn-sm {{ $btnClass }}">{{ $label }}</button>
                                </form>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
    </div>

    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header"><h2 class="card-title mb-0">Summary</h2></div>
            <div class="card-body">
                <dl class="row mb-0 small">
                    <dt class="col-7">Customer</dt><dd class="col-5 text-end">{{ $order->customer_name ?? 'Guest' }}</dd>
                    <dt class="col-7">Phone</dt><dd class="col-5 text-end">{{ $order->customer_phone ?? '—' }}</dd>
                    <dt class="col-7">Table</dt><dd class="col-5 text-end">{{ $order->diningTable?->table_number ?? '—' }}</dd>
                    <dt class="col-7">Payment</dt><dd class="col-5 text-end">{{ str_replace('_',' ',$order->payment_status->value) }}</dd>
                    <dt class="col-7">Subtotal</dt><dd class="col-5 text-end">{{ number_format((float)$order->subtotal,2) }}</dd>
                    <dt class="col-7">Tax</dt><dd class="col-5 text-end">{{ number_format((float)$order->tax_total,2) }}</dd>
                    <dt class="col-7">Service</dt><dd class="col-5 text-end">{{ number_format((float)$order->service_charge_total,2) }}</dd>
                    <dt class="col-7 fw-semibold">Total</dt><dd class="col-5 text-end fw-semibold">{{ number_format((float)$order->grand_total,2) }} {{ $order->currency }}</dd>
                    <dt class="col-7">Paid</dt><dd class="col-5 text-end">{{ number_format((float)$order->amount_paid,2) }}</dd>
                    <dt class="col-7">Refunded</dt><dd class="col-5 text-end">{{ number_format((float)$order->amount_refunded,2) }}</dd>
                    <dt class="col-7">Balance</dt><dd class="col-5 text-end">{{ number_format((float)$order->balance_due,2) }}</dd>
                    <dt class="col-7">Placed</dt><dd class="col-5 text-end">{{ $order->created_at?->format('M j, H:i') }}</dd>
                </dl>
                @if ($order->customer_note)
                    <hr><div class="small"><strong>Note:</strong> {{ $order->customer_note }}</div>
                @endif
                @if ($order->cancellation_reason)
                    <hr><div class="small text-danger"><strong>Reason:</strong> {{ $order->cancellation_reason }}</div>
                @endif
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="card-title mb-0">Payments</h2>
            </div>
            <div class="card-body">
                @if (($payments ?? collect())->isEmpty())
                    <p class="text-muted small mb-2">No payments recorded.</p>
                @else
                    @foreach ($payments as $payment)
                        @php
                            $refunded = (float) (($refundTotals[$payment->id] ?? 0));
                            $refundable = max(0, (float) $payment->amount - $refunded);
                        @endphp
                        <div class="border rounded p-2 mb-2 small">
                            <div class="d-flex justify-content-between">
                                <span class="fw-semibold">{{ $payment->payment_number }}</span>
                                <span>{{ number_format((float)$payment->amount,2) }} {{ $payment->currency }}</span>
                            </div>
                            <div class="text-muted">
                                {{ $payment->paymentMethod?->name ?? ucfirst($payment->payment_source) }}
                                · {{ str_replace('_',' ',$payment->status->value) }}
                                · {{ $payment->confirmed_at?->format('M j, H:i') ?? $payment->created_at?->format('M j, H:i') }}
                            </div>
                            @if ($payment->internal_reference)
                                <div class="text-muted">Ref: {{ $payment->internal_reference }}</div>
                            @endif
                            @if ($refunded > 0)
                                <div class="text-muted">Refunded: {{ number_format($refunded,2) }}</div>
                            @endif
                            @can('payments.refund')
                                @if ($payment->status->value === 'succeeded' && $refundable > 0.00001)
                                    <form method="POST" action="/{{ $tenant->slug }}/orders/{{ $order->public_id }}/payments/{{ $payment->public_id }}/refund" class="mt-2">
                                        @csrf
                                        <div class="row g-1 align-items-end">
                                            <div class="col-4">
                                                <input type="number" step="0.01" min="0.01" max="{{ number_format($refundable,2,'.','') }}" name="amount" class="form-control form-control-sm" value="{{ number_format($refundable,2,'.','') }}" required>
                                            </div>
                                            <div class="col-5">
                                                <input type="text" name="reason" class="form-control form-control-sm" placeholder="Reason" required>
                                            </div>
                                            <div class="col-3">
                                                <button type="submit" class="btn btn-sm btn-outline-danger w-100" onclick="return confirm('Record refund?')">Refund</button>
                                            </div>
                                        </div>
                                    </form>
                                @endif
                            @endcan
                        </div>
                    @endforeach
                @endif

                @can('payments.record')
                    @if ((float) $order->balance_due > 0.00001)
                        <hr>
                        <h3 class="h6">Record Payment</h3>
                        <form method="POST" action="/{{ $tenant->slug }}/orders/{{ $order->public_id }}/payments">
                            @csrf
                            <div class="mb-2">
                                <label class="form-label form-label-sm">Method</label>
                                <select name="payment_method_id" class="form-select form-select-sm">
                                    <option value="">Select method</option>
                                    @foreach (($paymentMethods ?? collect()) as $m)
                                        <option value="{{ $m->id }}">{{ $m->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-2">
                                <label class="form-label form-label-sm">Amount</label>
                                <input type="number" step="0.01" min="0.01" max="{{ number_format((float)$order->balance_due,2,'.','') }}" name="amount" class="form-control form-control-sm" value="{{ number_format((float)$order->balance_due,2,'.','') }}" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label form-label-sm">Reference (for mobile money/bank)</label>
                                <input type="text" name="internal_reference" class="form-control form-control-sm" maxlength="100" placeholder="Optional">
                            </div>
                            <button type="submit" class="btn btn-sm btn-primary">Record Payment</button>
                        </form>
                    @endif
                @endcan
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><h2 class="card-title mb-0">Receipt</h2></div>
            <div class="card-body small">
                <p class="text-muted mb-2">Operational receipt only (not a TRA fiscal receipt).</p>
                @if (!empty($receipt))
                    <a href="/{{ $tenant->slug }}/orders/{{ $order->public_id }}/receipt" class="btn btn-sm btn-outline-primary">View / Print Receipt</a>
                    @can('payments.record')
                        <form method="POST" action="/{{ $tenant->slug }}/orders/{{ $order->public_id }}/receipt" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-secondary">Reprint</button>
                        </form>
                    @endcan
                @else
                    @can('payments.record')
                        <form method="POST" action="/{{ $tenant->slug }}/orders/{{ $order->public_id }}/receipt">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-primary">Issue Receipt</button>
                        </form>
                    @else
                        <span class="text-muted">Receipt not issued.</span>
                    @endcan
                @endif
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><h2 class="card-title mb-0">Status History</h2></div>
            <div class="card-body small">
                @forelse ($order->statusHistories as $h)
                    <div class="mb-2 border-bottom pb-1">
                        <div>
                            @if($h->from_status)<span class="text-muted">{{ $h->from_status }}</span> → @endif
                            <span class="fw-semibold">{{ $h->to_status }}</span>
                        </div>
                        <div class="text-muted">{{ $h->created_at?->format('M j, H:i') }} · {{ $h->change_source }}@if($h->changed_by_user_id) · user #{{ $h->changed_by_user_id }}@endif</div>
                        @if($h->reason)<div class="text-muted">Reason: {{ $h->reason }}</div>@endif
                    </div>
                @empty
                    <span class="text-muted">No history.</span>
                @endforelse
            </div>
        </div>

        <a href="/{{ $tenant->slug }}/orders" class="btn btn-outline-secondary w-100">Back to Orders</a>
    </div>
@endsection
