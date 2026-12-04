<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Track Order {{ $order->order_number }} — {{ $tenant->name ?? config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('spark-assets/libs/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('spark-assets/libs/bootstrap-icons/bootstrap-icons.css') }}">
    <style>
        :root { --tt-primary:#E65100; --tt-primary-soft:#FFF3E0; --tt-bg:#FFFDF9; --tt-text:#1F2937; --tt-muted:#6B7280; --tt-border:#E7E5E4; }
        body{background:var(--tt-bg);color:var(--tt-text);font-family:"Plus Jakarta Sans",system-ui,-apple-system,sans-serif;}
        .wrap{max-width:560px;margin:0 auto;padding:24px 16px 40px;}
        .card{border:1px solid var(--tt-border);border-radius:16px;box-shadow:none;}
        .card-header{background:#FAFAFA;border-bottom:1px solid var(--tt-border);}
        .status-badge{background:var(--tt-primary-soft);color:var(--tt-primary);font-weight:600;border-radius:999px;padding:.45rem .9rem;}
        .brand{font-weight:700;letter-spacing:-.02em;}
        .muted{color:var(--tt-muted);}
    </style>
</head>
<body>
    <div class="wrap">
        <div class="text-center mb-4">
            <div class="d-inline-flex align-items-center justify-content-center mb-3" style="width:44px;height:44px;border-radius:14px;background:var(--tt-primary-soft);color:var(--tt-primary);"><i class="bi bi-fire"></i></div>
            <div class="muted small">{{ $tenant->name }} · {{ $branch->name }}</div>
            <h1 class="h4 mb-0 brand">Order {{ $order->order_number }}</h1>
        </div>

        <div class="card mb-3">
            <div class="card-body text-center py-4">
                <div class="mb-2"><span class="status-badge">{{ ucfirst($order->status->value) }}</span></div>
                <div class="muted small">Submitted {{ $order->created_at?->format('M j, Y H:i') }}</div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><strong>Items</strong></div>
            <ul class="list-group list-group-flush">
                @foreach ($order->items as $item)
                    <li class="list-group-item d-flex justify-content-between gap-3" style="border-color:var(--tt-border);">
                        <span>{{ rtrim(rtrim(number_format((float)$item->quantity,3,'.',''),'0'),'.') }} × {{ $item->item_name }}</span>
                        <span class="fw-semibold">{{ number_format((float)$item->line_total, 2) }}</span>
                    </li>
                @endforeach
            </ul>
            <div class="card-body border-top d-flex justify-content-between fw-bold" style="border-color:var(--tt-border)!important;">
                <span>Total</span><span style="color:var(--tt-primary);">{{ number_format((float)$order->grand_total, 2) }} {{ $order->currency }}</span>
            </div>
        </div>

        <p class="muted small text-center mb-0">Save this page link to check progress. No sign-in required.</p>
    </div>
</body>
</html>
