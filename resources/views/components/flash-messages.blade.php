@php
    $flashes = collect([
        ['type' => 'success', 'message' => session('status')],
        ['type' => 'success', 'message' => session('success')],
        ['type' => 'error', 'message' => session('error')],
        ['type' => 'warning', 'message' => session('warning')],
        ['type' => 'info', 'message' => session('info')],
    ])->filter(fn ($f) => filled($f['message']))->values();

    if ($errors->any()) {
        $flashes->push(['type' => 'error', 'message' => $errors->first()]);
    }
@endphp

@if ($flashes->isNotEmpty())
    <script type="application/json" id="app-flash-messages">@json($flashes)</script>
@endif
