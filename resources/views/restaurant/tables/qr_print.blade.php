<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>QR - {{ $title }}</title>
    <style>
        body { font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif; margin: 0; padding: 24px; text-align: center; color: #111; }
        .card { display: inline-block; border: 1px solid #ddd; border-radius: 12px; padding: 24px 28px; }
        .brand { font-size: 14px; color: #666; margin-bottom: 4px; }
        h1 { font-size: 22px; margin: 0 0 4px; }
        .sub { color: #666; margin-bottom: 16px; }
        .qr { margin: 12px auto; }
        .url { font-size: 11px; color: #666; word-break: break-all; margin-top: 12px; max-width: 320px; }
        .hint { margin-top: 10px; font-size: 13px; }
        @media print { .no-print { display: none; } body { padding: 0; } .card { border: none; } }
    </style>
</head>
<body>
    <div class="card">
        <div class="brand">{{ $tenant->name }}</div>
        <h1>{{ $title }}</h1>
        @if ($subtitle)
            <div class="sub">{{ $subtitle }}</div>
        @endif
        <div class="qr">
            {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(280)->margin(1)->generate($url) !!}
        </div>
        <div class="hint">Scan to view menu & order</div>
        <div class="url">{{ $url }}</div>
    </div>
    <div class="no-print" style="margin-top:16px;">
        <button onclick="window.print()" style="padding:8px 16px;font-size:14px;cursor:pointer;">Print</button>
    </div>
</body>
</html>
