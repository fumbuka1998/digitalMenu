<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Concerns\AuthorizesWorkspacePermissions;
use App\Http\Controllers\Controller;
use App\Models\SubscriptionCreditNote;
use App\Models\Tenant;
use App\Support\Tenancy\TenantContext;
use Illuminate\View\View;

class SubscriptionCreditNoteController extends Controller
{
    use AuthorizesWorkspacePermissions;

    public function index(TenantContext $context): View
    {
        $this->authorizePermission('subscriptions.view');

        $tenant = $context->tenant();
        $creditNotes = SubscriptionCreditNote::query()
            ->with(['invoice', 'subscription.plan'])
            ->where('tenant_id', $tenant->id)
            ->whereIn('status', ['issued', 'void'])
            ->latest('id')
            ->get();

        return view('restaurant.subscription.credit-notes.index', [
            'tenant' => $tenant,
            'creditNotes' => $creditNotes,
        ]);
    }

    public function show(Tenant $tenantParam, SubscriptionCreditNote $credit_note, TenantContext $context): View
    {
        $this->authorizePermission('subscriptions.view');

        $tenant = $context->tenant();
        abort_unless($credit_note->tenant_id === $tenant->id, 404);

        $creditNote = SubscriptionCreditNote::query()
            ->with(['invoice', 'subscription.plan', 'items.invoiceItem'])
            ->findOrFail($credit_note->id);

        return view('restaurant.subscription.credit-notes.show', [
            'tenant' => $tenant,
            'creditNote' => $creditNote,
        ]);
    }

    public function print(Tenant $tenantParam, SubscriptionCreditNote $credit_note, TenantContext $context): View
    {
        $this->authorizePermission('subscriptions.view');

        [$tenant, $creditNote] = $this->resolvePrintable($credit_note, $context);

        return view('restaurant.subscription.credit-notes.print', [
            'tenant' => $tenant,
            'creditNote' => $creditNote,
        ]);
    }

    public function download(Tenant $tenantParam, SubscriptionCreditNote $credit_note, TenantContext $context)
    {
        $this->authorizePermission('subscriptions.view');

        [$tenant, $creditNote] = $this->resolvePrintable($credit_note, $context);
        $filename = $creditNote->credit_note_number.'.html';

        return response()
            ->view('restaurant.subscription.credit-notes.print', [
                'tenant' => $tenant,
                'creditNote' => $creditNote,
            ])
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('Content-Disposition', 'attachment; filename="'.$filename.'"');
    }

    /**
     * @return array{0: Tenant, 1: SubscriptionCreditNote}
     */
    protected function resolvePrintable(SubscriptionCreditNote $credit_note, TenantContext $context): array
    {
        $tenant = $context->tenant();
        abort_unless($credit_note->tenant_id === $tenant->id, 404);

        $creditNote = SubscriptionCreditNote::query()
            ->with(['invoice', 'subscription.plan', 'items.invoiceItem'])
            ->findOrFail($credit_note->id);

        return [$tenant, $creditNote];
    }
}
