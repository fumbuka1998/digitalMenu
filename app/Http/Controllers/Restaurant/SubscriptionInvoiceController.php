<?php

namespace App\Http\Controllers\Restaurant;

use App\Enums\SubscriptionCreditNoteStatus;
use App\Enums\SubscriptionInvoiceStatus;
use App\Http\Controllers\Concerns\AuthorizesWorkspacePermissions;
use App\Http\Controllers\Controller;
use App\Models\SubscriptionInvoice;
use App\Models\Tenant;
use App\Support\Subscriptions\SubscriptionCreditLedgerService;
use App\Support\Subscriptions\SubscriptionInvoiceService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SubscriptionInvoiceController extends Controller
{
    use AuthorizesWorkspacePermissions;

    public function __construct(
        protected SubscriptionInvoiceService $invoices,
        protected SubscriptionCreditLedgerService $ledger,
    ) {}

    public function index(TenantContext $context): View
    {
        $this->authorizePermission('subscriptions.view');

        $tenant = $context->tenant();
        $invoices = SubscriptionInvoice::query()
            ->with(['subscription.plan'])
            ->where('tenant_id', $tenant->id)
            ->whereIn('status', [
                SubscriptionInvoiceStatus::Issued->value,
                SubscriptionInvoiceStatus::PartiallyPaid->value,
                SubscriptionInvoiceStatus::Paid->value,
                SubscriptionInvoiceStatus::Overdue->value,
                SubscriptionInvoiceStatus::Void->value,
            ])
            ->latest('id')
            ->get();

        return view('restaurant.subscription.invoices.index', [
            'tenant' => $tenant,
            'invoices' => $invoices,
            'creditBalance' => $this->ledger->balanceFor($tenant),
        ]);
    }

    public function show(Tenant $tenantParam, SubscriptionInvoice $invoice, TenantContext $context): View
    {
        $this->authorizePermission('subscriptions.view');

        $tenant = $context->tenant();
        abort_unless($invoice->tenant_id === $tenant->id, 404);

        $invoice = SubscriptionInvoice::query()
            ->with(['items', 'subscription.plan'])
            ->findOrFail($invoice->id);

        if (! in_array($invoice->status, [SubscriptionInvoiceStatus::Draft, SubscriptionInvoiceStatus::Void], true)) {
            $invoice = $this->invoices->syncPaymentState($invoice);
        }

        $creditNotes = $invoice->creditNotes()
            ->whereIn('status', [SubscriptionCreditNoteStatus::Issued->value, SubscriptionCreditNoteStatus::Void->value])
            ->latest('id')
            ->get();

        return view('restaurant.subscription.invoices.show', [
            'tenant' => $tenant,
            'invoice' => $invoice,
            'invoiceTransactions' => $this->invoices->transactionsFor($invoice),
            'creditNotes' => $creditNotes,
            'creditBalance' => $this->ledger->balanceFor($tenant),
        ]);
    }

    public function print(Tenant $tenantParam, SubscriptionInvoice $invoice, TenantContext $context): View
    {
        $this->authorizePermission('subscriptions.view');

        [$tenant, $invoice] = $this->resolvePrintable($tenantParam, $invoice, $context);

        return view('restaurant.subscription.invoices.print', [
            'tenant' => $tenant,
            'invoice' => $invoice,
        ]);
    }

    public function download(Tenant $tenantParam, SubscriptionInvoice $invoice, TenantContext $context)
    {
        $this->authorizePermission('subscriptions.view');

        [$tenant, $invoice] = $this->resolvePrintable($tenantParam, $invoice, $context);
        $filename = $invoice->invoice_number.'.html';

        return response()
            ->view('restaurant.subscription.invoices.print', [
                'tenant' => $tenant,
                'invoice' => $invoice,
            ])
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('Content-Disposition', 'attachment; filename="'.$filename.'"');
    }

    /**
     * @return array{0: Tenant, 1: SubscriptionInvoice}
     */
    protected function resolvePrintable(Tenant $tenantParam, SubscriptionInvoice $invoice, TenantContext $context): array
    {
        $tenant = $context->tenant();
        abort_unless($invoice->tenant_id === $tenant->id, 404);

        $invoice = SubscriptionInvoice::query()
            ->with(['items', 'subscription.plan'])
            ->findOrFail($invoice->id);

        if (! in_array($invoice->status, [SubscriptionInvoiceStatus::Draft, SubscriptionInvoiceStatus::Void], true)) {
            $invoice = $this->invoices->syncPaymentState($invoice);
        }

        return [$tenant, $invoice];
    }

    public function submitPayment(Request $request, Tenant $tenantParam, SubscriptionInvoice $invoice, TenantContext $context): RedirectResponse
    {
        $this->authorizePermission('subscriptions.manage');

        $tenant = $context->tenant();
        abort_unless($invoice->tenant_id === $tenant->id, 404);
        abort_unless(in_array($invoice->status, [
            SubscriptionInvoiceStatus::Issued,
            SubscriptionInvoiceStatus::PartiallyPaid,
            SubscriptionInvoiceStatus::Overdue,
        ], true), 404);

        $data = $request->validate([
            'amount' => ['nullable', 'numeric', 'min:0.01'],
            'payment_provider' => ['nullable', 'string', 'max:60'],
            'provider_reference' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $transaction = $this->invoices->submitPayment($invoice, $data, $request->user());
        } catch (ValidationException $e) {
            return redirect()
                ->to('/'.$tenant->slug.'/subscription/invoices/'.$invoice->public_id)
                ->withErrors($e->errors())
                ->withInput();
        }

        return redirect()
            ->to('/'.$tenant->slug.'/subscription/invoices/'.$invoice->public_id)
            ->with('status', "Payment submitted ({$transaction->transaction_number}) and pending verification.");
    }

    public function applyCredit(Request $request, Tenant $tenantParam, SubscriptionInvoice $invoice, TenantContext $context): RedirectResponse
    {
        $this->authorizePermission('subscriptions.manage');

        $tenant = $context->tenant();
        abort_unless($invoice->tenant_id === $tenant->id, 404);
        abort_unless(in_array($invoice->status, [
            SubscriptionInvoiceStatus::Issued,
            SubscriptionInvoiceStatus::PartiallyPaid,
            SubscriptionInvoiceStatus::Overdue,
        ], true), 404);

        $data = $request->validate([
            'amount' => ['nullable', 'numeric', 'min:0.01'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $result = $this->ledger->applyToInvoice($tenant, $invoice, $data, $request->user());
        } catch (ValidationException $e) {
            return redirect()
                ->to('/'.$tenant->slug.'/subscription/invoices/'.$invoice->public_id)
                ->withErrors($e->errors())
                ->withInput();
        }

        $amount = number_format((float) $result['transaction']->amount, 2);

        return redirect()
            ->to('/'.$tenant->slug.'/subscription/invoices/'.$invoice->public_id)
            ->with('status', "Account credit applied ({$amount} {$result['transaction']->currency}).");
    }
}
