@extends('layouts.platform')

@section('title', 'Credit Note '.$creditNote->credit_note_number)
@section('page-title', 'Credit Note '.$creditNote->credit_note_number)
@section('page-subtitle', $tenant->name)

@section('content')
    <div class="col-12">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif
        @if ($errors->creditNote?->any())
            <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->creditNote->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        <div class="mb-3 d-flex gap-2">
            <a href="{{ route('platform.subscriptions.invoices.show', [$tenant, $creditNote->invoice]) }}" class="btn btn-outline-secondary btn-sm">&larr; Invoice {{ $creditNote->invoice?->invoice_number }}</a>
            <a href="{{ route('platform.subscriptions.credit-notes.print', [$tenant, $creditNote]) }}" target="_blank" class="btn btn-outline-primary btn-sm">Print</a>
            <a href="{{ route('platform.subscriptions.credit-notes.download', [$tenant, $creditNote]) }}" class="btn btn-outline-secondary btn-sm">Download</a>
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
                    <dd class="col-sm-9"><a href="{{ route('platform.subscriptions.invoices.show', [$tenant, $creditNote->invoice]) }}">{{ $creditNote->invoice?->invoice_number ?? '—' }}</a></dd>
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
                    <dt class="col-sm-3 text-muted">Allocation</dt>
                    <dd class="col-sm-9">{{ str_replace('_', ' ', $creditNote->metadata['allocation'] ?? '—') }}</dd>
                    <dt class="col-sm-3 text-muted">Adjustment txn</dt>
                    <dd class="col-sm-9">{{ $creditNote->metadata['adjustment_transaction_number'] ?? '—' }}</dd>
                    <dt class="col-sm-3 text-muted">Created by</dt>
                    <dd class="col-sm-9">{{ $creditNote->createdBy?->name ?? '—' }}</dd>
                </dl>

                @if ($creditNote->status->value === 'draft')
                    <hr>
                    @php($invoice = $invoice ?? $creditNote->invoice)
                    @php($currentItemAmounts = $creditNote->items->groupBy('subscription_invoice_item_id')->map(fn ($g) => (float) $g->sum('line_total')))
                    @php($isManual = ($creditNote->metadata['allocation'] ?? null) === 'manual_per_line')
                    <h3 class="h6 mb-2">Edit draft allocation</h3>
                    <form method="POST" action="{{ route('platform.subscriptions.credit-notes.update', [$tenant, $creditNote]) }}" class="row g-2 mb-3">
                        @csrf
                        @method('PATCH')
                        <div class="col-md-3">
                            <label class="form-label">Total amount (optional if per-line)</label>
                            <input type="number" step="0.01" min="0.01" max="{{ number_format((float) ($creditableAmount ?? 0), 2, '.', '') }}" name="total" class="form-control" value="{{ old('total', $isManual ? '' : number_format((float) $creditNote->total, 2, '.', '')) }}" placeholder="Auto-sum per line">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Reason</label>
                            <input type="text" name="reason" class="form-control" value="{{ old('reason', $creditNote->reason) }}" maxlength="500">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label">Notes</label>
                            <input type="text" name="notes" class="form-control" value="{{ old('notes', $creditNote->notes) }}" maxlength="1000">
                        </div>
                        @if ($invoice && $invoice->items->isNotEmpty())
                            <div class="col-12">
                                <div class="border rounded p-2">
                                    <div class="small fw-semibold mb-2">Per-line allocation (optional, leave all blank to allocate proportionally)</div>
                                    <div class="table-responsive">
                                        <table class="table table-sm mb-0 align-middle">
                                            <thead>
                                                <tr>
                                                    <th>Line</th>
                                                    <th class="text-end">Line total</th>
                                                    <th class="text-end">Remaining creditable</th>
                                                    <th style="width:180px" class="text-end">Credit amount</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($invoice->items as $item)
                                                    @php($remaining = (float) ($creditableByItem[$item->id] ?? $item->line_total))
                                                    @php($default = $currentItemAmounts[$item->id] ?? null)
                                                    <tr>
                                                        <td>
                                                            <div>{{ $item->description }}</div>
                                                            <div class="text-muted small">{{ ucfirst(str_replace('_', ' ', $item->item_type ?? 'item')) }}</div>
                                                        </td>
                                                        <td class="text-end">{{ number_format((float) $item->line_total, 2) }}</td>
                                                        <td class="text-end">{{ number_format($remaining, 2) }}</td>
                                                        <td class="text-end">
                                                            <input type="number" step="0.01" min="0" max="{{ number_format($remaining, 2, '.', '') }}" name="item_amounts[{{ $item->id }}]" class="form-control form-control-sm text-end" value="{{ old('item_amounts.'.$item->id, $isManual && $default !== null && $default > 0 ? number_format($default, 2, '.', '') : '') }}" @disabled($remaining <= 0.00001)>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        @endif
                        <div class="col-12 d-flex gap-2 flex-wrap">
                            <button type="submit" name="issue" value="0" class="btn btn-outline-dark">Save draft</button>
                            <button type="submit" name="issue" value="1" class="btn btn-dark">Save & issue</button>
                        </div>
                    </form>
                    <form method="POST" action="{{ route('platform.subscriptions.credit-notes.void', [$tenant, $creditNote]) }}" onsubmit="return confirm('Void this draft credit note?');" class="d-flex gap-2">
                        @csrf
                        <input type="text" name="reason" class="form-control" style="max-width:320px" placeholder="Void reason (optional)">
                        <button type="submit" class="btn btn-outline-danger">Void draft</button>
                    </form>
                @endif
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
