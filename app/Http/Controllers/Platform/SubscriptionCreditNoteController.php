<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionCreditNote;
use App\Models\SubscriptionInvoice;
use App\Models\Tenant;
use App\Support\Subscriptions\SubscriptionCreditNoteService;
use App\Support\Tenancy\TenantScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SubscriptionCreditNoteController extends Controller
{
    public function __construct(protected SubscriptionCreditNoteService $creditNotes) {}

    public function store(Request $request, Tenant $tenant, SubscriptionInvoice $invoice): RedirectResponse
    {
        $this->authorize('viewAny', Tenant::class);

        $tenant = Tenant::withoutGlobalScope(TenantScope::class)->findOrFail($tenant->id);
        $invoice = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)->findOrFail($invoice->id);
        abort_unless($invoice->tenant_id === $tenant->id, 404);

        $data = $request->validate([
            'total' => ['nullable', 'numeric', 'min:0.01', 'required_without:item_amounts'],
            'item_amounts' => ['nullable', 'array'],
            'item_amounts.*' => ['nullable', 'numeric', 'min:0'],
            'reason' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'issue' => ['nullable', 'boolean'],
        ]);

        try {
            $creditNote = $this->creditNotes->createForInvoice($invoice, [
                'total' => $data['total'] ?? null,
                'item_amounts' => $data['item_amounts'] ?? null,
                'reason' => $data['reason'] ?? null,
                'notes' => $data['notes'] ?? null,
                'issue' => (bool) ($data['issue'] ?? false),
            ], $request->user());
        } catch (ValidationException $e) {
            return redirect()
                ->route('platform.subscriptions.invoices.show', [$tenant, $invoice])
                ->withErrors($e->errors(), 'creditNote')
                ->withInput();
        }

        $status = $creditNote->status->value === 'issued' ? 'issued' : 'created';

        return redirect()
            ->route('platform.subscriptions.credit-notes.show', [$tenant, $creditNote])
            ->with('status', "Credit note {$creditNote->credit_note_number} {$status}.");
    }

    public function show(Tenant $tenant, SubscriptionCreditNote $credit_note): View
    {
        $this->authorize('viewAny', Tenant::class);

        $tenant = Tenant::withoutGlobalScope(TenantScope::class)->findOrFail($tenant->id);
        $creditNote = SubscriptionCreditNote::withoutGlobalScope(TenantScope::class)
            ->with(['invoice.items', 'tenant', 'subscription.plan', 'createdBy', 'items.invoiceItem'])
            ->findOrFail($credit_note->id);

        abort_unless($creditNote->tenant_id === $tenant->id, 404);

        $invoice = $creditNote->invoice;
        $creditableAmount = $invoice ? $this->creditNotes->creditableAmount($invoice) : 0.0;
        $creditableByItem = $invoice ? $this->creditNotes->remainingCreditableByInvoiceItem($invoice) : [];

        return view('platform.subscriptions.credit-notes.show', [
            'tenant' => $tenant,
            'creditNote' => $creditNote,
            'invoice' => $invoice,
            'creditableAmount' => $creditableAmount,
            'creditableByItem' => $creditableByItem,
        ]);
    }

    public function issue(Request $request, Tenant $tenant, SubscriptionCreditNote $credit_note): RedirectResponse
    {
        $this->authorize('viewAny', Tenant::class);

        $tenant = Tenant::withoutGlobalScope(TenantScope::class)->findOrFail($tenant->id);
        $creditNote = SubscriptionCreditNote::withoutGlobalScope(TenantScope::class)->findOrFail($credit_note->id);
        abort_unless($creditNote->tenant_id === $tenant->id, 404);

        try {
            $this->creditNotes->issue($creditNote, $request->user());
        } catch (ValidationException $e) {
            return redirect()
                ->route('platform.subscriptions.credit-notes.show', [$tenant, $creditNote])
                ->withErrors($e->errors(), 'creditNote');
        }

        return redirect()
            ->route('platform.subscriptions.credit-notes.show', [$tenant, $creditNote])
            ->with('status', 'Credit note issued.');
    }

    public function update(Request $request, Tenant $tenant, SubscriptionCreditNote $credit_note): RedirectResponse
    {
        $this->authorize('viewAny', Tenant::class);

        $tenant = Tenant::withoutGlobalScope(TenantScope::class)->findOrFail($tenant->id);
        $creditNote = SubscriptionCreditNote::withoutGlobalScope(TenantScope::class)->findOrFail($credit_note->id);
        abort_unless($creditNote->tenant_id === $tenant->id, 404);

        $data = $request->validate([
            'total' => ['nullable', 'numeric', 'min:0.01', 'required_without:item_amounts'],
            'item_amounts' => ['nullable', 'array'],
            'item_amounts.*' => ['nullable', 'numeric', 'min:0'],
            'reason' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'issue' => ['nullable', 'boolean'],
        ]);

        try {
            $creditNote = $this->creditNotes->updateDraft($creditNote, [
                'total' => $data['total'] ?? null,
                'item_amounts' => $data['item_amounts'] ?? null,
                'reason' => $data['reason'] ?? null,
                'notes' => $data['notes'] ?? null,
                'issue' => (bool) ($data['issue'] ?? false),
            ], $request->user());
        } catch (ValidationException $e) {
            return redirect()
                ->route('platform.subscriptions.credit-notes.show', [$tenant, $creditNote])
                ->withErrors($e->errors(), 'creditNote')
                ->withInput();
        }

        $status = $creditNote->status->value === 'issued' ? 'issued' : 'updated';

        return redirect()
            ->route('platform.subscriptions.credit-notes.show', [$tenant, $creditNote])
            ->with('status', "Credit note {$creditNote->credit_note_number} {$status}.");
    }

    public function void(Request $request, Tenant $tenant, SubscriptionCreditNote $credit_note): RedirectResponse
    {
        $this->authorize('viewAny', Tenant::class);

        $tenant = Tenant::withoutGlobalScope(TenantScope::class)->findOrFail($tenant->id);
        $creditNote = SubscriptionCreditNote::withoutGlobalScope(TenantScope::class)->findOrFail($credit_note->id);
        abort_unless($creditNote->tenant_id === $tenant->id, 404);

        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->creditNotes->void($creditNote, $data, $request->user());
        } catch (ValidationException $e) {
            return redirect()
                ->route('platform.subscriptions.credit-notes.show', [$tenant, $creditNote])
                ->withErrors($e->errors(), 'creditNote');
        }

        return redirect()
            ->route('platform.subscriptions.credit-notes.show', [$tenant, $creditNote])
            ->with('status', 'Credit note voided.');
    }

    public function print(Tenant $tenant, SubscriptionCreditNote $credit_note): View
    {
        $this->authorize('viewAny', Tenant::class);

        [$tenant, $creditNote] = $this->resolvePrintable($tenant, $credit_note);

        return view('platform.subscriptions.credit-notes.print', [
            'tenant' => $tenant,
            'creditNote' => $creditNote,
        ]);
    }

    public function download(Tenant $tenant, SubscriptionCreditNote $credit_note)
    {
        $this->authorize('viewAny', Tenant::class);

        [$tenant, $creditNote] = $this->resolvePrintable($tenant, $credit_note);
        $filename = $creditNote->credit_note_number.'.html';

        return response()
            ->view('platform.subscriptions.credit-notes.print', [
                'tenant' => $tenant,
                'creditNote' => $creditNote,
            ])
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('Content-Disposition', 'attachment; filename="'.$filename.'"');
    }

    /**
     * @return array{0: Tenant, 1: SubscriptionCreditNote}
     */
    protected function resolvePrintable(Tenant $tenant, SubscriptionCreditNote $credit_note): array
    {
        $tenant = Tenant::withoutGlobalScope(TenantScope::class)->findOrFail($tenant->id);
        $creditNote = SubscriptionCreditNote::withoutGlobalScope(TenantScope::class)
            ->with(['invoice', 'tenant', 'subscription.plan', 'createdBy', 'items.invoiceItem'])
            ->findOrFail($credit_note->id);

        abort_unless($creditNote->tenant_id === $tenant->id, 404);

        return [$tenant, $creditNote];
    }
}
