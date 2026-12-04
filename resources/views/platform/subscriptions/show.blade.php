@extends('layouts.platform')

@section('title', 'Subscription Details')
@section('page-title', 'Subscription: '.$tenant->name)
@section('page-subtitle', 'Manage subscription transactions and billing records.')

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

        <div class="mb-3">
            <a href="{{ route('platform.subscriptions.index') }}" class="btn btn-outline-secondary btn-sm">&larr; Back to subscriptions</a>
        </div>

        <div class="row g-3">
            <div class="col-lg-5">
                <div class="card h-100">
                    <div class="card-header"><h2 class="card-title mb-0">Current Subscription</h2></div>
                    <div class="card-body">
                        @if (! $subscription)
                            <p class="text-muted mb-0">No subscription assigned to this tenant. Assign one from the subscriptions list first.</p>
                        @else
                            <dl class="row mb-0 small">
                                <dt class="col-5 text-muted">Plan</dt>
                                <dd class="col-7">{{ $subscription->plan?->name ?? '—' }}</dd>

                                <dt class="col-5 text-muted">Status</dt>
                                <dd class="col-7"><span class="badge {{ $subscription->status->badgeClass() }}">{{ $subscription->status->label() }}</span></dd>

                                <dt class="col-5 text-muted">Billing cycle</dt>
                                <dd class="col-7">{{ ucfirst($subscription->billing_cycle->value) }}</dd>

                                <dt class="col-5 text-muted">Price</dt>
                                <dd class="col-7">{{ number_format((float) $subscription->price_amount, 2) }} {{ $subscription->currency }}</dd>

                                <dt class="col-5 text-muted">Period</dt>
                                <dd class="col-7">{{ $subscription->current_period_starts_at?->format('M j, Y') ?? '—' }} — {{ $subscription->current_period_ends_at?->format('M j, Y') ?? '—' }}</dd>

                                <dt class="col-5 text-muted">Trial ends</dt>
                                <dd class="col-7">{{ $subscription->trial_ends_at?->format('M j, Y') ?? '—' }}</dd>

                                <dt class="col-5 text-muted">Grace ends</dt>
                                <dd class="col-7">{{ $subscription->grace_ends_at?->format('M j, Y') ?? '—' }}</dd>

                                <dt class="col-5 text-muted">Pending downgrade</dt>
                                <dd class="col-7">
                                    @if (($pendingChange ?? null))
                                        {{ $pendingChange->toPlan?->name ?? 'Unknown plan' }}
                                        <small class="d-block text-muted">Effective {{ $pendingChange->effective_at?->format('M j, Y g:i A') ?? '—' }}</small>
                                    @else
                                        None
                                    @endif
                                </dd>
                            </dl>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card h-100">
                    <div class="card-header"><h2 class="card-title mb-0">Record Transaction</h2></div>
                    <div class="card-body">
                        @if (! $subscription)
                            <p class="text-muted mb-0">A subscription is required before recording transactions.</p>
                        @else
                            <form method="POST" action="{{ route('platform.subscriptions.transactions.store', $tenant) }}" class="row g-3">
                                @csrf
                                <div class="col-md-4">
                                    <label class="form-label">Type</label>
                                    <select name="transaction_type" class="form-select" required>
                                        @foreach ($transactionTypes as $type)
                                            <option value="{{ $type->value }}" @selected(old('transaction_type') === $type->value)>{{ ucfirst($type->value) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Amount</label>
                                    <input type="number" step="0.01" min="0.01" name="amount" class="form-control" value="{{ old('amount', $subscription->price_amount) }}" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Currency</label>
                                    <input type="text" name="currency" maxlength="3" class="form-control" value="{{ old('currency', $subscription->currency) }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Status</label>
                                    <select name="status" class="form-select" required>
                                        @foreach ($transactionStatuses as $status)
                                            <option value="{{ $status->value }}" @selected(old('status', 'pending') === $status->value)>{{ $status->label() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Provider</label>
                                    <input type="text" name="payment_provider" class="form-control" value="{{ old('payment_provider') }}" placeholder="e.g. bank, m-pesa">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Provider reference</label>
                                    <input type="text" name="provider_reference" class="form-control" value="{{ old('provider_reference') }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Paid at</label>
                                    <input type="date" name="paid_at" class="form-control" value="{{ old('paid_at') }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Adjustment direction</label>
                                    <select name="adjustment_direction" class="form-select">
                                        <option value="credit" @selected(old('adjustment_direction', 'credit') === 'credit')>Credit (reduce balance)</option>
                                        <option value="debit" @selected(old('adjustment_direction') === 'debit')>Debit (increase balance impact)</option>
                                    </select>
                                    <div class="form-text">Used when type is adjustment.</div>
                                </div>
                                <div class="col-md-8">
                                    <label class="form-label">Link to invoice (optional)</label>
                                    <select name="invoice_public_id" class="form-select">
                                        <option value="">— None —</option>
                                        @foreach (($invoices ?? collect()) as $inv)
                                            <option value="{{ $inv->public_id }}" @selected(old('invoice_public_id') === $inv->public_id)>
                                                {{ $inv->invoice_number }} · {{ $inv->status->label() }} · {{ number_format((float) $inv->balance_due, 2) }} due
                                            </option>
                                        @endforeach
                                    </select>
                                    <div class="form-text">Linking a charge/renewal/refund/adjustment to an invoice enables automatic invoice settlement/reconciliation on success.</div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Reason / notes (optional)</label>
                                    <input type="text" name="reason" class="form-control" value="{{ old('reason') }}" maxlength="500" placeholder="Reason for refund/adjustment or reconciliation note">
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-dark">Record transaction</button>
                                </div>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h2 class="card-title mb-0">Subscription Invoices</h2>
                @if ($subscription)
                    <form method="POST" action="{{ route('platform.subscriptions.invoices.store', $tenant) }}" class="d-flex gap-2 align-items-center m-0">
                        @csrf
                        <input type="hidden" name="issue" value="1">
                        <button type="submit" class="btn btn-sm btn-dark">Generate &amp; Issue Invoice</button>
                        <a href="{{ route('platform.subscriptions.invoices.index') }}" class="btn btn-sm btn-outline-secondary">All invoices</a>
                    </form>
                @endif
            </div>
            <div class="table-responsive">
                <table class="table mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Invoice #</th>
                            <th>Status</th>
                            <th>Period</th>
                            <th class="text-end">Total</th>
                            <th class="text-end">Balance</th>
                            <th>Due</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse (($invoices ?? collect()) as $invoice)
                            <tr>
                                <td class="fw-semibold">{{ $invoice->invoice_number }}</td>
                                <td><span class="badge {{ $invoice->status->badgeClass() }}">{{ $invoice->status->label() }}</span></td>
                                <td class="small">{{ $invoice->billing_period_start?->format('M j, Y') ?? '—' }} — {{ $invoice->billing_period_end?->format('M j, Y') ?? '—' }}</td>
                                <td class="text-end">{{ number_format((float) $invoice->total, 2) }} {{ $invoice->currency }}</td>
                                <td class="text-end">{{ number_format((float) $invoice->balance_due, 2) }} {{ $invoice->currency }}</td>
                                <td>{{ $invoice->due_date?->format('M j, Y') ?? '—' }}</td>
                                <td class="text-end"><a href="{{ route('platform.subscriptions.invoices.show', [$tenant, $invoice]) }}" class="btn btn-sm btn-outline-dark">View</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-muted">No invoices for this subscription yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h2 class="card-title mb-0">Account Credit Ledger</h2>
                <span class="badge bg-light text-dark border">Balance: {{ number_format((float) (($creditBalance['balance'] ?? 0)), 2) }} {{ $creditBalance['currency'] ?? ($subscription?->currency ?? 'TZS') }}</span>
            </div>
            <div class="table-responsive">
                <table class="table mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Type</th>
                            <th class="text-end">Amount</th>
                            <th class="text-end">Balance after</th>
                            <th>Description</th>
                            <th>Invoice</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse (($ledgerEntries ?? collect()) as $entry)
                            <tr>
                                <td>{{ $entry->created_at?->format('M j, Y H:i') ?? '—' }}</td>
                                <td><span class="badge bg-light text-dark border">{{ str_replace('_', ' ', $entry->entry_type) }}</span></td>
                                <td class="text-end {{ (float) $entry->amount >= 0 ? 'text-success' : 'text-danger' }}">{{ (float) $entry->amount >= 0 ? '+' : '' }}{{ number_format((float) $entry->amount, 2) }} {{ $entry->currency }}</td>
                                <td class="text-end">{{ number_format((float) $entry->balance_after, 2) }} {{ $entry->currency }}</td>
                                <td class="small">{{ $entry->description ?: '—' }}</td>
                                <td class="small">{{ $entry->invoice?->invoice_number ?? ($entry->metadata['invoice_number'] ?? '—') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-muted">No credit ledger entries yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header"><h2 class="card-title mb-0">Transaction History</h2></div>
            <div class="table-responsive">
                <table class="table mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Transaction #</th>
                            <th>Type</th>
                            <th class="text-end">Amount</th>
                            <th>Status</th>
                            <th>Provider</th>
                            <th>Invoice</th>
                            <th>Reference</th>
                            <th>Paid at</th>
                            <th>Update</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($transactions as $txn)
                            <tr>
                                <td class="fw-semibold">{{ $txn->transaction_number }}</td>
                                <td><span class="badge bg-light text-dark border">{{ ucfirst($txn->transaction_type->value) }}</span></td>
                                <td class="text-end">{{ number_format((float) $txn->amount, 2) }} {{ $txn->currency }}</td>
                                <td><span class="badge {{ $txn->status->badgeClass() }}">{{ $txn->status->label() }}</span></td>
                                <td>{{ $txn->payment_provider ?: '—' }}</td>
                                <td class="small">{{ $txn->metadata['invoice_number'] ?? '—' }}</td>
                                <td class="small">{{ $txn->provider_reference ?: '—' }}</td>
                                <td>{{ $txn->paid_at?->format('M j, Y') ?? '—' }}</td>
                                <td>
                                    <form method="POST" action="{{ route('platform.subscriptions.transactions.update', [$tenant, $txn]) }}" class="d-flex gap-1 align-items-center flex-wrap">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" class="form-select form-select-sm" style="width:auto">
                                            @foreach ($transactionStatuses as $status)
                                                <option value="{{ $status->value }}" @selected($txn->status === $status)>{{ $status->label() }}</option>
                                            @endforeach
                                        </select>
                                        <input type="text" name="provider_reference" class="form-control form-control-sm" style="width:120px" placeholder="Ref" value="{{ $txn->provider_reference }}">
                                        <button type="submit" class="btn btn-sm btn-outline-dark">Save</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-muted">No transactions recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
