<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sign in') — {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('spark-assets/images/favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('spark-assets/libs/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('spark-assets/libs/bootstrap-icons/bootstrap-icons.css') }}">
    <link rel="stylesheet" href="{{ asset('spark-assets/css/main.css') }}">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css','resources/js/app.js'])
    @endif
</head>
<body>
    <x-flash-messages />
    <div class="login-wrapper">
        <div class="login-bg-shape login-bg-shape-1"></div>
        <div class="login-bg-shape login-bg-shape-2"></div>

        <div class="login-card">
            <a href="{{ url('/') }}" class="login-brand text-decoration-none">
                <span class="d-inline-flex align-items-center justify-content-center rounded-3" style="width:38px;height:38px;background:rgba(230,81,0,.12);color:#E65100;">
                    <i class="bi bi-fire"></i>
                </span>
                <span>{{ config('app.name') }}</span>
            </a>

            @if (session('status'))
                <div class="alert alert-success" role="alert">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            @yield('content')
        </div>
    </div>

    <script src="{{ asset('spark-assets/libs/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('spark-assets/js/auth.js') }}"></script>
</body>
</html>
