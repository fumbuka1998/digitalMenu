@extends('layouts.restaurant')

@section('title', 'Cashier Shifts')
@section('page-title', 'Cashier Shifts')
@section('page-subtitle', 'Open, close and review cashier shifts')

@section('content')
    <div class="col-12">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
    </div>

    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-header"><h2 class="card-title mb-0">{{ $openShift ? 'Current Open Shift' : 'Open Shift' }}</h2></div>
            <div class="card-body">
                @if (! $openShift)
                    @can('shifts.open')
                        <form method="POST" action="/{{ $tenant->slug }}/shifts/open">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label">Branch</label>
                                <select name="branch_id" class="form-select" required>
                                    <option value="">Select branch</option>
                                    @foreach ($branches as $b)
                                        <option value="{{ $b->id }}" @selected((int)$branchId === $b->id)>{{ $b->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Opening Cash ({{ $tenant->default_currency ?? 'TZS' }})</label>
                                <input type="number" step="0.01" min="0" name="opening_cash" class="form-control" value="0.00" required>
                            </div>
                            <button type="submit" class="btn btn-primary">Open Shift</button>
                        </form>
                    @else
                        <p class="text-muted mb-0">You do not have permission to open shifts.</p>
                    @endcan
                @else
                    <dl class="row small mb-3">
                        <dt class="col-6">Shift</dt><dd class="col-6 text-end">{{ $openShift->shift_number }}</dd>
                        <dt class="col-6">Branch</dt><dd class="col-6 text-end">{{ $openShift->branch?->name }}</dd>
                        <dt class="col-6">Opened</dt><dd class="col-6 text-end">{{ $openShift->opened_at?->format('M j, H:i') }}</dd>
                        <dt class="col-6">Opening cash</dt><dd class="col-6 text-end">{{ number_format((float)$openShift->opening_cash,2) }}</dd>
                        <dt class="col-6">Cash sales</dt><dd class="col-6 text-end">{{ number_format($summary['cash_sales'],2) }}</dd>
                        <dt class="col-6">Non-cash sales</dt><dd class="col-6 text-end">{{ number_format($summary['non_cash_sales'],2) }}</dd>
                        <dt class="col-6">Cash in</dt><dd class="col-6 text-end">{{ number_format($summary['cash_in'],2) }}</dd>
                        <dt class="col-6">Cash out/drop</dt><dd class="col-6 text-end">{{ number_format($summary['cash_out'],2) }}</dd>
                        <dt class="col-6 fw-semibold">Expected cash</dt><dd class="col-6 text-end fw-semibold">{{ number_format($summary['expected_cash'],2) }}</dd>
                    </dl>

                    @if ($summary['by_method']->isNotEmpty())
                        <div class="mb-3">
                            <div class="fw-semibold small mb-1">Sales by method</div>
                            @foreach ($summary['by_method'] as $name => $amt)
                                <div class="d-flex justify-content-between small"><span>{{ $name }}</span><span>{{ number_format($amt,2) }}</span></div>
                            @endforeach
                        </div>
                    @endif

                    <hr>
                    <h3 class="h6">Record Cash Movement</h3>
                    <form method="POST" action="/{{ $tenant->slug }}/shifts/{{ $openShift->public_id }}/movement" class="mb-3">
                        @csrf
                        <div class="row g-2">
                            <div class="col-12">
                                <select name="movement_type" class="form-select form-select-sm" required>
                                    <option value="cash_in">Cash in</option>
                                    <option value="cash_out">Cash out</option>
                                    <option value="cash_drop">Cash drop</option>
                                </select>
                            </div>
                            <div class="col-6"><input type="number" step="0.01" min="0.01" name="amount" class="form-control form-control-sm" placeholder="Amount" required></div>
                            <div class="col-6"><input type="text" name="reason" class="form-control form-control-sm" placeholder="Reason" required></div>
                        </div>
                        <button type="submit" class="btn btn-sm btn-outline-secondary mt-2">Add Movement</button>
                    </form>

                    @can('shifts.close')
                        <hr>
                        <h3 class="h6">Close Shift</h3>
                        <form method="POST" action="/{{ $tenant->slug }}/shifts/{{ $openShift->public_id }}/close">
                            @csrf
                            <div class="mb-2">
                                <label class="form-label form-label-sm">Counted Cash</label>
                                <input type="number" step="0.01" min="0" name="counted_cash" class="form-control" value="{{ number_format($summary['expected_cash'],2,'.','') }}" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label form-label-sm">Closing Note</label>
                                <input type="text" name="closing_note" class="form-control" maxlength="500" placeholder="Optional">
                            </div>
                            <button type="submit" class="btn btn-danger" onclick="return confirm('Close this shift?')">Close Shift</button>
                        </form>
                    @endcan
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card">
            <div class="card-header"><h2 class="card-title mb-0">Shift History</h2></div>
            <div class="table-responsive">
                <table class="table mb-0 align-middle">
                    <thead>
                        <tr><th>Shift</th><th>Branch</th><th>Status</th><th>Opened</th><th>Closed</th><th class="text-end">Expected</th><th class="text-end">Counted</th><th class="text-end">Variance</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($history as $s)
                            <tr>
                                <td>{{ $s->shift_number }}</td>
                                <td>{{ $s->branch?->name ?? '—' }}</td>
                                <td><span class="badge {{ $s->status->value === 'open' ? 'bg-warning-subtle text-warning' : 'bg-success-subtle text-success' }}">{{ $s->status->value }}</span></td>
                                <td>{{ $s->opened_at?->format('M j, H:i') }}</td>
                                <td>{{ $s->closed_at?->format('M j, H:i') ?? '—' }}</td>
                                <td class="text-end">{{ $s->expected_cash !== null ? number_format((float)$s->expected_cash,2) : '—' }}</td>
                                <td class="text-end">{{ $s->counted_cash !== null ? number_format((float)$s->counted_cash,2) : '—' }}</td>
                                <td class="text-end">{{ $s->variance !== null ? number_format((float)$s->variance,2) : '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-muted">No shifts yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
