@extends('layouts.base')

@section('brand-url', '/platform')

@section('sidebar-menu')
    <div class="sidebar-menu-section">
        <div class="sidebar-menu-title">Platform</div>
        <ul class="sidebar-menu-list">
            <li class="sidebar-menu-item">
                <a href="{{ route('platform.dashboard') }}"
                   class="sidebar-menu-link {{ request()->routeIs('platform.dashboard') ? 'active' : '' }}"
                   title="Dashboard">
                    <i class="bi bi-grid-fill"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="sidebar-menu-item">
                <a href="{{ route('platform.tenants.index') }}"
                   class="sidebar-menu-link {{ request()->routeIs('platform.tenants.*') ? 'active' : '' }}"
                   title="Tenants">
                    <i class="bi bi-buildings"></i>
                    <span>Tenants</span>
                </a>
            </li>
        </ul>
    </div>

    <div class="sidebar-menu-section">
        <div class="sidebar-menu-title">Operations</div>
        <ul class="sidebar-menu-list">
            <li class="sidebar-menu-item">
                <a href="{{ route('platform.subscriptions.index') }}"
                   class="sidebar-menu-link {{ request()->routeIs('platform.subscriptions.*') ? 'active' : '' }}"
                   title="Subscriptions">
                    <i class="bi bi-credit-card"></i>
                    <span>Subscriptions</span>
                </a>
            </li>
            <li class="sidebar-menu-item">
                <a href="{{ route('platform.subscription-plans.index') }}"
                   class="sidebar-menu-link {{ request()->routeIs('platform.subscription-plans.*') ? 'active' : '' }}"
                   title="Plans">
                    <i class="bi bi-tags"></i>
                    <span>Plans</span>
                </a>
            </li>
            <li class="sidebar-menu-item">
                <a href="{{ route('platform.dashboard') }}" class="sidebar-menu-link" title="Audit Log">
                    <i class="bi bi-journal-text"></i>
                    <span>Audit Log</span>
                </a>
            </li>
        </ul>
    </div>
@endsection

@section('page-header')
    <div class="page-header">
        <div>
            <h1 class="page-title">@yield('page-title', 'Platform Dashboard')</h1>
            <p class="page-subtitle">@yield('page-subtitle', 'TamuTap SaaS administration.')</p>
        </div>
        @yield('page-header-actions')
    </div>
@endsection
