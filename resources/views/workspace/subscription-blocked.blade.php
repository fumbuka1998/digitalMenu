<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscription Required — {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('spark-assets/libs/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('spark-assets/css/main.css') }}">
</head>
<body>
    <div class="login-wrapper">
        <div class="login-card text-center">
            <i class="bi bi-credit-card-2-front fs-1 text-warning"></i>
            <h1 class="h4 mt-3">Subscription access unavailable</h1>
            <p class="login-subtitle mb-3">
                The subscription for <strong>{{ $tenant->name }}</strong> is currently
                <strong>{{ $statusLabel ?? 'inactive' }}</strong>. Workspace access is restricted
                until the subscription is active or within an allowed service period.
            </p>
            @if (! empty($subscription))
                <div class="text-start small bg-light rounded p-3 mb-3">
                    <div><strong>Plan:</strong> {{ $subscription->plan?->name ?? '—' }}</div>
                    <div><strong>Status:</strong> {{ $statusLabel ?? '—' }}</div>
                    <div><strong>Period end:</strong> {{ $subscription->current_period_ends_at?->format('M j, Y') ?? '—' }}</div>
                    @if ($subscription->grace_ends_at)
                        <div><strong>Grace ends:</strong> {{ $subscription->grace_ends_at->format('M j, Y') }}</div>
                    @endif
                </div>
            @endif
            <div class="d-grid gap-2">
                <a href="{{ '/'.$tenant->slug.'/subscription' }}" class="btn btn-dark">View subscription & billing</a>
                <form action="{{ route('logout') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary w-100">Sign Out</button>
                </form>
            </div>
            <p class="text-muted small mt-3 mb-0">All business data is retained. Contact your platform administrator if you need assistance.</p>
        </div>
    </div>
</body>
</html>
