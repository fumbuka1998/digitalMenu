<?php

namespace App\Http\Controllers\Platform;

use App\Enums\BillingCycle;
use App\Enums\SubscriptionStatus;
use App\Enums\SubscriptionTransactionStatus;
use App\Enums\SubscriptionTransactionType;
use App\Http\Controllers\Controller;
use App\Models\SubscriptionChange;
use App\Models\SubscriptionCreditLedgerEntry;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionTransaction;
use App\Models\Tenant;
use App\Support\Subscriptions\SubscriptionCreditLedgerService;
use App\Support\Subscriptions\SubscriptionPlanChangeService;
use App\Support\Subscriptions\SubscriptionService;
use App\Support\Tenancy\TenantScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function __construct(
        protected SubscriptionService $subscriptions,
        protected SubscriptionCreditLedgerService $ledger,
        protected SubscriptionPlanChangeService $planChanges,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Tenant::class);

        $tenants = Tenant::withoutGlobalScope(TenantScope::class)
            ->with(['subscriptions' => fn ($q) => $q->withoutGlobalScope(TenantScope::class)
                ->canonical()
                ->with('plan')
                ->orderByDesc('id')])
            ->orderBy('name')
            ->get()
            ->map(function (Tenant $tenant) {
                $tenant->setRelation('current_subscription', $tenant->subscriptions->first());

                return $tenant;
            });

        $canonicalSubscriptionIds = $tenants->pluck('current_subscription.id')->filter()->all();
        $pendingChanges = SubscriptionChange::withoutGlobalScope(TenantScope::class)
            ->whereIn('subscription_id', $canonicalSubscriptionIds)
            ->scheduled()
            ->orderByDesc('id')
            ->get()
            ->keyBy('subscription_id');

        foreach ($tenants as $tenant) {
            $canonical = $tenant->current_subscription;
            $tenant->setRelation('pending_subscription_change', $canonical ? $pendingChanges->get($canonical->id) : null);
        }

        $plans = SubscriptionPlan::query()->active()->ordered()->get();

        return view('platform.subscriptions.index', [
            'tenants' => $tenants,
            'plans' => $plans,
            'statuses' => SubscriptionStatus::cases(),
            'cycles' => BillingCycle::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', Tenant::class);

        $data = $request->validate([
            'tenant_id' => ['required', 'integer', Rule::exists('tenants', 'id')],
            'plan_id' => ['required', 'integer', Rule::exists('subscription_plans', 'id')],
            'status' => ['required', Rule::in(array_column(SubscriptionStatus::cases(), 'value'))],
            'billing_cycle' => ['required', Rule::in(array_column(BillingCycle::cases(), 'value'))],
            'current_period_starts_at' => ['nullable', 'date'],
            'current_period_ends_at' => ['nullable', 'date', 'after_or_equal:current_period_starts_at'],
            'trial_ends_at' => ['nullable', 'date'],
            'grace_ends_at' => ['nullable', 'date'],
            'cancel_at_period_end' => ['nullable', 'boolean'],
        ]);

        $tenant = Tenant::withoutGlobalScope(TenantScope::class)->findOrFail($data['tenant_id']);
        $this->subscriptions->assign($tenant, $data, $request->user());

        return redirect()
            ->route('platform.subscriptions.index')
            ->with('status', "Subscription updated for {$tenant->name}.");
    }

    public function show(Tenant $tenant): View
    {
        $this->authorize('viewAny', Tenant::class);

        $tenant = Tenant::withoutGlobalScope(TenantScope::class)->findOrFail($tenant->id);
        $subscription = $this->subscriptions->currentForTenant($tenant);

        $transactions = $subscription
            ? SubscriptionTransaction::withoutGlobalScope(TenantScope::class)
                ->where('tenant_id', $tenant->id)
                ->where('subscription_id', $subscription->id)
                ->latest('id')
                ->get()
            : collect();

        $invoices = $subscription
            ? SubscriptionInvoice::withoutGlobalScope(TenantScope::class)
                ->where('tenant_id', $tenant->id)
                ->where('subscription_id', $subscription->id)
                ->orderByDesc('id')
                ->get()
            : collect();

        $ledgerEntries = SubscriptionCreditLedgerEntry::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->latest('id')
            ->limit(50)
            ->get();

        return view('platform.subscriptions.show', [
            'tenant' => $tenant,
            'subscription' => $subscription,
            'pendingChange' => $subscription ? $this->planChanges->pendingChangeFor($subscription) : null,
            'transactions' => $transactions,
            'invoices' => $invoices,
            'transactionTypes' => SubscriptionTransactionType::cases(),
            'transactionStatuses' => SubscriptionTransactionStatus::cases(),
            'creditBalance' => $this->ledger->balanceFor($tenant),
            'ledgerEntries' => $ledgerEntries,
        ]);
    }

    public function storeTransaction(Request $request, Tenant $tenant): RedirectResponse
    {
        $this->authorize('viewAny', Tenant::class);

        $tenant = Tenant::withoutGlobalScope(TenantScope::class)->findOrFail($tenant->id);

        $data = $request->validate([
            'transaction_type' => ['required', Rule::in(array_column(SubscriptionTransactionType::cases(), 'value'))],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'currency' => ['nullable', 'string', 'size:3'],
            'status' => ['required', Rule::in(array_column(SubscriptionTransactionStatus::cases(), 'value'))],
            'payment_provider' => ['nullable', 'string', 'max:60'],
            'provider_reference' => ['nullable', 'string', 'max:150'],
            'paid_at' => ['nullable', 'date'],
            'invoice_public_id' => ['nullable', 'string', 'size:26'],
            'adjustment_direction' => ['nullable', Rule::in(['credit', 'debit'])],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $metadata = [];
        if (! empty($data['invoice_public_id'])) {
            $invoice = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)
                ->where('tenant_id', $tenant->id)
                ->where('public_id', $data['invoice_public_id'])
                ->first();

            if (! $invoice) {
                return redirect()
                    ->route('platform.subscriptions.show', $tenant)
                    ->withErrors(['invoice_public_id' => 'Selected invoice is invalid for this tenant.'])
                    ->withInput();
            }

            $metadata = array_merge($metadata, [
                'invoice_id' => $invoice->id,
                'invoice_public_id' => $invoice->public_id,
                'invoice_number' => $invoice->invoice_number,
            ]);
        }

        if (($data['transaction_type'] ?? null) === SubscriptionTransactionType::Adjustment->value) {
            $metadata['direction'] = $data['adjustment_direction'] ?? 'credit';
        }
        if (! empty($data['reason'])) {
            $metadata['reason'] = $data['reason'];
        }
        $metadata = $metadata ?: null;

        try {
            $this->subscriptions->recordTransaction($tenant, array_merge($data, ['metadata' => $metadata]), $request->user());
        } catch (\InvalidArgumentException $e) {
            return redirect()
                ->route('platform.subscriptions.show', $tenant)
                ->withErrors(['transaction' => $e->getMessage()])
                ->withInput();
        } catch (ValidationException $e) {
            return redirect()
                ->route('platform.subscriptions.show', $tenant)
                ->withErrors($e->errors())
                ->withInput();
        }

        return redirect()
            ->route('platform.subscriptions.show', $tenant)
            ->with('status', 'Subscription transaction recorded.');
    }

    public function updateTransaction(Request $request, Tenant $tenant, string $transaction): RedirectResponse
    {
        $this->authorize('viewAny', Tenant::class);

        $tenant = Tenant::withoutGlobalScope(TenantScope::class)->findOrFail($tenant->id);
        $record = SubscriptionTransaction::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('public_id', $transaction)
            ->firstOrFail();

        $data = $request->validate([
            'status' => ['required', Rule::in(array_column(SubscriptionTransactionStatus::cases(), 'value'))],
            'payment_provider' => ['nullable', 'string', 'max:60'],
            'provider_reference' => ['nullable', 'string', 'max:150'],
            'paid_at' => ['nullable', 'date'],
        ]);

        $this->subscriptions->updateTransactionStatus($record, $data, $request->user());

        return redirect()
            ->route('platform.subscriptions.show', $tenant)
            ->with('status', 'Subscription transaction updated.');
    }
}
