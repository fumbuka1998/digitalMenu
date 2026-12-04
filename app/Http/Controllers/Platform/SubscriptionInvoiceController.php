<?php

namespace App\Http\Controllers\Platform;

use App\Enums\SubscriptionInvoiceStatus;
use App\Http\Controllers\Controller;
use App\Models\SubscriptionInvoice;
use App\Models\Tenant;
use App\Support\Subscriptions\SubscriptionCreditLedgerService;
use App\Support\Subscriptions\SubscriptionCreditNoteService;
use App\Support\Subscriptions\SubscriptionInvoiceService;
use App\Support\Tenancy\TenantScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SubscriptionInvoiceController extends Controller
{
    public function __construct(
        protected SubscriptionInvoiceService $invoices,
        protected SubscriptionCreditNoteService $creditNotes,
        protected SubscriptionCreditLedgerService $ledger,
    ) {}

    public function index(): View
    {
        $this->authorize('viewAny', Tenant::class);

        $invoices = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)
            ->with(['tenant', 'subscription.plan'])
            ->latest('id')
            ->paginate(30);

        return view('platform.subscriptions.invoices.index', [
            'invoices' => $invoices,
        ]);
    }

    public function store(Request $request, Tenant $tenant): RedirectResponse
    {
        $this->authorize('viewAny', Tenant::class);

        $tenant = Tenant::withoutGlobalScope(TenantScope::class)->findOrFail($tenant->id);
        $data = $request->validate([
            'issue' => ['nullable', 'boolean'],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $invoice = $this->invoices->ensureForCurrentPeriod($tenant, [
                'issue' => (bool) ($data['issue'] ?? false),
                'due_date' => $data['due_date'] ?? null,
                'notes' => $data['notes'] ?? null,
            ], $request->user());
        } catch (ValidationException $e) {
            return redirect()
                ->route('platform.subscriptions.show', $tenant)
                ->withErrors($e->errors());
        }

        if (! $invoice) {
            return redirect()
                ->route('platform.subscriptions.show', $tenant)
                ->withErrors(['invoice' => 'No current subscription/period found for tenant.']);
        }

        return redirect()
            ->route('platform.subscriptions.invoices.show', [$tenant, $invoice])
            ->with('status', "Invoice {$invoice->invoice_number} ready.");
    }

    public function show(Tenant $tenant, SubscriptionInvoice $invoice): View
    {
        $this->authorize('viewAny', Tenant::class);

        $tenant = Tenant::withoutGlobalScope(TenantScope::class)->findOrFail($tenant->id);
        $invoice = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)
            ->with(['items', 'tenant', 'subscription.plan', 'createdBy'])
            ->findOrFail($invoice->id);

        abort_unless($invoice->tenant_id === $tenant->id, 404);

        if ($invoice->status !== SubscriptionInvoiceStatus::Draft && $invoice->status !== SubscriptionInvoiceStatus::Void) {
            $invoice = $this->invoices->syncPaymentState($invoice);
        }

        $creditNotes = $invoice->creditNotes()
            ->withoutGlobalScope(TenantScope::class)
            ->latest('id')
            ->get();

        return view('platform.subscriptions.invoices.show', [
            'tenant' => $tenant,
            'invoice' => $invoice,
            'invoiceTransactions' => $this->invoices->transactionsFor($invoice),
            'creditNotes' => $creditNotes,
            'creditableAmount' => $this->creditNotes->creditableAmount($invoice),
            'creditableByItem' => $this->creditNotes->remainingCreditableByInvoiceItem($invoice),
            'creditBalance' => $this->ledger->balanceFor($tenant),
        ]);
    }

    public function issue(Request $request, Tenant $tenant, SubscriptionInvoice $invoice): RedirectResponse
    {
        $this->authorize('viewAny', Tenant::class);

        $tenant = Tenant::withoutGlobalScope(TenantScope::class)->findOrFail($tenant->id);
        $invoice = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)->findOrFail($invoice->id);
        abort_unless($invoice->tenant_id === $tenant->id, 404);

        $data = $request->validate([
            'due_date' => ['nullable', 'date'],
        ]);

        try {
            $this->invoices->issue($invoice, $data, $request->user());
        } catch (ValidationException $e) {
            return redirect()
                ->route('platform.subscriptions.invoices.show', [$tenant, $invoice])
                ->withErrors($e->errors());
        }

        return redirect()
            ->route('platform.subscriptions.invoices.show', [$tenant, $invoice])
            ->with('status', 'Invoice issued.');
    }

    public function applyCredit(Request $request, Tenant $tenant, SubscriptionInvoice $invoice): RedirectResponse
    {
        $this->authorize('viewAny', Tenant::class);

        $tenant = Tenant::withoutGlobalScope(TenantScope::class)->findOrFail($tenant->id);
        $invoice = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)->findOrFail($invoice->id);
        abort_unless($invoice->tenant_id === $tenant->id, 404);

        $data = $request->validate([
            'amount' => ['nullable', 'numeric', 'min:0.01'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $result = $this->ledger->applyToInvoice($tenant, $invoice, $data, $request->user());
        } catch (ValidationException $e) {
            return redirect()
                ->route('platform.subscriptions.invoices.show', [$tenant, $invoice])
                ->withErrors($e->errors())
                ->withInput();
        }

        $amount = number_format((float) $result['transaction']->amount, 2);

        return redirect()
            ->route('platform.subscriptions.invoices.show', [$tenant, $invoice])
            ->with('status', "Account credit applied ({$amount} {$result['transaction']->currency}).");
    }

    public function print(Tenant $tenant, SubscriptionInvoice $invoice): View
    {
        $this->authorize('viewAny', Tenant::class);

        [$tenant, $invoice] = $this->resolvePrintable($tenant, $invoice);

        return view('platform.subscriptions.invoices.print', [
            'tenant' => $tenant,
            'invoice' => $invoice,
        ]);
    }

    public function download(Tenant $tenant, SubscriptionInvoice $invoice)
    {
        $this->authorize('viewAny', Tenant::class);

        [$tenant, $invoice] = $this->resolvePrintable($tenant, $invoice);
        $filename = $invoice->invoice_number.'.html';

        return response()
            ->view('platform.subscriptions.invoices.print', [
                'tenant' => $tenant,
                'invoice' => $invoice,
            ])
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('Content-Disposition', 'attachment; filename="'.$filename.'"');
    }

    /**
     * @return array{0: Tenant, 1: SubscriptionInvoice}
     */
    protected function resolvePrintable(Tenant $tenant, SubscriptionInvoice $invoice): array
    {
        $tenant = Tenant::withoutGlobalScope(TenantScope::class)->findOrFail($tenant->id);
        $invoice = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)
            ->with(['items', 'tenant', 'subscription.plan', 'createdBy'])
            ->findOrFail($invoice->id);

        abort_unless($invoice->tenant_id === $tenant->id, 404);

        if ($invoice->status !== SubscriptionInvoiceStatus::Draft && $invoice->status !== SubscriptionInvoiceStatus::Void) {
            $invoice = $this->invoices->syncPaymentState($invoice);
        }

        return [$tenant, $invoice];
    }

    public function void(Request $request, Tenant $tenant, SubscriptionInvoice $invoice): RedirectResponse
    {
        $this->authorize('viewAny', Tenant::class);

        $tenant = Tenant::withoutGlobalScope(TenantScope::class)->findOrFail($tenant->id);
        $invoice = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)->findOrFail($invoice->id);
        abort_unless($invoice->tenant_id === $tenant->id, 404);

        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->invoices->void($invoice, $data, $request->user());
        } catch (ValidationException $e) {
            return redirect()
                ->route('platform.subscriptions.invoices.show', [$tenant, $invoice])
                ->withErrors($e->errors());
        }

        return redirect()
            ->route('platform.subscriptions.invoices.show', [$tenant, $invoice])
            ->with('status', 'Invoice voided.');
    }
}
