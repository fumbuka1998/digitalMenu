<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Workspace Suspended — {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('spark-assets/libs/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('spark-assets/css/main.css') }}">
</head>
<body>
    <div class="login-wrapper">
        <div class="login-card text-center">
            <i class="bi bi-pause-circle fs-1 text-danger"></i>
            <h1 class="h4 mt-3">{{ $tenant->name }} is suspended</h1>
            <p class="login-subtitle">
                This workspace has been suspended by the platform administrator.
                All data is retained. Contact support to restore access.
            </p>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="btn-login"><span>Sign Out</span></button>
            </form>
        </div>
    </div>
</body>
</html>
