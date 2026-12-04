@extends('layouts.restaurant')

@section('title', 'Invoice '.$invoice->invoice_number)
@section('page-title', 'Invoice '.$invoice->invoice_number)
@section('page-subtitle', 'Subscription billing invoice details.')

@section('content')
    <div class="col-12">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        <div class="mb-3 d-flex gap-2">
            <a href="{{ '/'.$tenant->slug.'/subscription/invoices' }}" class="btn btn-outline-secondary btn-sm">&larr; All invoices</a>
            <a href="{{ '/'.$tenant->slug.'/subscription/billing' }}" class="btn btn-outline-secondary btn-sm">Billing history</a>
            <a href="{{ '/'.$tenant->slug.'/subscription/invoices/'.$invoice->public_id.'/print' }}" target="_blank" class="btn btn-outline-primary btn-sm">Print</a>
            <a href="{{ '/'.$tenant->slug.'/subscription/invoices/'.$invoice->public_id.'/download' }}" class="btn btn-outline-secondary btn-sm">Download</a>
        </div>

        @if ($invoice->status === \App\Enums\SubscriptionInvoiceStatus::Overdue)
            <div class="alert alert-danger mb-3">This invoice is overdue. Please submit payment and ensure it is verified to avoid or resolve service interruption.</div>
        @elseif (in_array($invoice->status, [\App\Enums\SubscriptionInvoiceStatus::Issued, \App\Enums\SubscriptionInvoiceStatus::PartiallyPaid], true) && (float) $invoice->balance_due > 0)
            <div class="alert alert-warning mb-3">Outstanding balance: {{ number_format((float) $invoice->balance_due, 2) }} {{ $invoice->currency }}. Submitted payments remain pending until verified by the platform.</div>
        @endif

        <div class="card mb-3">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h2 class="card-title mb-0">Invoice Details</h2>
                <span class="badge {{ $invoice->status->badgeClass() }}">{{ $invoice->status->label() }}</span>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <dl class="row small mb-0">
                            <dt class="col-5 text-muted">Invoice #</dt>
                            <dd class="col-7 fw-semibold">{{ $invoice->invoice_number }}</dd>
                            <dt class="col-5 text-muted">Plan</dt>
                            <dd class="col-7">{{ $invoice->subscription?->plan?->name ?? '—' }}</dd>
                            <dt class="col-5 text-muted">Issue date</dt>
                            <dd class="col-7">{{ $invoice->issue_date?->format('M j, Y') ?? '—' }}</dd>
                            <dt class="col-5 text-muted">Due date</dt>
                            <dd class="col-7">{{ $invoice->due_date?->format('M j, Y') ?? '—' }}</dd>
                            <dt class="col-5 text-muted">Billing period</dt>
                            <dd class="col-7">{{ $invoice->billing_period_start?->format('M j, Y') ?? '—' }} — {{ $invoice->billing_period_end?->format('M j, Y') ?? '—' }}</dd>
                        </dl>
                    </div>
                    <div class="col-md-6">
                        <dl class="row small mb-0">
                            <dt class="col-5 text-muted">Subtotal</dt>
                            <dd class="col-7">{{ number_format((float) $invoice->subtotal, 2) }} {{ $invoice->currency }}</dd>
                            <dt class="col-5 text-muted">Total</dt>
                            <dd class="col-7 fw-semibold">{{ number_format((float) $invoice->total, 2) }} {{ $invoice->currency }}</dd>
                            <dt class="col-5 text-muted">Amount paid</dt>
                            <dd class="col-7">{{ number_format((float) $invoice->amount_paid, 2) }} {{ $invoice->currency }}</dd>
                            <dt class="col-5 text-muted">Balance due</dt>
                            <dd class="col-7">{{ number_format((float) $invoice->balance_due, 2) }} {{ $invoice->currency }}</dd>
                        </dl>
                    </div>
                </div>
                @if ($invoice->notes)
                    <hr>
                    <p class="mb-0"><strong>Notes:</strong> {{ $invoice->notes }}</p>
                @endif
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><h2 class="card-title mb-0">Line Items</h2></div>
            <div class="table-responsive">
                <table class="table mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Description</th>
                            <th class="text-end">Qty</th>
                            <th class="text-end">Unit price</th>
                            <th class="text-end">Line total</th>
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
            <div class="card-header"><h2 class="card-title mb-0">Payment Submissions / Transactions</h2></div>
            <div class="table-responsive">
                <table class="table mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Transaction #</th>
                            <th>Type</th>
                            <th class="text-end">Amount</th>
                            <th>Status</th>
                            <th>Provider</th>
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
                                <td>{{ $txn->payment_provider ?: '—' }}</td>
                                <td class="small">{{ $txn->provider_reference ?: '—' }}</td>
                                <td>{{ $txn->paid_at?->format('M j, Y') ?? $txn->created_at?->format('M j, Y') ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-muted">No payment transactions linked to this invoice yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h2 class="card-title mb-0">Credit Notes</h2>
                <a href="{{ '/'.$tenant->slug.'/subscription/credit-notes' }}" class="btn btn-outline-secondary btn-sm">All credit notes</a>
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
                                <td class="text-end"><a href="{{ '/'.$tenant->slug.'/subscription/credit-notes/'.$creditNote->public_id }}" class="btn btn-sm btn-outline-dark">View</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-muted">No credit notes for this invoice.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @php
            $canSubmitPayment = in_array($invoice->status, [
                \App\Enums\SubscriptionInvoiceStatus::Issued,
                \App\Enums\SubscriptionInvoiceStatus::PartiallyPaid,
                \App\Enums\SubscriptionInvoiceStatus::Overdue,
            ], true) && (float) $invoice->balance_due > 0.00001;
            $creditBalanceAmount = (float) (($creditBalance['balance'] ?? 0));
            $creditBalanceCurrency = $creditBalance['currency'] ?? $invoice->currency;
            $canApplyCredit = $canSubmitPayment && $creditBalanceAmount > 0.00001;
            $maxApply = $canApplyCredit ? min($creditBalanceAmount, (float) $invoice->balance_due) : 0;
        @endphp

        <div class="card mb-3">
            <div class="card-header"><h2 class="card-title mb-0">Account Credit</h2></div>
            <div class="card-body">
                <p class="mb-2">Available credit balance: <strong>{{ number_format($creditBalanceAmount, 2) }} {{ $creditBalanceCurrency }}</strong></p>
                @can('subscriptions.manage')
                    @if ($canApplyCredit)
                        <form method="POST" action="{{ '/'.$tenant->slug.'/subscription/invoices/'.$invoice->public_id.'/apply-credit' }}" class="row g-3">
                            @csrf
                            <div class="col-md-3">
                                <label class="form-label">Amount ({{ $invoice->currency }})</label>
                                <input type="number" step="0.01" min="0.01" max="{{ number_format($maxApply, 2, '.', '') }}" name="amount" class="form-control" value="{{ old('amount', number_format($maxApply, 2, '.', '')) }}">
                            </div>
                            <div class="col-md-9">
                                <label class="form-label">Notes (optional)</label>
                                <input type="text" name="notes" class="form-control" value="{{ old('notes') }}" maxlength="500" placeholder="Reason/note">
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-outline-dark">Apply account credit</button>
                                <span class="text-muted small ms-2">Applied immediately and reduces invoice balance.</span>
                            </div>
                        </form>
                    @elseif ($canSubmitPayment)
                        <p class="text-muted small mb-0">No available account credit to apply to this invoice.</p>
                    @else
                        <p class="text-muted small mb-0">Credit can be applied only to invoices with an outstanding balance.</p>
                    @endif
                @else
                    <p class="text-muted small mb-0">You need subscription management permission to apply account credit.</p>
                @endcan
            </div>
        </div>

        @can('subscriptions.manage')
            @if ($canSubmitPayment)
                <div class="card">
                    <div class="card-header"><h2 class="card-title mb-0">Submit Payment (Manual)</h2></div>
                    <div class="card-body">
                        <p class="text-muted small mb-3">Submit payment details for this invoice. Payment will be recorded as pending until verified by the platform; invoice balance updates after verification/sync.</p>
                        <form method="POST" action="{{ '/'.$tenant->slug.'/subscription/invoices/'.$invoice->public_id.'/pay' }}" class="row g-3">
                            @csrf
                            <div class="col-md-3">
                                <label class="form-label">Amount ({{ $invoice->currency }})</label>
                                <input type="number" step="0.01" min="0.01" max="{{ number_format((float) $invoice->balance_due, 2, '.', '') }}" name="amount" class="form-control" value="{{ old('amount', number_format((float) $invoice->balance_due, 2, '.', '')) }}" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Payment method/provider</label>
                                <input type="text" name="payment_provider" class="form-control" value="{{ old('payment_provider') }}" placeholder="e.g. bank transfer, m-pesa" maxlength="60">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Provider reference</label>
                                <input type="text" name="provider_reference" class="form-control" value="{{ old('provider_reference') }}" placeholder="Transaction/reference ID" maxlength="150">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Notes (optional)</label>
                                <textarea name="notes" class="form-control" rows="2" maxlength="1000" placeholder="Any details to help verification">{{ old('notes') }}</textarea>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-dark">Submit payment</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif
        @endcan
    </div>
@endsection
