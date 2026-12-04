<?php

namespace App\Support\Subscriptions;

use App\Models\Branch;
use App\Models\MenuItem;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Support\Tenancy\TenantScope;
use Illuminate\Validation\ValidationException;

class SubscriptionEnforcer
{
    public function __construct(protected SubscriptionService $subscriptions) {}

    public function ensureCanCreateBranch(Tenant $tenant): void
    {
        $limit = $this->subscriptions->limitFor($tenant, 'max_branches');
        if ($limit === null) {
            return;
        }

        $count = Branch::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->count();

        if ($count >= $limit) {
            throw ValidationException::withMessages([
                'subscription' => "Branch limit reached ({$count}/{$limit}). Upgrade the subscription to add more branches.",
            ]);
        }
    }

    public function ensureCanAddStaff(Tenant $tenant): void
    {
        $limit = $this->subscriptions->limitFor($tenant, 'max_staff');
        if ($limit === null) {
            return;
        }

        $count = TenantMembership::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('status', 'active')
            ->count();

        if ($count >= $limit) {
            throw ValidationException::withMessages([
                'subscription' => "Staff limit reached ({$count}/{$limit}). Upgrade the subscription to add more staff.",
            ]);
        }
    }

    public function ensureCanCreateMenuItem(Tenant $tenant): void
    {
        $limit = $this->subscriptions->limitFor($tenant, 'max_menu_items');
        if ($limit === null) {
            return;
        }

        $count = MenuItem::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->count();

        if ($count >= $limit) {
            throw ValidationException::withMessages([
                'subscription' => "Menu item limit reached ({$count}/{$limit}). Upgrade the subscription to add more items.",
            ]);
        }
    }
}
