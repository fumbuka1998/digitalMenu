<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Menu') — {{ $tenant->name ?? config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('spark-assets/libs/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('spark-assets/libs/bootstrap-icons/bootstrap-icons.css') }}">
    <style>
        :root {
            --tt-primary: #E65100;
            --tt-primary-hover: #BF360C;
            --tt-primary-soft: #FFF3E0;
            --tt-bg: #FFFDF9;
            --tt-surface: #FFFFFF;
            --tt-surface-alt: #FAFAFA;
            --tt-text: #1F2937;
            --tt-muted: #6B7280;
            --tt-border: #E7E5E4;
            --tt-success: #2E7D32;
            --tt-success-soft: #E8F5E9;
            --tt-danger-soft: #FEE2E2;
            --tt-danger: #B91C1C;
            --tt-radius: 16px;
            --tt-shadow: 0 8px 30px rgba(31, 41, 55, 0.06);
        }
        body { background: var(--tt-bg); color: var(--tt-text); font-family: "Plus Jakarta Sans", system-ui, -apple-system, sans-serif; }
        .brand-bar { background: rgba(255,253,249,.92); backdrop-filter: blur(12px); color: var(--tt-text); position: sticky; top: 0; z-index: 100; border-bottom: 1px solid var(--tt-border); }
        .brand-bar a { color: var(--tt-text); text-decoration: none; }
        .brand-mark { width: 36px; height: 36px; border-radius: 12px; background: var(--tt-primary-soft); color: var(--tt-primary); display: inline-flex; align-items: center; justify-content: center; font-size: 1rem; }
        .brand-name { font-weight: 700; letter-spacing: -0.02em; }
        .brand-meta { font-size: .78rem; color: var(--tt-muted); }
        .cat-nav { overflow-x: auto; white-space: nowrap; background: rgba(255,253,249,.96); border-bottom: 1px solid var(--tt-border); position: sticky; top: 69px; z-index: 90; scrollbar-width: none; }
        .cat-nav::-webkit-scrollbar { display: none; }
        .cat-nav a { display: inline-block; padding: .85rem 1rem; color: var(--tt-muted); text-decoration: none; font-weight: 600; font-size: .9rem; border-bottom: 2px solid transparent; }
        .cat-nav a:hover { color: var(--tt-primary); }
        .item-card { border: 1px solid var(--tt-border); border-radius: var(--tt-radius); overflow: hidden; background: var(--tt-surface); height: 100%; box-shadow: 0 1px 2px rgba(31,41,55,.02); transition: transform .2s ease, box-shadow .2s ease; }
        .item-card:hover { transform: translateY(-2px); box-shadow: var(--tt-shadow); }
        .item-img { width: 100%; height: 170px; object-fit: cover; background: #F5F5F4; }
        .price { font-weight: 700; color: var(--tt-text); font-size: 1rem; }
        .badge-unavail { background: #FEF2F2; color: #991B1B; border: 1px solid #FECACA; }
        .cart-bar { position: fixed; bottom: 0; left: 0; right: 0; background: rgba(255,253,249,.96); backdrop-filter: blur(12px); color: var(--tt-text); padding: .85rem 1rem calc(.85rem + env(safe-area-inset-bottom)); z-index: 100; border-top: 1px solid var(--tt-border); box-shadow: 0 -8px 24px rgba(31,41,55,.04); }
        .content-pad { padding-bottom: 96px; }
        .btn-tt-primary { background: var(--tt-primary); border-color: var(--tt-primary); color: #fff; font-weight: 600; border-radius: 10px; }
        .btn-tt-primary:hover, .btn-tt-primary:focus { background: var(--tt-primary-hover); border-color: var(--tt-primary-hover); color: #fff; }
        .btn-tt-outline { border: 1px solid #D6D3D1; color: var(--tt-text); background: #fff; font-weight: 600; border-radius: 10px; }
        .btn-tt-outline:hover { border-color: var(--tt-primary); color: var(--tt-primary); background: var(--tt-primary-soft); }
        .btn-tt-ghost { color: var(--tt-muted); font-weight: 600; text-decoration: none; }
        .btn-tt-ghost:hover { color: var(--tt-primary); }
        .card { border: 1px solid var(--tt-border); border-radius: var(--tt-radius); box-shadow: none; }
        .card-header { background: var(--tt-surface-alt); border-bottom: 1px solid var(--tt-border); }
        .form-control, .form-select { border-color: #D6D3D1; border-radius: 10px; padding: .6rem .75rem; }
        .form-control:focus, .form-select:focus { border-color: rgba(230,81,0,.45); box-shadow: 0 0 0 .2rem rgba(230,81,0,.12); }
        .text-muted { color: var(--tt-muted) !important; }
        .badge.bg-dark { background: var(--tt-primary) !important; }
        .alert-success { background: var(--tt-success-soft); color: #166534; border-color: #BBF7D0; }
        .alert-danger { background: #FEF2F2; color: #991B1B; border-color: #FECACA; }
        .alert-info { background: var(--tt-primary-soft); color: #9A3412; border-color: #FED7AA; }
        .tt-section-title { font-size: 1.05rem; font-weight: 700; letter-spacing: -0.02em; margin-bottom: .85rem; }
        .tt-pill { display: inline-flex; align-items: center; gap: .35rem; padding: .3rem .65rem; border-radius: 999px; font-size: .72rem; font-weight: 600; background: var(--tt-success-soft); color: var(--tt-success); }
    </style>
    @stack('head')
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css','resources/js/app.js'])
    @endif
</head>
<body>
    <x-flash-messages />
    <div class="brand-bar py-2 px-3">
        <div class="container-fluid container-lg d-flex justify-content-between align-items-center gap-3 px-0">
            <a href="{{ route('public.menu.show', ['token' => $token]) }}" class="d-flex align-items-center gap-2 min-w-0">
                <span class="brand-mark"><i class="bi bi-fire"></i></span>
                <div class="min-w-0">
                    <div class="brand-name text-truncate">{{ $tenant->name }}</div>
                    <div class="brand-meta text-truncate">
                        @if (!empty($branch)){{ $branch->name }}@endif
                        @if(!empty($table)) · Table {{ $table->table_number }}@endif
                        @if(empty($branch) && empty($table))
                            Digital Menu
                        @endif
                    </div>
                </div>
            </a>
            <a href="{{ route('public.menu.cart', ['token' => $token]) }}" class="btn btn-tt-outline btn-sm flex-shrink-0">
                <i class="bi bi-bag"></i> Cart <span class="badge bg-dark ms-1">{{ $cartCount ?? 0 }}</span>
            </a>
        </div>
    </div>

    <div class="container-fluid container-lg content-pad mt-3">
        @if (session('status'))
            <div class="alert alert-success py-2">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger py-2">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger py-2">
                <ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif
        @yield('content')
    </div>

    @if (($cartCount ?? 0) > 0)
        <div class="cart-bar">
            <div class="container-fluid container-lg d-flex justify-content-between align-items-center gap-3 px-0">
                <div class="small"><strong>{{ $cartCount }} item{{ $cartCount == 1 ? '' : 's' }}</strong> <span class="text-muted">ready in your cart</span></div>
                <a href="{{ route('public.menu.cart', ['token' => $token]) }}" class="btn btn-tt-primary btn-sm px-3">View Cart</a>
            </div>
        </div>
    @endif

    <script src="{{ asset('spark-assets/libs/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    @stack('scripts')
</body>
</html>
