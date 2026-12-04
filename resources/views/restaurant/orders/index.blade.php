@extends('layouts.restaurant')

@section('title', 'Orders')
@section('page-title', 'Orders')
@section('page-subtitle', 'Incoming and recent customer orders.')

@section('content')
    <div class="col-12">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        <div class="card mb-3">
            <div class="card-body py-2">
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <a href="/{{ $tenant->slug }}/orders"
                       class="btn btn-sm {{ $currentStatus === '' ? 'btn-dark' : 'btn-outline-dark' }}">
                        All <span class="badge bg-secondary ms-1">{{ $counts->sum() }}</span>
                    </a>
                    @foreach ($statuses as $s)
                        @php $count = $counts[$s->value] ?? 0; @endphp
                        <a href="/{{ $tenant->slug }}/orders?status={{ $s->value }}"
                           class="btn btn-sm {{ $currentStatus === $s->value ? 'btn-dark' : 'btn-outline-dark' }}">
                            {{ ucfirst($s->value) }}
                            @if($count)<span class="badge bg-secondary ms-1">{{ $count }}</span>@endif
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Orders</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Type</th>
                            <th>Table</th>
                            <th>Status</th>
                            <th>Payment</th>
                            <th>Total</th>
                            <th>Placed</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($orders as $order)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $order->order_number }}</div>
                                    <small class="text-muted">{{ $order->customer_name ?? 'Guest' }}</small>
                                </td>
                                <td>{{ ucfirst(str_replace('_', ' ', $order->order_type)) }} <small class="text-muted">({{ $order->source }})</small></td>
                                <td>{{ $order->diningTable?->table_number ?? '—' }}</td>
                                <td>
                                    @php
                                        $badge = match($order->status->value) {
                                            'pending' => 'bg-warning-subtle text-warning',
                                            'confirmed', 'preparing' => 'bg-primary-subtle text-primary',
                                            'ready', 'served' => 'bg-info-subtle text-info',
                                            'completed' => 'bg-success-subtle text-success',
                                            'cancelled', 'rejected' => 'bg-danger-subtle text-danger',
                                            default => 'bg-secondary-subtle text-secondary',
                                        };
                                    @endphp
                                    <span class="badge {{ $badge }}">{{ ucfirst($order->status->value) }}</span>
                                </td>
                                <td><span class="badge bg-light text-dark border">{{ str_replace('_', ' ', $order->payment_status->value) }}</span></td>
                                <td>{{ number_format((float) $order->grand_total, 2) }} {{ $order->currency }}</td>
                                <td>{{ $order->created_at?->format('M j, H:i') }}</td>
                                <td class="text-end">
                                    <a href="/{{ $tenant->slug }}/orders/{{ $order->public_id }}" class="btn btn-sm btn-outline-dark">View</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-muted">No orders found. Orders submitted from the QR menu or POS will appear here.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($orders->hasPages())
                <div class="p-3">{{ $orders->links() }}</div>
            @endif
        </div>
    </div>
@endsection
