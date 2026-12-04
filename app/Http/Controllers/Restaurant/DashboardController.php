<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Support\Subscriptions\SubscriptionService;
use App\Support\Tenancy\TenantContext;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(TenantContext $context): View
    {
        $tenant = $context->tenant();
        $permissionSet = array_fill_keys($context->membership()->permissionSlugs(), true);

        $branchCount = isset($permissionSet['branches.view'])
            ? Branch::query()->active()->count()
            : null;
        $memberCount = isset($permissionSet['staff.view'])
            ? $tenant->memberships()->active()->count()
            : null;
        $subscription = isset($permissionSet['subscriptions.view'])
            ? app(SubscriptionService::class)->currentForTenant($tenant)
            : null;
        $billingNotifications = isset($permissionSet['subscriptions.view'])
            ? auth()->user()->unreadNotifications()->latest()->limit(5)->get()
            : collect();

        $quickActions = collect([
            ['permission' => 'orders.create', 'label' => 'New order', 'icon' => 'bi-plus-circle', 'route' => 'pos.index'],
            ['permission' => 'orders.view', 'label' => 'Orders', 'icon' => 'bi-receipt', 'route' => 'orders.index'],
            ['permission' => 'orders.view', 'label' => 'Kitchen board', 'icon' => 'bi-fire', 'route' => 'kitchen.index'],
            ['permission' => 'tables.view', 'label' => 'Tables', 'icon' => 'bi-grid-3x3-gap', 'route' => 'tables.index'],
            ['permission' => 'shifts.open', 'label' => 'Cashier shifts', 'icon' => 'bi-cash-stack', 'route' => 'shifts.index'],
            ['permission' => 'menu.view', 'label' => 'Menu', 'icon' => 'bi-book', 'route' => 'menu.items.index'],
            ['permission' => 'reports.view', 'label' => 'Reports', 'icon' => 'bi-bar-chart', 'route' => 'reports.index'],
            ['permission' => 'branches.view', 'label' => 'Branches', 'icon' => 'bi-geo-alt', 'route' => 'branches.index'],
            ['permission' => 'staff.view', 'label' => 'Staff', 'icon' => 'bi-people', 'route' => 'staff.index'],
            ['permission' => 'subscriptions.view', 'label' => 'Subscription', 'icon' => 'bi-credit-card', 'route' => 'subscription.index'],
            ['permission' => 'settings.view', 'label' => 'Settings', 'icon' => 'bi-sliders', 'route' => 'settings.edit'],
        ])->filter(fn (array $action): bool => isset($permissionSet[$action['permission']]))->values();

        return view('restaurant.dashboard', [
            'tenant' => $tenant,
            'restaurant' => $tenant->restaurants()->first(),
            'branchCount' => $branchCount,
            'memberCount' => $memberCount,
            'roles' => $context->membership()->roles()->get(['roles.id', 'roles.name', 'roles.slug']),
            'subscription' => $subscription,
            'billingNotifications' => $billingNotifications,
            'permissionSet' => $permissionSet,
            'quickActions' => $quickActions,
        ]);
    }
}
