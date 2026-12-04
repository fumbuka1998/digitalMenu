@extends('layouts.platform')

@section('title', 'Invoice '.$invoice->invoice_number)
@section('page-title', 'Invoice '.$invoice->invoice_number)
@section('page-subtitle', $tenant->name)

@section('content')
    <div class="col-12">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif
        @if ($errors->any() && ! $errors->hasBag('creditNote'))
            <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        @if ($errors->creditNote?->any())
            <div class="alert alert-danger"><strong>Credit note:</strong><ul class="mb-0">@foreach ($errors->creditNote->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        <div class="mb-3 d-flex gap-2">
            <a href="{{ route('platform.subscriptions.invoices.index') }}" class="btn btn-outline-secondary btn-sm">&larr; All invoices</a>
            <a href="{{ route('platform.subscriptions.show', $tenant) }}" class="btn btn-outline-secondary btn-sm">Tenant subscription</a>
            <a href="{{ route('platform.subscriptions.invoices.print', [$tenant, $invoice]) }}" target="_blank" class="btn btn-outline-primary btn-sm">Print</a>
            <a href="{{ route('platform.subscriptions.invoices.download', [$tenant, $invoice]) }}" class="btn btn-outline-secondary btn-sm">Download</a>
        </div>

        <div class="row g-3">
            <div class="col-lg-5">
                <div class="card h-100">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <h2 class="card-title mb-0">Invoice Details</h2>
                        <span class="badge {{ $invoice->status->badgeClass() }}">{{ $invoice->status->label() }}</span>
                    </div>
                    <div class="card-body">
                        <dl class="row mb-0 small">
                            <dt class="col-5 text-muted">Invoice #</dt>
                            <dd class="col-7 fw-semibold">{{ $invoice->invoice_number }}</dd>
                            <dt class="col-5 text-muted">Tenant</dt>
                            <dd class="col-7">{{ $tenant->name }}</dd>
                            <dt class="col-5 text-muted">Plan</dt>
                            <dd class="col-7">{{ $invoice->subscription?->plan?->name ?? '—' }}</dd>
                            <dt class="col-5 text-muted">Issue date</dt>
                            <dd class="col-7">{{ $invoice->issue_date?->format('M j, Y') ?? '—' }}</dd>
                            <dt class="col-5 text-muted">Due date</dt>
                            <dd class="col-7">{{ $invoice->due_date?->format('M j, Y') ?? '—' }}</dd>
                            <dt class="col-5 text-muted">Billing period</dt>
                            <dd class="col-7">{{ $invoice->billing_period_start?->format('M j, Y') ?? '—' }} — {{ $invoice->billing_period_end?->format('M j, Y') ?? '—' }}</dd>
                            <dt class="col-5 text-muted">Subtotal</dt>
                            <dd class="col-7">{{ number_format((float) $invoice->subtotal, 2) }} {{ $invoice->currency }}</dd>
                            <dt class="col-5 text-muted">Total</dt>
                            <dd class="col-7 fw-semibold">{{ number_format((float) $invoice->total, 2) }} {{ $invoice->currency }}</dd>
                            <dt class="col-5 text-muted">Amount paid</dt>
                            <dd class="col-7">{{ number_format((float) $invoice->amount_paid, 2) }} {{ $invoice->currency }}</dd>
                            <dt class="col-5 text-muted">Balance due</dt>
                            <dd class="col-7">{{ number_format((float) $invoice->balance_due, 2) }} {{ $invoice->currency }}</dd>
                            <dt class="col-5 text-muted">Notes</dt>
                            <dd class="col-7">{{ $invoice->notes ?: '—' }}</dd>
                        </dl>

                        @if ($invoice->status->value === 'draft')
                            <hr>
                            <form method="POST" action="{{ route('platform.subscriptions.invoices.issue', [$tenant, $invoice]) }}" class="row g-2 mb-2">
                                @csrf
                                <div class="col-8">
                                    <label class="form-label">Due date (optional)</label>
                                    <input type="date" name="due_date" class="form-control" value="{{ old('due_date', $invoice->due_date?->toDateString()) }}">
                                </div>
                                <div class="col-4 d-flex align-items-end">
                                    <button type="submit" class="btn btn-dark w-100">Issue</button>
                                </div>
                            </form>
                        @endif

                        @if (in_array($invoice->status->value, ['draft', 'issued', 'overdue', 'partially_paid'], true) && (float) $invoice->amount_paid <= 0.00001)
                            <hr>
                            <form method="POST" action="{{ route('platform.subscriptions.invoices.void', [$tenant, $invoice]) }}" onsubmit="return confirm('Void this invoice? This cannot be undone.');" class="row g-2">
                                @csrf
                                <div class="col-8">
                                    <label class="form-label">Void reason (optional)</label>
                                    <input type="text" name="reason" class="form-control" maxlength="500" placeholder="Reason for voiding">
                                </div>
                                <div class="col-4 d-flex align-items-end">
                                    <button type="submit" class="btn btn-outline-danger w-100">Void</button>
                                </div>
                            </form>
                        @endif

                        @php
                            $creditBalanceAmount = (float) (($creditBalance['balance'] ?? 0));
                            $creditBalanceCurrency = $creditBalance['currency'] ?? $invoice->currency;
                            $canApplyCredit = in_array($invoice->status->value, ['issued', 'partially_paid', 'overdue'], true)
                                && (float) $invoice->balance_due > 0.00001
                                && $creditBalanceAmount > 0.00001;
                            $maxApply = $canApplyCredit ? min($creditBalanceAmount, (float) $invoice->balance_due) : 0;
                        @endphp
                        <hr>
                        <div class="small mb-2">
                            <span class="text-muted">Account credit balance:</span>
                            <strong>{{ number_format($creditBalanceAmount, 2) }} {{ $creditBalanceCurrency }}</strong>
                        </div>
                        @if ($canApplyCredit)
                            <form method="POST" action="{{ route('platform.subscriptions.invoices.apply-credit', [$tenant, $invoice]) }}" class="row g-2">
                                @csrf
                                <div class="col-5">
                                    <label class="form-label">Apply credit amount</label>
                                    <input type="number" step="0.01" min="0.01" max="{{ number_format($maxApply, 2, '.', '') }}" name="amount" class="form-control" value="{{ old('amount', number_format($maxApply, 2, '.', '')) }}">
                                </div>
                                <div class="col-7">
                                    <label class="form-label">Notes (optional)</label>
                                    <input type="text" name="notes" class="form-control" value="{{ old('notes') }}" maxlength="500" placeholder="Reason/note">
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-outline-dark btn-sm">Apply account credit</button>
                                    <div class="form-text">Creates a succeeded adjustment and reduces credit balance.</div>
                                </div>
                            </form>
                        @elseif (in_array($invoice->status->value, ['issued', 'partially_paid', 'overdue'], true) && (float) $invoice->balance_due > 0.00001)
                            <p class="text-muted small mb-0">No available account credit to apply.</p>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card mb-3">
                    <div class="card-header"><h2 class="card-title mb-0">Line Items</h2></div>
                    <div class="table-responsive">
                        <table class="table mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th>Description</th>
                                    <th class="text-end">Qty</th>
                                    <th class="text-end">Unit</th>
                                    <th class="text-end">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($invoice->items as $item)
                                    <tr>
                                        <td>{{ $item->description }}</td>
                                        <td class="text-end">{{ rtrim(rtrim(number_format((float) $item->quantity, 2), '0'), '.') }}</td>
                                        <td class="text-end">{{ number_format((float) $item->unit_price, 2) }}</td>
                                        <td class="text-end">{{ number_format((float) $item->line_total, 2) }} {{ $invoice->currency }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-muted">No items.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-header"><h2 class="card-title mb-0">Linked Payment Transactions</h2></div>
                    <div class="table-responsive">
                        <table class="table mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th>Transaction #</th>
                                    <th>Type</th>
                                    <th class="text-end">Amount</th>
                                    <th>Status</th>
                                    <th>Reference</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($invoiceTransactions ?? [] as $txn)
                                    <tr>
                                        <td class="fw-semibold">{{ $txn->transaction_number }}</td>
                                        <td>{{ ucfirst($txn->transaction_type->value) }}</td>
                                        <td class="text-end">{{ number_format((float) $txn->amount, 2) }} {{ $txn->currency }}</td>
                                        <td><span class="badge {{ $txn->status->badgeClass() }}">{{ $txn->status->label() }}</span></td>
                                        <td class="small">{{ $txn->provider_reference ?: '—' }}</td>
                                        <td>{{ $txn->paid_at?->format('M j, Y') ?? $txn->created_at?->format('M j, Y') ?? '—' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-muted">No transactions linked to this invoice yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <h2 class="card-title mb-0">Credit Notes</h2>
                    </div>
                    <div class="card-body border-bottom">
                        @php($creditableAmount = (float) ($creditableAmount ?? 0))
                        @php($creditableByItem = $creditableByItem ?? [])
                        @if (! in_array($invoice->status->value, ['draft', 'void', 'uncollectible'], true) && $creditableAmount > 0.00001)
                            <form method="POST" action="{{ route('platform.subscriptions.credit-notes.store', [$tenant, $invoice]) }}" class="row g-2" data-credit-note-form>
                                @csrf
                                <input type="hidden" name="issue" value="1">
                                <div class="col-md-3">
                                    <label class="form-label">Total amount (optional if per-line)</label>
                                    <input type="number" step="0.01" min="0.01" max="{{ number_format($creditableAmount, 2, '.', '') }}" name="total" class="form-control" value="{{ old('total') }}" placeholder="Auto-sum per line">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Reason</label>
                                    <input type="text" name="reason" class="form-control" value="{{ old('reason') }}" maxlength="500" placeholder="e.g. Billing correction">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Notes</label>
                                    <input type="text" name="notes" class="form-control" value="{{ old('notes') }}" maxlength="1000">
                                </div>
                                <div class="col-md-2 d-flex align-items-end">
                                    <button type="submit" class="btn btn-dark w-100">Issue credit</button>
                                </div>
                                @if ($invoice->items->isNotEmpty())
                                    <div class="col-12">
                                        <div class="border rounded p-2">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <div class="small fw-semibold">Per-line allocation (optional)</div>
                                                <div class="small text-muted">Leave all blank to allocate proportionally across invoice lines</div>
                                            </div>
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
                                                            <tr>
                                                                <td>
                                                                    <div>{{ $item->description }}</div>
                                                                    <div class="text-muted small">{{ ucfirst(str_replace('_', ' ', $item->item_type ?? 'item')) }}</div>
                                                                </td>
                                                                <td class="text-end">{{ number_format((float) $item->line_total, 2) }}</td>
                                                                <td class="text-end">{{ number_format($remaining, 2) }}</td>
                                                                <td class="text-end">
                                                                    <input type="number" step="0.01" min="0" max="{{ number_format($remaining, 2, '.', '') }}" name="item_amounts[{{ $item->id }}]" class="form-control form-control-sm text-end" value="{{ old('item_amounts.'.$item->id) }}" @disabled($remaining <= 0.00001)>
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </form>
                            @if ((float) $invoice->balance_due <= 0.00001)
                                <p class="text-muted small mt-2 mb-0">Invoice is settled; issuing a credit note records refund/credit due (it does not change the invoice balance in this MVP).</p>
                            @endif
                        @else
                            <p class="text-muted mb-0 small">No creditable amount remaining for this invoice (draft/void/uncollectible invoices and fully credited invoices are excluded).</p>
                        @endif
                    </div>
                    <div class="table-responsive">
                        <table class="table mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th>Credit Note #</th>
                                    <th>Status</th>
                                    <th class="text-end">Amount</th>
                                    <th>Issued</th>
                                    <th>Reason</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($creditNotes ?? [] as $creditNote)
                                    <tr>
                                        <td class="fw-semibold">{{ $creditNote->credit_note_number }}</td>
                                        <td><span class="badge {{ $creditNote->status->badgeClass() }}">{{ $creditNote->status->label() }}</span></td>
                                        <td class="text-end">{{ number_format((float) $creditNote->total, 2) }} {{ $creditNote->currency }}</td>
                                        <td>{{ $creditNote->issue_date?->format('M j, Y') ?? '—' }}</td>
                                        <td class="small">{{ $creditNote->reason ?: '—' }}</td>
                                        <td class="text-end"><a href="{{ route('platform.subscriptions.credit-notes.show', [$tenant, $creditNote]) }}" class="btn btn-sm btn-outline-dark">View</a></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-muted">No credit notes for this invoice.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
