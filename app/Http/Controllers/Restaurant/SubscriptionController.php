<?php

namespace App\Http\Controllers\Restaurant;

use App\Enums\SubscriptionInvoiceStatus;
use App\Http\Controllers\Concerns\AuthorizesWorkspacePermissions;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\MenuItem;
use App\Models\SubscriptionCreditLedgerEntry;
use App\Models\SubscriptionInvoice;
use App\Models\TenantMembership;
use App\Support\Subscriptions\SubscriptionCreditLedgerService;
use App\Support\Subscriptions\SubscriptionPlanChangeService;
use App\Support\Subscriptions\SubscriptionService;
use App\Support\Tenancy\TenantContext;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    use AuthorizesWorkspacePermissions;

    public function __construct(
        protected SubscriptionService $subscriptions,
        protected SubscriptionCreditLedgerService $ledger,
        protected SubscriptionPlanChangeService $planChanges,
    ) {}

    public function index(TenantContext $context): View
    {
        $this->authorizePermission('subscriptions.view');

        $tenant = $context->tenant();
        $subscription = $this->subscriptions->currentForTenant($tenant);
        $plan = $subscription?->plan;

        $usage = [
            'branches' => Branch::query()->where('tenant_id', $tenant->id)->count(),
            'staff' => TenantMembership::query()
                ->where('tenant_id', $tenant->id)
                ->where('status', 'active')
                ->count(),
            'menu_items' => MenuItem::query()->where('tenant_id', $tenant->id)->count(),
        ];

        $features = $plan
            ? $plan->planFeatures()->with('feature')->get()->sortBy(fn ($pf) => $pf->feature->name ?? '')
            : collect();

        $outstandingInvoices = SubscriptionInvoice::query()
            ->where('tenant_id', $tenant->id)
            ->whereIn('status', [
                SubscriptionInvoiceStatus::Issued->value,
                SubscriptionInvoiceStatus::PartiallyPaid->value,
                SubscriptionInvoiceStatus::Overdue->value,
            ])
            ->orderByDesc('id')
            ->get();

        return view('restaurant.subscription.index', [
            'tenant' => $tenant,
            'subscription' => $subscription,
            'plan' => $plan,
            'usage' => $usage,
            'features' => $features,
            'outstandingInvoices' => $outstandingInvoices,
            'creditBalance' => $this->ledger->balanceFor($tenant),
            'pendingChange' => $subscription ? $this->planChanges->pendingChangeFor($subscription) : null,
        ]);
    }

    public function billing(TenantContext $context): View
    {
        $this->authorizePermission('subscriptions.view');

        $tenant = $context->tenant();
        $subscription = $this->subscriptions->currentForTenant($tenant);

        $transactions = $subscription
            ? $subscription->transactions()->latest('id')->get()
            : collect();

        $outstandingInvoices = SubscriptionInvoice::query()
            ->where('tenant_id', $tenant->id)
            ->whereIn('status', [
                SubscriptionInvoiceStatus::Issued->value,
                SubscriptionInvoiceStatus::PartiallyPaid->value,
                SubscriptionInvoiceStatus::Overdue->value,
            ])
            ->orderByDesc('id')
            ->get();

        $ledgerEntries = SubscriptionCreditLedgerEntry::query()
            ->where('tenant_id', $tenant->id)
            ->latest('id')
            ->limit(50)
            ->get();

        return view('restaurant.subscription.billing', [
            'tenant' => $tenant,
            'subscription' => $subscription,
            'transactions' => $transactions,
            'outstandingInvoices' => $outstandingInvoices,
            'creditBalance' => $this->ledger->balanceFor($tenant),
            'ledgerEntries' => $ledgerEntries,
        ]);
    }
}
