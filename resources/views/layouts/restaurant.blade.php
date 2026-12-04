@extends('layouts.base')

@php
    $context = app(\App\Support\Tenancy\TenantContext::class);
    $currentTenant = $context->hasTenant() ? $context->tenant() : null;
    $permissionSet = $context->hasTenant()
        ? array_fill_keys($context->membership()->permissionSlugs(), true)
        : [];
@endphp

@section('brand-url', $currentTenant ? '/'.$currentTenant->slug : '/no-workspace')
@section('brand-name', $currentTenant?->name ?? config('app.name'))

@section('sidebar-menu')
    <div class="sidebar-menu-section">
        <div class="sidebar-menu-title">Restaurant</div>
        <ul class="sidebar-menu-list">
            <li class="sidebar-menu-item">
                <a href="{{ $currentTenant ? '/'.$currentTenant->slug : '/no-workspace' }}"
                   class="sidebar-menu-link {{ request()->is($currentTenant?->slug) || request()->is($currentTenant?->slug.'/dashboard') ? 'active' : '' }}"
                   title="Dashboard">
                    <i class="bi bi-grid-fill"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            @if (isset($permissionSet['settings.view']))
                <li class="sidebar-menu-item">
                    <a href="{{ $currentTenant ? '/'.$currentTenant->slug.'/profile' : '#'}}"
                       class="sidebar-menu-link {{ request()->is($currentTenant?->slug.'/profile') ? 'active' : '' }}"
                       title="Restaurant Profile">
                        <i class="bi bi-shop"></i>
                        <span>Restaurant Profile</span>
                    </a>
                </li>
            @endif
            @if (isset($permissionSet['branches.view']))
                <li class="sidebar-menu-item">
                    <a href="{{ $currentTenant ? '/'.$currentTenant->slug.'/branches' : '#'}}"
                       class="sidebar-menu-link {{ request()->is($currentTenant?->slug.'/branches*') ? 'active' : '' }}"
                       title="Branches">
                        <i class="bi bi-geo-alt"></i>
                        <span>Branches</span>
                    </a>
                </li>
            @endif
            @if (isset($permissionSet['staff.view']))
                <li class="sidebar-menu-item">
                    <a href="{{ $currentTenant ? '/'.$currentTenant->slug.'/staff' : '#'}}"
                       class="sidebar-menu-link {{ request()->is($currentTenant?->slug.'/staff*') ? 'active' : '' }}"
                       title="Staff">
                        <i class="bi bi-people"></i>
                        <span>Staff</span>
                    </a>
                </li>
            @endif
            @if (isset($permissionSet['settings.view']))
                <li class="sidebar-menu-item">
                    <a href="{{ $currentTenant ? '/'.$currentTenant->slug.'/settings' : '#'}}"
                       class="sidebar-menu-link {{ request()->is($currentTenant?->slug.'/settings*') ? 'active' : '' }}"
                       title="Settings">
                        <i class="bi bi-sliders"></i>
                        <span>Settings</span>
                    </a>
                </li>
            @endif
        </ul>
    </div>

    @if (isset($permissionSet['menu.view']))
        <div class="sidebar-menu-section">
            <div class="sidebar-menu-title">Menu</div>
            <ul class="sidebar-menu-list">
                <li class="sidebar-menu-item">
                    <a href="{{ $currentTenant ? '/'.$currentTenant->slug.'/menu/categories' : '#'}}"
                       class="sidebar-menu-link {{ request()->is($currentTenant?->slug.'/menu/categories*') ? 'active' : '' }}"
                       title="Categories">
                        <i class="bi bi-list-ul"></i>
                        <span>Categories</span>
                    </a>
                </li>
                <li class="sidebar-menu-item">
                    <a href="{{ $currentTenant ? '/'.$currentTenant->slug.'/menu/items' : '#'}}"
                       class="sidebar-menu-link {{ request()->is($currentTenant?->slug.'/menu/items*') ? 'active' : '' }}"
                       title="Items">
                        <i class="bi bi-book"></i>
                        <span>Items</span>
                    </a>
                </li>
                <li class="sidebar-menu-item">
                    <a href="{{ $currentTenant ? '/'.$currentTenant->slug.'/menu/modifiers' : '#'}}"
                       class="sidebar-menu-link {{ request()->is($currentTenant?->slug.'/menu/modifiers*') ? 'active' : '' }}"
                       title="Modifiers">
                        <i class="bi bi-plus-circle"></i>
                        <span>Modifiers</span>
                    </a>
                </li>
            </ul>
        </div>
    @endif

    @if (isset($permissionSet['orders.create'])
        || isset($permissionSet['tables.view'])
        || isset($permissionSet['orders.view'])
        || isset($permissionSet['shifts.open'])
        || isset($permissionSet['reports.view'])
        || isset($permissionSet['subscriptions.view']))
        <div class="sidebar-menu-section">
            <div class="sidebar-menu-title">Operations</div>
            <ul class="sidebar-menu-list">
                @if (isset($permissionSet['orders.create']))
                    <li class="sidebar-menu-item">
                        <a href="{{ $currentTenant ? '/'.$currentTenant->slug.'/pos' : '#'}}"
                           class="sidebar-menu-link {{ request()->is($currentTenant?->slug.'/pos*') ? 'active' : '' }}"
                           title="POS">
                            <i class="bi bi-monitor"></i>
                            <span>POS</span>
                        </a>
                    </li>
                @endif
                @if (isset($permissionSet['tables.view']))
                    <li class="sidebar-menu-item">
                        <a href="{{ $currentTenant ? '/'.$currentTenant->slug.'/tables' : '#'}}"
                           class="sidebar-menu-link {{ request()->is($currentTenant?->slug.'/tables*') ? 'active' : '' }}"
                           title="Tables & QR">
                            <i class="bi bi-grid-3x3-gap"></i>
                            <span>Tables & QR</span>
                        </a>
                    </li>
                @endif
                @if (isset($permissionSet['orders.view']))
                    <li class="sidebar-menu-item">
                        <a href="{{ $currentTenant ? '/'.$currentTenant->slug.'/orders' : '#'}}"
                           class="sidebar-menu-link {{ request()->is($currentTenant?->slug.'/orders*') ? 'active' : '' }}"
                           title="Orders">
                            <i class="bi bi-receipt"></i>
                            <span>Orders</span>
                        </a>
                    </li>
                @endif
                @if (isset($permissionSet['shifts.open']))
                    <li class="sidebar-menu-item">
                        <a href="{{ $currentTenant ? '/'.$currentTenant->slug.'/shifts' : '#'}}"
                           class="sidebar-menu-link {{ request()->is($currentTenant?->slug.'/shifts*') ? 'active' : '' }}"
                           title="Cashier Shifts">
                            <i class="bi bi-cash-stack"></i>
                            <span>Cashier Shifts</span>
                        </a>
                    </li>
                @endif
                @if (isset($permissionSet['reports.view']))
                    <li class="sidebar-menu-item">
                        <a href="{{ $currentTenant ? '/'.$currentTenant->slug.'/reports' : '#'}}"
                           class="sidebar-menu-link {{ request()->is($currentTenant?->slug.'/reports*') ? 'active' : '' }}"
                           title="Reports">
                            <i class="bi bi-bar-chart"></i>
                            <span>Reports</span>
                        </a>
                    </li>
                @endif
                @if (isset($permissionSet['subscriptions.view']))
                    <li class="sidebar-menu-item">
                        <a href="{{ $currentTenant ? '/'.$currentTenant->slug.'/subscription' : '#'}}"
                           class="sidebar-menu-link {{ request()->is($currentTenant?->slug.'/subscription*') ? 'active' : '' }}"
                           title="Subscription">
                            <i class="bi bi-credit-card"></i>
                            <span>Subscription</span>
                        </a>
                    </li>
                @endif
            </ul>
        </div>
    @endif

    @if (isset($permissionSet['orders.view']))
        <div class="sidebar-menu-section">
            <div class="sidebar-menu-title">Kitchen</div>
            <ul class="sidebar-menu-list">
                <li class="sidebar-menu-item">
                    <a href="{{ $currentTenant ? '/'.$currentTenant->slug.'/kitchen' : '#'}}"
                       class="sidebar-menu-link {{ request()->is($currentTenant?->slug.'/kitchen*') ? 'active' : '' }}"
                       title="Kitchen Display">
                        <i class="bi bi-fire"></i>
                        <span>Kitchen Display</span>
                    </a>
                </li>
            </ul>
        </div>
    @endif
@endsection

@section('navbar-left-extra')
    @php
        $ctx = app(\App\Support\Tenancy\TenantContext::class);
        $memberships = auth()->user()?->activeMemberships()->with('tenant')->get() ?? collect();
    @endphp
    @if ($memberships->count() > 1)
        <div class="dropdown ms-2">
            <button class="btn-quick-action dropdown-toggle" type="button" data-bs-toggle="dropdown"
                    aria-expanded="false">
                <i class="bi bi-arrow-left-right"></i>
                <span>Switch Workspace</span>
            </button>
            <ul class="dropdown-menu">
                @foreach ($memberships as $m)
                    <li>
                        <a class="dropdown-item {{ $ctx->hasTenant() && $ctx->tenant()->id === $m->tenant_id ? 'active' : '' }}"
                           href="/{{ $m->tenant->slug }}">
                            <i class="bi bi-building"></i> {{ $m->tenant->name }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
@endsection

@section('page-header')
    <div class="page-header">
        <div>
            <h1 class="page-title">@yield('page-title', 'Dashboard')</h1>
            <p class="page-subtitle">@yield('page-subtitle', $currentTenant?->name ?? '')</p>
        </div>
        @yield('page-header-actions')
    </div>
@endsection
