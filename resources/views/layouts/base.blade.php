<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="broadcast-auth-endpoint" content="{{ url('/broadcasting/auth') }}">
    <title>@yield('title', 'Dashboard') — {{ config('app.name') }}</title>
    <meta name="description" content="{{ config('app.name') }} restaurant management">

    <link rel="icon" type="image/png" href="{{ asset('spark-assets/images/favicon.ico') }}">

    <link rel="stylesheet" href="{{ asset('spark-assets/libs/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('spark-assets/libs/bootstrap-icons/bootstrap-icons.css') }}">
    <link rel="stylesheet" href="{{ asset('spark-assets/libs/apexcharts/apexcharts.css') }}">
    <link rel="stylesheet" href="{{ asset('spark-assets/libs/flatpickr/flatpickr.min.css') }}">
    <link rel="stylesheet" href="{{ asset('spark-assets/css/main.css') }}">
    @stack('styles')
</head>

<body class="@yield('body-class')">
    <x-flash-messages />

    @hasSection('app')
        @yield('app')
    @else
    {{-- Sidebar --}}
    <div class="sidebar-wrapper" id="sidebar">
        <a href="@yield('brand-url', url('/'))" class="sidebar-brand">
            <span class="d-inline-flex align-items-center justify-content-center rounded-3" style="width:34px;height:34px;background:rgba(230,81,0,.16);color:#FF8A4C;">
                <i class="bi bi-fire"></i>
            </span>
            <span>@yield('brand-name', config('app.name'))</span>
        </a>

        <div class="flex-grow-1 overflow-y-auto">
            @yield('sidebar-menu')
        </div>

        <div class="sidebar-profile">
            <img src="{{ asset('spark-assets/images/avatar.png') }}" alt="{{ auth()->user()?->name }}"
                 class="sidebar-profile-img">
            <div class="sidebar-profile-info">
                <div class="sidebar-profile-name">{{ auth()->user()?->name }}</div>
                <div class="sidebar-profile-email">{{ auth()->user()?->email }}</div>
            </div>
        </div>
    </div>

    {{-- Main --}}
    <div class="main-wrapper">

        <header class="navbar-custom">
            <div class="navbar-left">
                <button class="btn-desktop-toggle d-none d-xl-flex align-items-center justify-content-center me-3"
                        id="desktop-sidebar-toggle" aria-label="Minimize Sidebar">
                    <i class="bi bi-chevron-bar-left"></i>
                </button>
                <button class="sidebar-toggle-btn me-2" id="sidebar-toggle" aria-label="Toggle Navigation">
                    <i class="bi bi-list"></i>
                </button>
                @yield('navbar-left-extra')
            </div>

            <div class="navbar-search-wrapper">
                <input type="text" class="navbar-search-input" placeholder="Search {{ config('app.name') }}..." id="main-search">
                <button class="navbar-search-btn" aria-label="Search">
                    <i class="bi bi-search"></i>
                </button>
            </div>

            <div class="navbar-actions">
                <button class="navbar-action-btn me-1" aria-label="Toggle Fullscreen" id="btn-fullscreen">
                    <i class="bi bi-arrows-fullscreen"></i>
                </button>

                @auth
                    @php
                        $__ctx = app(\App\Support\Tenancy\TenantContext::class);
                        $__tenant = $__ctx->hasTenant() ? $__ctx->tenant() : null;
                        $__membership = $__ctx->hasTenant() ? $__ctx->membership() : null;
                        $__showBillingNotifications = $__tenant && $__membership && $__membership->hasPermission('subscriptions.view');
                        $__unreadBillingCount = $__showBillingNotifications ? auth()->user()->unreadNotifications()->count() : 0;
                        $__recentBilling = $__showBillingNotifications ? auth()->user()->unreadNotifications()->latest()->limit(5)->get() : collect();
                    @endphp
                    @if ($__showBillingNotifications)
                        <div class="dropdown me-1">
                            <button class="navbar-action-btn position-relative" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Notifications">
                                <i class="bi bi-bell"></i>
                                @if ($__unreadBillingCount > 0)
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">{{ $__unreadBillingCount > 9 ? '9+' : $__unreadBillingCount }}</span>
                                @endif
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end" style="min-width: 320px;">
                                <li class="dropdown-header d-flex justify-content-between align-items-center">
                                    <span>Notifications</span>
                                    <a href="{{ '/'.$__tenant->slug.'/notifications' }}" class="small">View all</a>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                @forelse ($__recentBilling as $__n)
                                    @php($__nd = $__n->data ?? [])
                                    <li>
                                        <form method="POST" action="{{ '/'.$__tenant->slug.'/notifications/'.$__n->id.'/read' }}" class="m-0">
                                            @csrf
                                            <button type="submit" class="dropdown-item text-wrap">
                                                <div class="fw-semibold small">{{ $__nd['title'] ?? 'Notification' }}</div>
                                                <div class="text-muted small">{{ \Illuminate\Support\Str::limit($__nd['message'] ?? '', 90) }}</div>
                                            </button>
                                        </form>
                                    </li>
                                @empty
                                    <li><span class="dropdown-item-text text-muted small">No unread notifications.</span></li>
                                @endforelse
                            </ul>
                        </div>
                    @endif
                @endauth

                @yield('navbar-actions-extra')

                <div class="dropdown ms-2">
                    <button class="navbar-profile-btn dropdown-toggle" type="button" data-bs-toggle="dropdown"
                            aria-expanded="false" id="profile-dropdown">
                        <img src="{{ asset('spark-assets/images/avatar.png') }}" alt="Profile" class="navbar-profile-img">
                        <span class="navbar-profile-name d-none d-md-inline">{{ auth()->user()?->name }}</span>
                        <i class="bi bi-chevron-down navbar-profile-caret"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end dropdown-menu-profile" aria-labelledby="profile-dropdown">
                        <li class="dropdown-header">Welcome, {{ auth()->user()?->name }}!</li>
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        <li>
                            <form action="{{ route('logout') }}" method="POST" class="m-0">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger w-100 text-start border-0 bg-transparent">
                                    <i class="bi bi-box-arrow-right"></i> Logout
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        @yield('page-header')

        <div class="row g-4">
            @yield('content')
        </div>

        <footer class="footer-custom">
            <div class="footer-left">
                <span class="footer-logo">
                    <i class="bi bi-asterisk"></i> {{ config('app.name') }}
                </span>
                <span class="footer-separator">|</span>
                <span class="footer-copy">&copy; {{ date('Y') }} Restaurant management platform</span>
            </div>
            <div class="footer-right">
                <ul class="footer-links">
                    <li><span class="footer-link">v0.1.0 · Phase 1</span></li>
                </ul>
            </div>
        </footer>

    </div>
    @endif

    <script src="{{ asset('spark-assets/libs/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('spark-assets/libs/apexcharts/apexcharts.min.js') }}"></script>
    <script src="{{ asset('spark-assets/libs/flatpickr/flatpickr.min.js') }}"></script>
    <script>
        window.App = { csrfToken: '{{ csrf_token() }}' };
    </script>
    <script src="{{ asset('spark-assets/js/app.js') }}"></script>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css','resources/js/app.js'])
    @endif
    @stack('scripts')
</body>

</html>
