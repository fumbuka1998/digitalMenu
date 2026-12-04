<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#FFFDF9">
    <meta name="description" content="TamuTap brings QR menus, ordering, POS, kitchen, payments, and reports into one restaurant workspace.">
    <title>{{ config('app.name', 'TamuTap') }} — Restaurant operations, clearly run</title>
    <link rel="icon" type="image/png" href="{{ asset('spark-assets/images/favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('spark-assets/libs/bootstrap-icons/bootstrap-icons.css') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-serif:400,400i,500,500i&display=swap" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="landing-body min-h-screen bg-tamutap-bg font-sans text-tamutap-text antialiased selection:bg-tamutap-primary/20 selection:text-tamutap-text">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-xl focus:bg-tamutap-primary focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white">Skip to content</a>

    <header class="sticky top-0 z-50 border-b border-tamutap-border/80 bg-tamutap-bg/92 backdrop-blur">
        <div class="mx-auto flex h-20 max-w-7xl items-center justify-between px-5 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-3">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-tamutap-primary-soft text-tamutap-primary">
                    <i class="bi bi-fire text-lg leading-none" aria-hidden="true"></i>
                </span>
                <span class="text-lg font-bold tracking-[-0.03em] text-tamutap-text">{{ config('app.name', 'TamuTap') }}</span>
            </a>

            <nav class="hidden items-center gap-8 text-sm font-medium text-tamutap-muted md:flex" aria-label="Primary">
                <a href="#product" class="transition-colors hover:text-tamutap-primary">Product</a>
                <a href="#flow" class="transition-colors hover:text-tamutap-primary">Flow</a>
                <a href="#details" class="transition-colors hover:text-tamutap-primary">Details</a>
            </nav>

            <div class="hidden items-center gap-3 md:flex">
                @auth
                    <a href="{{ $dashboardUrl }}" class="inline-flex items-center rounded-xl bg-tamutap-primary px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-tamutap-primary-hover focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-tamutap-primary">
                        Open dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="text-sm font-semibold text-tamutap-text transition hover:text-tamutap-primary focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-tamutap-primary">Sign in</a>
                    <a href="{{ route('login') }}" class="inline-flex items-center rounded-xl bg-tamutap-primary px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-tamutap-primary-hover focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-tamutap-primary">
                        Get started
                    </a>
                @endauth
            </div>

            <button type="button" id="landing-menu-button" class="inline-flex h-11 w-11 items-center justify-center rounded-xl border border-tamutap-border text-tamutap-text transition hover:border-tamutap-primary hover:text-tamutap-primary md:hidden" aria-controls="landing-mobile-menu" aria-expanded="false" aria-label="Open menu">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M4 7h16M4 12h16M4 17h16" stroke-linecap="round"/>
                </svg>
            </button>
        </div>

        <div id="landing-mobile-menu" class="hidden border-t border-tamutap-border bg-tamutap-bg md:hidden">
            <nav class="mx-auto flex max-w-7xl flex-col gap-1 px-5 py-4 sm:px-6" aria-label="Mobile">
                <a href="#product" class="rounded-lg px-3 py-2 text-sm font-medium text-tamutap-muted hover:bg-tamutap-surface hover:text-tamutap-text">Product</a>
                <a href="#flow" class="rounded-lg px-3 py-2 text-sm font-medium text-tamutap-muted hover:bg-tamutap-surface hover:text-tamutap-text">Flow</a>
                <a href="#details" class="rounded-lg px-3 py-2 text-sm font-medium text-tamutap-muted hover:bg-tamutap-surface hover:text-tamutap-text">Details</a>
                <div class="mt-3 flex flex-col gap-2 border-t border-tamutap-border pt-4">
                    @auth
                        <a href="{{ $dashboardUrl }}" class="inline-flex items-center justify-center rounded-xl bg-tamutap-primary px-5 py-2.5 text-sm font-semibold text-white">Open dashboard</a>
                    @else
                        <a href="{{ route('login') }}" class="inline-flex items-center justify-center rounded-xl border border-tamutap-border px-5 py-2.5 text-sm font-semibold text-tamutap-text">Sign in</a>
                        <a href="{{ route('login') }}" class="inline-flex items-center justify-center rounded-xl bg-tamutap-primary px-5 py-2.5 text-sm font-semibold text-white">Get started</a>
                    @endauth
                </div>
            </nav>
        </div>
    </header>

    <main id="main">
        <section class="relative overflow-hidden border-b border-tamutap-border">
            <div class="hero-glow pointer-events-none absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_top_right,rgba(230,81,0,0.10),transparent_45%),radial-gradient(ellipse_at_bottom_left,rgba(28,25,23,0.04),transparent_40%)]"></div>
            <div class="mx-auto grid max-w-7xl gap-14 px-5 py-16 sm:px-6 lg:grid-cols-[1fr_1fr] lg:gap-16 lg:px-8 lg:py-24">
                <div class="max-w-2xl">
                    <h1 class="landing-display mt-2 text-[clamp(2.85rem,8vw,5.8rem)] leading-[0.93] tracking-[-0.045em] text-tamutap-text">
                        <span class="hero-line block">A calmer</span>
                        <span class="hero-line block text-tamutap-primary italic">service floor.</span>
                    </h1>
                    <p class="hero-lede mt-7 max-w-xl text-base leading-8 text-tamutap-muted sm:text-lg">
                        TamuTap brings QR menus, orders, kitchen, POS, payments, and reports into one clear system. Every table, ticket, and shift stays connected.
                    </p>

                    <div class="hero-actions mt-9 flex flex-wrap items-center gap-4">
                        @auth
                            <a href="{{ $dashboardUrl }}" class="inline-flex items-center gap-2 rounded-xl bg-tamutap-primary px-6 py-3.5 text-sm font-semibold text-white shadow-lg shadow-tamutap-primary/20 transition hover:bg-tamutap-primary-hover focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-tamutap-primary">
                                Open your dashboard
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L10.23 5.29a.75.75 0 1 1 1.04-1.08l5.5 5.25a.75.75 0 0 1 0 1.08l-5.5 5.25a.75.75 0 1 1-1.04-1.08l4.158-3.96H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd"/></svg>
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="inline-flex items-center gap-2 rounded-xl bg-tamutap-primary px-6 py-3.5 text-sm font-semibold text-white shadow-lg shadow-tamutap-primary/20 transition hover:bg-tamutap-primary-hover focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-tamutap-primary">
                                Start with TamuTap
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L10.23 5.29a.75.75 0 1 1 1.04-1.08l5.5 5.25a.75.75 0 0 1 0 1.08l-5.5 5.25a.75.75 0 1 1-1.04-1.08l4.158-3.96H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd"/></svg>
                            </a>
                        @endauth
                        <a href="#flow" class="inline-flex items-center rounded-xl border border-tamutap-border bg-white px-6 py-3.5 text-sm font-semibold text-tamutap-text transition hover:border-tamutap-primary/40 hover:text-tamutap-primary focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-tamutap-primary">
                            See the flow
                        </a>
                    </div>

                    <dl class="hero-stats mt-14 grid grid-cols-3 gap-6 border-t border-tamutap-border pt-8">
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-[0.18em] text-tamutap-muted">Menu</dt>
                            <dd class="mt-2 text-sm font-semibold text-tamutap-text">QR to table</dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-[0.18em] text-tamutap-muted">Kitchen</dt>
                            <dd class="mt-2 text-sm font-semibold text-tamutap-text">Live tickets</dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-[0.18em] text-tamutap-muted">Reports</dt>
                            <dd class="mt-2 text-sm font-semibold text-tamutap-text">Shift clarity</dd>
                        </div>
                    </dl>
                </div>

                <div class="hero-preview relative" aria-label="Product preview">
                    <div class="hero-orb hero-orb-primary absolute -right-6 -top-6 h-32 w-32 rounded-full bg-tamutap-primary/10 blur-2xl"></div>
                    <div class="hero-orb hero-orb-dark absolute -bottom-8 -left-8 h-36 w-36 rounded-full bg-[#1C1917]/5 blur-2xl"></div>
                    <div class="hero-preview-card relative overflow-hidden rounded-[2rem] border border-tamutap-border bg-white shadow-[0_24px_80px_rgba(31,41,55,0.10)]">
                        <div class="flex items-center justify-between border-b border-tamutap-border bg-tamutap-surface px-5 py-4">
                            <div class="flex items-center gap-2">
                                <span class="h-2.5 w-2.5 rounded-full bg-tamutap-primary/70"></span>
                                <span class="h-2.5 w-2.5 rounded-full bg-tamutap-primary/30"></span>
                                <span class="h-2.5 w-2.5 rounded-full bg-tamutap-border"></span>
                            </div>
                            <p class="text-xs font-medium tracking-wide text-tamutap-muted">Evening service</p>
                        </div>

                        <div class="grid gap-0 lg:grid-cols-[1.15fr_0.85fr]">
                            <div class="border-b border-tamutap-border p-5 lg:border-b-0 lg:border-r">
                                <div class="flex items-end justify-between gap-4">
                                    <div>
                                        <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-tamutap-muted">Live floor</p>
                                        <p class="landing-display mt-2 text-3xl tracking-[-0.03em] text-tamutap-text">12 active orders</p>
                                    </div>
                                    <span class="inline-flex items-center gap-2 rounded-full border border-tamutap-border bg-white px-3 py-1 text-xs font-medium text-tamutap-muted">
                                        <span class="hero-live-dot h-1.5 w-1.5 rounded-full bg-tamutap-primary"></span>
                                        Updated now
                                    </span>
                                </div>

                                <div class="hero-rows mt-6 space-y-3">
                                    <div class="hero-row flex items-center justify-between rounded-2xl border border-tamutap-border bg-tamutap-bg px-4 py-4">
                                        <div>
                                            <p class="text-sm font-semibold text-tamutap-text">Table 04</p>
                                            <p class="mt-1 text-xs text-tamutap-muted">2 items · Dine in</p>
                                        </div>
                                        <span class="rounded-full bg-tamutap-primary-soft px-3 py-1 text-xs font-semibold text-tamutap-primary">Preparing</span>
                                    </div>
                                    <div class="hero-row flex items-center justify-between rounded-2xl border border-tamutap-border bg-tamutap-bg px-4 py-4">
                                        <div>
                                            <p class="text-sm font-semibold text-tamutap-text">Counter 12</p>
                                            <p class="mt-1 text-xs text-tamutap-muted">Takeaway · Paid</p>
                                        </div>
                                        <span class="rounded-full bg-tamutap-success-soft px-3 py-1 text-xs font-semibold text-tamutap-success">Ready</span>
                                    </div>
                                    <div class="hero-row flex items-center justify-between rounded-2xl border border-tamutap-border bg-tamutap-bg px-4 py-4">
                                        <div>
                                            <p class="text-sm font-semibold text-tamutap-text">Table 09</p>
                                            <p class="mt-1 text-xs text-tamutap-muted">Awaiting payment</p>
                                        </div>
                                        <span class="rounded-full border border-tamutap-border bg-white px-3 py-1 text-xs font-semibold text-tamutap-muted">Serve</span>
                                    </div>
                                </div>
                            </div>

                            <div class="bg-[#1C1917] p-5 text-white">
                                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-[#A8A29E]">Shift snapshot</p>
                                <div class="mt-5 space-y-5">
                                    <div>
                                        <div class="flex items-center justify-between text-sm">
                                            <span class="text-[#D6D3D1]">Orders closed</span>
                                            <span class="font-semibold text-white">48</span>
                                        </div>
                                        <div class="mt-2 h-1.5 rounded-full bg-white/10">
                                            <div class="hero-bar h-full w-[72%] rounded-full bg-tamutap-primary"></div>
                                        </div>
                                    </div>
                                    <div>
                                        <div class="flex items-center justify-between text-sm">
                                            <span class="text-[#D6D3D1]">Kitchen load</span>
                                            <span class="font-semibold text-white">Steady</span>
                                        </div>
                                        <div class="mt-2 h-1.5 rounded-full bg-white/10">
                                            <div class="hero-bar hero-bar-delay h-full w-[46%] rounded-full bg-[#A8A29E]"></div>
                                        </div>
                                    </div>
                                    <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
                                        <p class="text-xs text-[#A8A29E]">Next action</p>
                                        <p class="mt-2 text-sm font-medium leading-6 text-white">Table 09 is ready for payment and receipt.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="product" class="border-b border-tamutap-border bg-white py-20 lg:py-28">
            <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
                <div class="grid gap-12 lg:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)] lg:gap-16">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-tamutap-primary">What it covers</p>
                        <h2 class="landing-display mt-5 text-4xl tracking-[-0.035em] text-tamutap-text sm:text-5xl">One system for the whole service.</h2>
                        <p class="mt-6 max-w-md text-base leading-8 text-tamutap-muted">Menus, orders, payments, and reporting stay in step so staff spend less time reconciling tools and more time with guests.</p>
                    </div>
                    <div class="grid gap-px overflow-hidden rounded-[1.5rem] border border-tamutap-border bg-tamutap-border sm:grid-cols-2">
                        <article class="group bg-tamutap-bg p-7 transition-colors hover:bg-tamutap-primary-soft/60">
                            <div class="flex items-center justify-between">
                                <span class="font-mono text-xs font-semibold text-tamutap-primary">01</span>
                                <i class="bi bi-qr-code text-lg text-tamutap-muted transition-colors group-hover:text-tamutap-primary" aria-hidden="true"></i>
                            </div>
                            <h3 class="mt-6 text-lg font-semibold tracking-[-0.02em] text-tamutap-text">QR menus that stay current</h3>
                            <p class="mt-3 text-sm leading-7 text-tamutap-muted">Branch-specific menus, availability, modifiers, and publishing from a single control point.</p>
                        </article>
                        <article class="group bg-tamutap-bg p-7 transition-colors hover:bg-tamutap-primary-soft/60">
                            <div class="flex items-center justify-between">
                                <span class="font-mono text-xs font-semibold text-tamutap-primary">02</span>
                                <i class="bi bi-phone text-lg text-tamutap-muted transition-colors group-hover:text-tamutap-primary" aria-hidden="true"></i>
                            </div>
                            <h3 class="mt-6 text-lg font-semibold tracking-[-0.02em] text-tamutap-text">Guest and staff ordering</h3>
                            <p class="mt-3 text-sm leading-7 text-tamutap-muted">QR ordering for guests and POS for the floor, with shared menu logic and validation.</p>
                        </article>
                        <article class="group bg-tamutap-bg p-7 transition-colors hover:bg-tamutap-primary-soft/60">
                            <div class="flex items-center justify-between">
                                <span class="font-mono text-xs font-semibold text-tamutap-primary">03</span>
                                <i class="bi bi-fire text-lg text-tamutap-muted transition-colors group-hover:text-tamutap-primary" aria-hidden="true"></i>
                            </div>
                            <h3 class="mt-6 text-lg font-semibold tracking-[-0.02em] text-tamutap-text">Kitchen board visibility</h3>
                            <p class="mt-3 text-sm leading-7 text-tamutap-muted">Track item progress and order status without calling across the room for updates.</p>
                        </article>
                        <article class="group bg-tamutap-bg p-7 transition-colors hover:bg-tamutap-primary-soft/60">
                            <div class="flex items-center justify-between">
                                <span class="font-mono text-xs font-semibold text-tamutap-primary">04</span>
                                <i class="bi bi-graph-up text-lg text-tamutap-muted transition-colors group-hover:text-tamutap-primary" aria-hidden="true"></i>
                            </div>
                            <h3 class="mt-6 text-lg font-semibold tracking-[-0.02em] text-tamutap-text">Payments and reporting</h3>
                            <p class="mt-3 text-sm leading-7 text-tamutap-muted">Payments, shifts, receipts, and exports stay tied to the same orders and branches.</p>
                        </article>
                    </div>
                </div>
            </div>
        </section>

        <section id="flow" class="border-b border-tamutap-border py-20 lg:py-28">
            <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
                <div class="flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between">
                    <div class="max-w-2xl">
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-tamutap-primary">From scan to service</p>
                        <h2 class="landing-display mt-5 text-4xl tracking-[-0.035em] text-tamutap-text sm:text-5xl">A clear path through the shift.</h2>
                    </div>
                    <p class="max-w-md text-sm leading-7 text-tamutap-muted">Follow the animated walkthrough or pick a step. The flow stays consistent whether guests order from a table or staff ring it in at the counter.</p>
                </div>

                <div class="mt-12 grid gap-6 lg:grid-cols-[280px_minmax(0,1fr)] lg:gap-12">
                    <div class="flex flex-wrap gap-2 lg:flex-col" role="tablist" aria-label="Service flow steps">
                        <button type="button" class="flow-tab is-active w-full rounded-xl border border-tamutap-primary bg-tamutap-primary px-5 py-3 text-left text-sm font-semibold text-white transition" role="tab" aria-selected="true" aria-controls="flow-panel-1" id="flow-tab-1" data-flow-tab="1">
                            01 · Scan
                        </button>
                        <button type="button" class="flow-tab w-full rounded-xl border border-tamutap-border bg-transparent px-5 py-3 text-left text-sm font-semibold text-tamutap-muted transition hover:border-tamutap-primary/40 hover:text-tamutap-primary" role="tab" aria-selected="false" aria-controls="flow-panel-2" id="flow-tab-2" data-flow-tab="2" tabindex="-1">
                            02 · Order
                        </button>
                        <button type="button" class="flow-tab w-full rounded-xl border border-tamutap-border bg-transparent px-5 py-3 text-left text-sm font-semibold text-tamutap-muted transition hover:border-tamutap-primary/40 hover:text-tamutap-primary" role="tab" aria-selected="false" aria-controls="flow-panel-3" id="flow-tab-3" data-flow-tab="3" tabindex="-1">
                            03 · Prepare
                        </button>
                        <button type="button" class="flow-tab w-full rounded-xl border border-tamutap-border bg-transparent px-5 py-3 text-left text-sm font-semibold text-tamutap-muted transition hover:border-tamutap-primary/40 hover:text-tamutap-primary" role="tab" aria-selected="false" aria-controls="flow-panel-4" id="flow-tab-4" data-flow-tab="4" tabindex="-1">
                            04 · Settle
                        </button>
                    </div>

                    <div id="flow-tour" class="flow-stage relative overflow-hidden rounded-[1.5rem] border border-tamutap-border bg-white shadow-sm">
                        <div class="flex flex-col gap-4 border-b border-tamutap-border px-6 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-8">
                            <div class="flex flex-wrap items-center gap-3">
                                <span class="inline-flex items-center gap-2 rounded-full bg-tamutap-primary-soft px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.16em] text-tamutap-primary">
                                    <span class="h-1.5 w-1.5 rounded-full bg-tamutap-primary"></span>
                                    Live walkthrough
                                </span>
                                <span class="text-xs font-medium text-tamutap-muted">Step <span data-flow-current>1</span> of 4</span>
                            </div>
                            <button type="button" id="flow-tour-toggle" class="inline-flex items-center gap-2 rounded-full border border-tamutap-border bg-white px-4 py-2 text-xs font-semibold text-tamutap-text transition hover:border-tamutap-primary/40 hover:text-tamutap-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-tamutap-primary/30" aria-controls="flow-tour">
                                <i id="flow-tour-pause-icon" class="bi bi-pause-fill" aria-hidden="true"></i>
                                <i id="flow-tour-play-icon" class="bi bi-play-fill hidden" aria-hidden="true"></i>
                                <span id="flow-tour-toggle-label">Pause tour</span>
                            </button>
                        </div>
                        <div class="h-1 w-full overflow-hidden bg-tamutap-border/60" aria-hidden="true">
                            <div id="flow-tour-progress" class="flow-timer-fill h-full w-full bg-tamutap-primary"></div>
                        </div>

                        <div data-flow-viewport>
                            <div id="flow-panel-1" class="flow-panel is-active" role="tabpanel" aria-labelledby="flow-tab-1" data-flow-panel="1">
                                <div class="flow-scene relative overflow-hidden px-5 py-8 sm:px-8">
                                    <svg viewBox="0 0 520 300" class="flow-hologram mx-auto h-auto w-full max-w-[520px]" fill="none" aria-hidden="true">
                                        <g class="flow-orbit" opacity=".55">
                                            <circle cx="260" cy="150" r="126" stroke="#E65100" stroke-width="1.5" stroke-dasharray="2 12"/>
                                            <circle cx="260" cy="150" r="104" stroke="#FF8A4C" stroke-width="1" stroke-dasharray="1 9" opacity=".7"/>
                                        </g>
                                        <g class="flow-pulse-ring">
                                            <circle cx="260" cy="150" r="92" stroke="#E65100" stroke-width="2" opacity=".4"/>
                                        </g>
                                        <path class="flow-dash" d="M54 252h412" stroke="#E65100" stroke-width="1.5" opacity=".45"/>
                                        <g class="flow-float flow-neon">
                                            <rect x="184" y="48" width="152" height="208" rx="26" fill="#120E0B" stroke="#FF8A4C" stroke-width="2.5"/>
                                            <rect x="198" y="74" width="124" height="136" rx="14" fill="#1C1612" stroke="#4A3325"/>
                                            <rect x="212" y="88" width="32" height="32" rx="5" fill="#FF8A4C"/>
                                            <rect x="217" y="93" width="8" height="8" rx="1.5" fill="#120E0B"/>
                                            <rect x="231" y="107" width="8" height="8" rx="1.5" fill="#120E0B"/>
                                            <rect x="250" y="88" width="16" height="16" rx="3" fill="#FFF3E0" class="flow-blink"/>
                                            <rect x="270" y="88" width="36" height="7" rx="3.5" fill="#FFB37A" opacity=".8"/>
                                            <rect x="270" y="101" width="24" height="7" rx="3.5" fill="#E65100"/>
                                            <rect x="270" y="116" width="36" height="7" rx="3.5" fill="#6B4A38"/>
                                            <rect x="212" y="138" width="94" height="7" rx="3.5" fill="#6B4A38"/>
                                            <rect x="212" y="152" width="62" height="7" rx="3.5" fill="#6B4A38"/>
                                            <rect x="212" y="176" width="94" height="20" rx="10" fill="#E65100" class="flow-neon"/>
                                            <rect class="flow-scan-line flow-neon" x="202" y="80" width="116" height="3" rx="1.5" fill="#FFB37A"/>
                                            <circle cx="260" cy="232" r="7" fill="#FF8A4C"/>
                                        </g>
                                        <g class="flow-pop flow-delay-2">
                                            <rect x="366" y="76" width="88" height="92" rx="14" fill="#160F0B" stroke="#E65100" stroke-width="2"/>
                                            <path d="M366 98h88" stroke="#E65100" opacity=".5"/>
                                            <text x="410" y="91" text-anchor="middle" font-family="ui-monospace, SFMono-Regular, Menlo, monospace" font-size="9" letter-spacing="2" fill="#FFB37A">TABLE</text>
                                            <text x="410" y="134" text-anchor="middle" font-family="ui-monospace, SFMono-Regular, Menlo, monospace" font-size="30" font-weight="700" fill="#FFF3E0">06</text>
                                            <path d="M390 148h40" stroke="#FF8A4C" stroke-width="2" stroke-linecap="round" opacity=".45"/>
                                            <circle cx="386" cy="158" r="3" fill="#2E7D32"/>
                                            <text x="394" y="161" font-family="ui-monospace, SFMono-Regular, Menlo, monospace" font-size="7" letter-spacing="1" fill="#A5D6A7">LOCKED</text>
                                        </g>
                                        <g class="flow-bob flow-delay-1">
                                            <circle class="flow-orbit" cx="124" cy="112" r="38" stroke="#FF8A4C" stroke-width="1" stroke-dasharray="3 8" opacity=".5"/>
                                            <g class="flow-hologram flow-neon">
                                                <path d="M104 122c-17-13-19-39-2-54 7 10 11 18 10 29 9-15 26-25 43-21-10 9-13 18-12 29 9-6 19-5 27 2-10 14-22 22-38 25-11 2-21-1-28-10Z" fill="#E65100"/>
                                                <circle cx="121" cy="101" r="3" fill="#FFF3E0"/>
                                                <circle cx="141" cy="101" r="3" fill="#FFF3E0"/>
                                                <path d="M125 111c4 4 11 4 15 0" stroke="#FFF3E0" stroke-width="2.5" stroke-linecap="round"/>
                                            </g>
                                            <ellipse cx="124" cy="144" rx="28" ry="7" fill="#E65100" opacity=".25"/>
                                        </g>
                                        <g class="flow-spark flow-delay-3" stroke="#FF8A4C" stroke-width="2" stroke-linecap="round">
                                            <path d="M82 70v12M76 76h12"/>
                                            <path d="M336 46v10M331 51h10"/>
                                            <circle cx="348" cy="196" r="3" fill="#FF8A4C" stroke="none" opacity=".7"/>
                                        </g>
                                        <g class="flow-dash flow-delay-2" stroke="#FF8A4C" stroke-width="1.2" opacity=".5">
                                            <path d="M296 150c22 0 32-14 62-14"/>
                                            <path d="M296 168c30 0 34 12 66 24"/>
                                        </g>
                                    </svg>
                                </div>
                                <div class="p-8 sm:p-10 lg:p-12">
                                    <div class="flex items-center gap-3">
                                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-tamutap-primary-soft text-tamutap-primary"><i class="bi bi-qr-code-scan" aria-hidden="true"></i></span>
                                        <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-tamutap-muted">Step one</p>
                                    </div>
                                    <h3 class="landing-display mt-5 text-3xl tracking-[-0.03em] text-tamutap-text sm:text-4xl">Guests land on the right menu.</h3>
                                    <p class="mt-5 max-w-2xl text-base leading-8 text-tamutap-muted">A QR code resolves to the correct tenant, branch, and table. Guests see only published items, current prices, and available options for that location.</p>
                                </div>
                            </div>
                            <div id="flow-panel-2" class="flow-panel hidden" role="tabpanel" aria-labelledby="flow-tab-2" data-flow-panel="2">
                                <div class="flow-scene relative overflow-hidden px-5 py-8 sm:px-8">
                                    <svg viewBox="0 0 520 300" class="flow-hologram mx-auto h-auto w-full max-w-[520px]" fill="none" aria-hidden="true">
                                        <g class="flow-orbit" opacity=".4">
                                            <circle cx="260" cy="150" r="128" stroke="#E65100" stroke-width="1.5" stroke-dasharray="2 12"/>
                                        </g>
                                        <path class="flow-dash" d="M50 254h420" stroke="#E65100" stroke-width="1.5" opacity=".45"/>
                                        <g class="flow-rise flow-neon">
                                            <rect x="58" y="44" width="228" height="220" rx="22" fill="#120E0B" stroke="#FF8A4C" stroke-width="2.5"/>
                                            <rect x="76" y="62" width="192" height="52" rx="12" fill="#1C1612" stroke="#4A3325"/>
                                            <text x="94" y="82" font-family="ui-monospace, SFMono-Regular, Menlo, monospace" font-size="8" letter-spacing="2" fill="#FFB37A">MENU // 06</text>
                                            <rect x="94" y="92" width="92" height="7" rx="3.5" fill="#FFB37A" opacity=".8"/>
                                            <rect x="94" y="105" width="54" height="5" rx="2.5" fill="#6B4A38"/>
                                            <g>
                                                <rect x="76" y="130" width="192" height="40" rx="10" fill="#17110D" stroke="#3A2A20"/>
                                                <circle cx="98" cy="150" r="9" fill="#12301C" stroke="#2E7D32"/>
                                                <path d="M94 150l3 3 6-7" pathLength="1" class="flow-draw" stroke="#A5D6A7" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                                <rect x="116" y="140" width="78" height="7" rx="3.5" fill="#FFB37A" opacity=".8"/>
                                                <rect x="116" y="154" width="48" height="5" rx="2.5" fill="#6B4A38"/>
                                                <rect x="232" y="142" width="20" height="6" rx="3" fill="#FF8A4C"/>
                                            </g>
                                            <g>
                                                <rect x="76" y="178" width="192" height="40" rx="10" fill="#17110D" stroke="#3A2A20"/>
                                                <circle cx="98" cy="198" r="9" fill="#12301C" stroke="#2E7D32"/>
                                                <path d="M94 198l3 3 6-7" pathLength="1" class="flow-draw flow-delay-2" stroke="#A5D6A7" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                                <rect x="116" y="188" width="62" height="7" rx="3.5" fill="#FFB37A" opacity=".8"/>
                                                <rect x="116" y="202" width="40" height="5" rx="2.5" fill="#6B4A38"/>
                                                <rect x="232" y="190" width="20" height="6" rx="3" fill="#FF8A4C"/>
                                            </g>
                                            <rect x="76" y="228" width="80" height="16" rx="8" fill="#E65100"/>
                                        </g>
                                        <g class="flow-pop flow-delay-2">
                                            <path d="M334 190h104l-11 78H345l-11-78Z" fill="#120E0B" stroke="#FF8A4C" stroke-width="2.5" stroke-linejoin="round"/>
                                            <path d="M362 190v-9a24 24 0 0 1 48 0v9" stroke="#FF8A4C" stroke-width="2.5" stroke-linecap="round"/>
                                            <circle cx="386" cy="128" r="18" fill="#18120E" stroke="#FF8A4C" stroke-width="2"/>
                                            <circle class="flow-pulse-ring" cx="386" cy="128" r="18" stroke="#FF8A4C" stroke-width="2" opacity=".5"/>
                                            <text x="386" y="134" text-anchor="middle" font-family="ui-monospace, SFMono-Regular, Menlo, monospace" font-size="14" font-weight="700" fill="#FFF3E0">3</text>
                                        </g>
                                        <g class="flow-rise flow-delay-1">
                                            <rect x="314" y="36" width="128" height="34" rx="17" fill="#12301C" stroke="#2E7D32"/>
                                            <circle cx="336" cy="53" r="9" fill="#2E7D32"/>
                                            <path d="M332 53l3 3 6-7" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                            <text x="354" y="57" font-family="ui-monospace, SFMono-Regular, Menlo, monospace" font-size="9" letter-spacing="1.5" fill="#A5D6A7">SYNCED</text>
                                        </g>
                                        <g class="flow-dash" stroke="#FF8A4C" stroke-width="1.2" opacity=".55">
                                            <path d="M286 144c18 0 24-10 48-10"/>
                                            <path d="M286 176c24 0 28 12 48 14"/>
                                        </g>
                                        <g class="flow-packet">
                                            <circle cx="300" cy="134" r="3" fill="#FFB37A"/>
                                            <circle cx="320" cy="166" r="2" fill="#E65100"/>
                                        </g>
                                        <g class="flow-bob flow-delay-3">
                                            <g class="flow-hologram flow-neon">
                                                <path d="M312 116c-12-9-13-27-1-37 5 7 7 12 7 20 6-10 18-17 29-14-7 6-9 12-8 20 6-4 13-3 19 1-7 10-15 15-26 17-8 1-15-1-20-7Z" fill="#E65100"/>
                                                <circle cx="324" cy="102" r="2.5" fill="#FFF3E0"/>
                                                <circle cx="336" cy="102" r="2.5" fill="#FFF3E0"/>
                                                <path d="M327 109c3 3 7 3 10 0" stroke="#FFF3E0" stroke-width="2" stroke-linecap="round"/>
                                            </g>
                                            <ellipse cx="332" cy="126" rx="22" ry="6" fill="#E65100" opacity=".22"/>
                                        </g>
                                    </svg>
                                </div>
                                <div class="p-8 sm:p-10 lg:p-12">
                                    <div class="flex items-center gap-3">
                                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-tamutap-primary-soft text-tamutap-primary"><i class="bi bi-cart-check" aria-hidden="true"></i></span>
                                        <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-tamutap-muted">Step two</p>
                                    </div>
                                    <h3 class="landing-display mt-5 text-3xl tracking-[-0.03em] text-tamutap-text sm:text-4xl">Orders are built with confidence.</h3>
                                    <p class="mt-5 max-w-2xl text-base leading-8 text-tamutap-muted">Items, modifiers, and totals are validated on the server before submission. Staff can place the same order types from POS when guests prefer to order at the counter.</p>
                                </div>
                            </div>
                            <div id="flow-panel-3" class="flow-panel hidden" role="tabpanel" aria-labelledby="flow-tab-3" data-flow-panel="3">
                                <div class="flow-scene relative overflow-hidden px-5 py-8 sm:px-8">
                                    <svg viewBox="0 0 520 300" class="flow-hologram mx-auto h-auto w-full max-w-[520px]" fill="none" aria-hidden="true">
                                        <g class="flow-orbit" opacity=".35">
                                            <circle cx="260" cy="150" r="132" stroke="#E65100" stroke-width="1.5" stroke-dasharray="2 12"/>
                                        </g>
                                        <g class="flow-rise flow-neon">
                                            <rect x="76" y="48" width="368" height="212" rx="24" fill="#120E0B" stroke="#FF8A4C" stroke-width="2.5"/>
                                            <rect x="96" y="66" width="328" height="176" rx="14" fill="#17110D" stroke="#3A2A20"/>
                                            <path d="M96 98h328" stroke="#E65100" opacity=".35"/>
                                            <text x="114" y="88" font-family="ui-monospace, SFMono-Regular, Menlo, monospace" font-size="9" letter-spacing="2" fill="#FFB37A">KITCHEN // 06</text>
                                            <circle cx="392" cy="84" r="4" fill="#2E7D32"/>
                                            <text x="402" y="88" font-family="ui-monospace, SFMono-Regular, Menlo, monospace" font-size="8" letter-spacing="1.5" fill="#A5D6A7">LIVE</text>
                                            <rect x="114" y="112" width="196" height="9" rx="4.5" fill="#FFB37A" opacity=".85"/>
                                            <rect x="114" y="132" width="124" height="6" rx="3" fill="#6B4A38"/>
                                            <rect x="114" y="146" width="158" height="6" rx="3" fill="#6B4A38"/>
                                            <g class="flow-pop">
                                                <circle cx="130" cy="166" r="6" fill="#2E7D32"/>
                                                <path d="M114 166h12" stroke="#2E7D32" stroke-width="2"/>
                                                <circle cx="188" cy="166" r="6" fill="#2E7D32"/>
                                                <path d="M146 166h36" stroke="#2E7D32" stroke-width="2"/>
                                                <circle cx="246" cy="166" r="6" fill="#E65100"/>
                                                <path d="M204 166h36" stroke="#E65100" stroke-width="2"/>
                                            </g>
                                            <rect x="114" y="188" width="288" height="10" rx="5" fill="#2A1B13"/>
                                            <rect class="flow-fill flow-neon" x="114" y="188" width="288" height="10" rx="5" fill="#E65100"/>
                                            <text x="114" y="220" font-family="ui-monospace, SFMono-Regular, Menlo, monospace" font-size="9" letter-spacing="2" fill="#6B7280">PREP</text>
                                            <text x="402" y="220" text-anchor="end" font-family="ui-monospace, SFMono-Regular, Menlo, monospace" font-size="9" letter-spacing="2" fill="#FFB37A">66%</text>
                                        </g>
                                        <g class="flow-steam flow-delay-1">
                                            <path d="M350 74c-8-10 8-16 0-27" stroke="#FF8A4C" stroke-width="3" stroke-linecap="round" opacity=".55"/>
                                            <path d="M370 74c-8-10 8-16 0-27" stroke="#FF8A4C" stroke-width="3" stroke-linecap="round" opacity=".55"/>
                                            <path d="M390 74c-8-10 8-16 0-27" stroke="#FF8A4C" stroke-width="3" stroke-linecap="round" opacity=".55"/>
                                        </g>
                                        <g class="flow-bob flow-delay-2">
                                            <g class="flow-hologram flow-neon">
                                                <path d="M424 158c-12-10-14-29-2-40 5 8 8 13 7 21 7-11 19-18 31-15-7 7-9 13-8 21 6-4 14-3 20 2-8 10-16 16-28 18-8 1-15-1-20-7Z" fill="#E65100"/>
                                                <circle cx="436" cy="143" r="2.5" fill="#FFF3E0"/>
                                                <circle cx="448" cy="143" r="2.5" fill="#FFF3E0"/>
                                                <path d="M439 150c3 3 7 3 10 0" stroke="#FFF3E0" stroke-width="2" stroke-linecap="round"/>
                                                <path d="M427 116c-4-8 3-14 10-13 2-7 11-9 16-4 8-3 15 3 15 11 0 3-1 5-3 7h-35c-1 0-2 0-3-1Z" fill="#FFF3E0" stroke="#FF8A4C" stroke-width="2"/>
                                            </g>
                                            <ellipse cx="440" cy="178" rx="26" ry="6" fill="#E65100" opacity=".22"/>
                                        </g>
                                        <g class="flow-pop flow-delay-3">
                                            <rect x="336" y="26" width="132" height="32" rx="16" fill="#1C1612" stroke="#E65100" stroke-width="2"/>
                                            <circle cx="354" cy="42" r="3" fill="#E65100" class="flow-blink"/>
                                            <text x="366" y="46" font-family="ui-monospace, SFMono-Regular, Menlo, monospace" font-size="9" letter-spacing="1.5" fill="#FFB37A">PREPARING</text>
                                        </g>
                                        <g class="flow-dash flow-delay-2" stroke="#FF8A4C" stroke-width="1.2" opacity=".5">
                                            <path d="M414 90c20 12 22 30 8 48"/>
                                            <path d="M404 132c-12 10-12 22-2 32"/>
                                        </g>
                                    </svg>
                                </div>
                                <div class="p-8 sm:p-10 lg:p-12">
                                    <div class="flex items-center gap-3">
                                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-tamutap-primary-soft text-tamutap-primary"><i class="bi bi-fire" aria-hidden="true"></i></span>
                                        <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-tamutap-muted">Step three</p>
                                    </div>
                                    <h3 class="landing-display mt-5 text-3xl tracking-[-0.03em] text-tamutap-text sm:text-4xl">Kitchen sees the work clearly.</h3>
                                    <p class="mt-5 max-w-2xl text-base leading-8 text-tamutap-muted">Tickets appear with item-level progress and order status updates. The team moves from “who has the ticket?” to a shared board everyone can read.</p>
                                </div>
                            </div>
                            <div id="flow-panel-4" class="flow-panel hidden" role="tabpanel" aria-labelledby="flow-tab-4" data-flow-panel="4">
                                <div class="flow-scene relative overflow-hidden px-5 py-8 sm:px-8">
                                    <svg viewBox="0 0 520 300" class="flow-hologram mx-auto h-auto w-full max-w-[520px]" fill="none" aria-hidden="true">
                                        <g class="flow-orbit" opacity=".35">
                                            <circle cx="260" cy="150" r="132" stroke="#E65100" stroke-width="1.5" stroke-dasharray="2 12"/>
                                        </g>
                                        <path class="flow-dash" d="M52 252h416" stroke="#E65100" stroke-width="1.5" opacity=".45"/>
                                        <g class="flow-rise flow-neon">
                                            <rect x="144" y="30" width="192" height="24" rx="12" fill="#120E0B" stroke="#FF8A4C" stroke-width="2"/>
                                            <rect x="166" y="50" width="148" height="6" rx="3" fill="#E65100" opacity=".4"/>
                                            <g class="flow-print">
                                                <path d="M178 54h124v188H178z" fill="#120E0B" stroke="#FF8A4C" stroke-width="2.5" stroke-linejoin="round"/>
                                                <rect x="198" y="78" width="84" height="8" rx="4" fill="#FFB37A" opacity=".85"/>
                                                <rect x="198" y="96" width="56" height="5" rx="2.5" fill="#6B4A38"/>
                                                <rect x="198" y="110" width="84" height="5" rx="2.5" fill="#6B4A38"/>
                                                <rect x="198" y="124" width="66" height="5" rx="2.5" fill="#6B4A38"/>
                                                <path d="M198 146h84" stroke="#E65100" stroke-width="1.5" stroke-dasharray="4 5" opacity=".7"/>
                                                <text x="198" y="170" font-family="ui-monospace, SFMono-Regular, Menlo, monospace" font-size="10" fill="#6B7280">TOTAL</text>
                                                <text x="282" y="170" text-anchor="end" font-family="ui-monospace, SFMono-Regular, Menlo, monospace" font-size="14" font-weight="700" fill="#FFF3E0">$48.00</text>
                                                <circle cx="240" cy="204" r="20" fill="#12301C" stroke="#2E7D32" stroke-width="2"/>
                                                <path d="M230 204l7 7 14-15" pathLength="1" class="flow-draw flow-delay-2" stroke="#A5D6A7" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/>
                                            </g>
                                        </g>
                                        <g class="flow-pop flow-delay-2">
                                            <rect x="330" y="164" width="112" height="70" rx="12" fill="#120E0B" stroke="#FF8A4C" stroke-width="2.5" transform="rotate(-8 386 199)"/>
                                            <rect x="330" y="182" width="112" height="14" fill="#E65100" transform="rotate(-8 386 199)"/>
                                            <rect x="348" y="212" width="42" height="5" rx="2.5" fill="#6B4A38" transform="rotate(-8 386 199)"/>
                                            <circle cx="428" cy="216" r="5" fill="#FFB37A" transform="rotate(-8 386 199)"/>
                                        </g>
                                        <g class="flow-wave flow-delay-1" stroke="#FF8A4C" stroke-width="2" stroke-linecap="round" opacity=".65">
                                            <path d="M452 184c10 9 10 21 0 30"/>
                                            <path d="M462 176c16 13 16 33 0 46"/>
                                        </g>
                                        <g class="flow-coin flow-delay-1">
                                            <circle cx="104" cy="170" r="18" fill="#18120E" stroke="#FF8A4C" stroke-width="2.5"/>
                                            <text x="104" y="176" text-anchor="middle" font-family="ui-monospace, SFMono-Regular, Menlo, monospace" font-size="16" font-weight="700" fill="#FFB37A">$</text>
                                            <circle cx="132" cy="200" r="13" fill="#18120E" stroke="#E65100" stroke-width="2"/>
                                            <text x="132" y="205" text-anchor="middle" font-family="ui-monospace, SFMono-Regular, Menlo, monospace" font-size="12" font-weight="700" fill="#FF8A4C">$</text>
                                        </g>
                                        <g class="flow-pop flow-delay-3">
                                            <rect x="348" y="38" width="96" height="32" rx="16" fill="#12301C" stroke="#2E7D32"/>
                                            <text x="396" y="59" text-anchor="middle" font-family="ui-monospace, SFMono-Regular, Menlo, monospace" font-size="9" letter-spacing="1.5" fill="#A5D6A7">PAID</text>
                                        </g>
                                        <g class="flow-bob flow-delay-1">
                                            <g class="flow-hologram flow-neon">
                                                <path d="M452 94c-11-8-12-25-1-35 5 7 7 12 6 19 6-9 16-15 26-12-6 6-8 12-7 18 6-4 12-3 18 1-7 9-14 14-24 16-7 1-13-1-18-7Z" fill="#E65100"/>
                                                <circle cx="463" cy="81" r="2.5" fill="#FFF3E0"/>
                                                <circle cx="474" cy="81" r="2.5" fill="#FFF3E0"/>
                                                <path d="M466 87c3 3 6 3 9 0" stroke="#FFF3E0" stroke-width="2" stroke-linecap="round"/>
                                            </g>
                                        </g>
                                        <g class="flow-dash flow-delay-2" stroke="#FF8A4C" stroke-width="1.2" opacity=".5">
                                            <path d="M300 196c20 0 24 8 30 8"/>
                                            <path d="M300 214c20 0 24-8 30-8"/>
                                        </g>
                                    </svg>
                                </div>
                                <div class="p-8 sm:p-10 lg:p-12">
                                    <div class="flex items-center gap-3">
                                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-tamutap-primary-soft text-tamutap-primary"><i class="bi bi-receipt" aria-hidden="true"></i></span>
                                        <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-tamutap-muted">Step four</p>
                                    </div>
                                    <h3 class="landing-display mt-5 text-3xl tracking-[-0.03em] text-tamutap-text sm:text-4xl">Payment and records stay aligned.</h3>
                                    <p class="mt-5 max-w-2xl text-base leading-8 text-tamutap-muted">Cashier actions, receipts, and reports reference the same order history. Shifts and exports stay consistent across branches.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="details" class="py-20 lg:py-28">
            <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
                <div class="grid gap-14 lg:grid-cols-2 lg:gap-20">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-tamutap-primary">Built for real teams</p>
                        <h2 class="landing-display mt-5 text-4xl tracking-[-0.035em] text-tamutap-text sm:text-5xl">Practical controls, not noise.</h2>
                        <p class="mt-6 text-base leading-8 text-tamutap-muted">TamuTap is shaped around day-to-day restaurant work: permissions by role, branch-aware data, and operational records you can trust when you reconcile a shift.</p>

                        <ul class="mt-10 space-y-6">
                            <li class="border-t border-tamutap-border pt-6">
                                <p class="text-sm font-semibold text-tamutap-text">Branch-aware operations</p>
                                <p class="mt-2 text-sm leading-7 text-tamutap-muted">Menus, tables, and orders stay tied to the right location.</p>
                            </li>
                            <li class="border-t border-tamutap-border pt-6">
                                <p class="text-sm font-semibold text-tamutap-text">Role-based access</p>
                                <p class="mt-2 text-sm leading-7 text-tamutap-muted">Staff see what they need for their job, without extra clutter.</p>
                            </li>
                            <li class="border-t border-tamutap-border pt-6">
                                <p class="text-sm font-semibold text-tamutap-text">Records that match the floor</p>
                                <p class="mt-2 text-sm leading-7 text-tamutap-muted">Orders, payments, and reports line up so closeout is straightforward.</p>
                            </li>
                        </ul>
                    </div>
                    <div class="relative">
                        <div class="rounded-[1.5rem] border border-white/10 bg-[#1C1917] p-8 text-white shadow-[0_24px_70px_rgba(28,25,23,0.18)] sm:p-10">
                            <div class="flex items-center gap-3">
                                <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-tamutap-primary text-white"><i class="bi bi-fire" aria-hidden="true"></i></span>
                                <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-[#A8A29E]">Operational view</p>
                            </div>
                            <p class="landing-display mt-7 text-3xl leading-tight tracking-[-0.03em] sm:text-4xl">See what is happening, where it is happening.</p>
                            <div class="mt-10 space-y-8">
                                <div class="flex items-start justify-between gap-6 border-t border-white/10 pt-6">
                                    <div>
                                        <p class="text-sm text-[#A8A29E]">Service mode</p>
                                        <p class="mt-1 text-base font-medium">QR + POS in parallel</p>
                                    </div>
                                    <span class="rounded-full bg-tamutap-primary/15 px-3 py-1 text-xs font-semibold uppercase tracking-[0.18em] text-tamutap-primary-soft">Live</span>
                                </div>
                                <div class="flex items-start justify-between gap-6 border-t border-white/10 pt-6">
                                    <div>
                                        <p class="text-sm text-[#A8A29E]">Handoffs</p>
                                        <p class="mt-1 text-base font-medium">Kitchen, cashier, manager</p>
                                    </div>
                                    <span class="rounded-full border border-white/10 px-3 py-1 text-xs font-semibold uppercase tracking-[0.18em] text-[#D6D3D1]">Shared</span>
                                </div>
                                <div class="flex items-start justify-between gap-6 border-t border-white/10 pt-6">
                                    <div>
                                        <p class="text-sm text-[#A8A29E]">Closeout</p>
                                        <p class="mt-1 text-base font-medium">Receipts, shifts, exports</p>
                                    </div>
                                    <span class="rounded-full bg-tamutap-success/20 px-3 py-1 text-xs font-semibold uppercase tracking-[0.18em] text-[#A5D6A7]">Ready</span>
                                </div>
                            </div>
                        </div>
                        <p class="mt-6 text-xs leading-6 text-tamutap-muted">Designed for restaurants that want one dependable workflow from opening to close.</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="px-5 pb-20 sm:px-6 lg:px-8 lg:pb-28">
            <div class="mx-auto max-w-7xl overflow-hidden rounded-[2rem] border border-tamutap-border bg-tamutap-primary-soft px-6 py-14 sm:px-10 lg:px-14 lg:py-16">
                <div class="grid gap-10 lg:grid-cols-[1fr_auto] lg:items-end">
                    <div class="max-w-2xl">
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-tamutap-primary">Get started</p>
                        <h2 class="landing-display mt-5 text-4xl tracking-[-0.035em] text-tamutap-text sm:text-5xl">Bring order to every shift.</h2>
                        <p class="mt-5 text-base leading-8 text-tamutap-muted">Sign in to your workspace, or open the dashboard if you are already set up.</p>
                    </div>
                    <div class="flex flex-wrap gap-3">
                        @auth
                            <a href="{{ $dashboardUrl }}" class="inline-flex items-center rounded-xl bg-tamutap-primary px-6 py-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-tamutap-primary-hover">Open dashboard</a>
                        @else
                            <a href="{{ route('login') }}" class="inline-flex items-center rounded-xl bg-tamutap-primary px-6 py-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-tamutap-primary-hover">Sign in</a>
                        @endauth
                        <a href="#product" class="inline-flex items-center rounded-xl border border-tamutap-border bg-white px-6 py-3.5 text-sm font-semibold text-tamutap-text transition hover:border-tamutap-primary/40 hover:text-tamutap-primary">View product</a>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="border-t border-tamutap-border bg-white">
        <div class="mx-auto flex max-w-7xl flex-col gap-8 px-5 py-10 sm:px-6 lg:flex-row lg:items-end lg:justify-between lg:px-8">
            <div>
                <a href="{{ route('home') }}" class="inline-flex items-center gap-3">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-tamutap-primary-soft text-tamutap-primary">
                        <i class="bi bi-fire text-base leading-none" aria-hidden="true"></i>
                    </span>
                    <span class="text-sm font-bold tracking-[-0.02em] text-tamutap-text">{{ config('app.name', 'TamuTap') }}</span>
                </a>
                <p class="mt-3 max-w-sm text-sm leading-7 text-tamutap-muted">Restaurant operations, run clearly from menu to closeout.</p>
            </div>
            <div class="flex flex-wrap gap-x-8 gap-y-3 text-sm font-medium text-tamutap-muted">
                <a href="#product" class="hover:text-tamutap-primary">Product</a>
                <a href="#flow" class="hover:text-tamutap-primary">Flow</a>
                <a href="#details" class="hover:text-tamutap-primary">Details</a>
                <a href="{{ route('login') }}" class="hover:text-tamutap-primary">Sign in</a>
            </div>
            <p class="text-xs text-tamutap-muted">&copy; {{ now()->year }} {{ config('app.name', 'TamuTap') }}</p>
        </div>
    </footer>

    <script>
        (() => {
            const menuButton = document.getElementById('landing-menu-button');
            const mobileMenu = document.getElementById('landing-mobile-menu');

            if (menuButton && mobileMenu) {
                menuButton.addEventListener('click', () => {
                    const isOpen = !mobileMenu.classList.contains('hidden');
                    mobileMenu.classList.toggle('hidden', isOpen);
                    menuButton.setAttribute('aria-expanded', String(!isOpen));
                    menuButton.setAttribute('aria-label', isOpen ? 'Open menu' : 'Close menu');
                });

                mobileMenu.querySelectorAll('a').forEach((link) => {
                    link.addEventListener('click', () => {
                        mobileMenu.classList.add('hidden');
                        menuButton.setAttribute('aria-expanded', 'false');
                        menuButton.setAttribute('aria-label', 'Open menu');
                    });
                });
            }

            const tabs = Array.from(document.querySelectorAll('[data-flow-tab]'));
            const panels = Array.from(document.querySelectorAll('[data-flow-panel]'));
            const flowStage = document.getElementById('flow-tour');
            const flowViewport = document.querySelector('[data-flow-viewport]');
            const flowProgress = document.getElementById('flow-tour-progress');
            const flowCurrent = document.querySelector('[data-flow-current]');
            const flowToggle = document.getElementById('flow-tour-toggle');
            const flowToggleLabel = document.getElementById('flow-tour-toggle-label');
            const flowPauseIcon = document.getElementById('flow-tour-pause-icon');
            const flowPlayIcon = document.getElementById('flow-tour-play-icon');
            const motionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
            let currentFlowIndex = 0;
            let flowPaused = motionQuery.matches;
            let flowHovered = false;
            let flowVisible = false;

            const flowIsPaused = () => flowPaused || flowHovered || !flowVisible || motionQuery.matches;

            const syncFlowPlayback = () => {
                if (!flowStage) {
                    return;
                }

                const paused = flowIsPaused();
                flowStage.classList.add('is-running');
                flowStage.classList.toggle('is-paused', paused);

                if (flowToggle) {
                    flowToggle.hidden = motionQuery.matches;
                }

                if (flowToggleLabel) {
                    flowToggleLabel.textContent = flowPaused ? 'Play tour' : 'Pause tour';
                }

                if (flowPauseIcon && flowPlayIcon) {
                    flowPauseIcon.classList.toggle('hidden', flowPaused);
                    flowPlayIcon.classList.toggle('hidden', !flowPaused);
                }
            };

            const restartFlowTimer = () => {
                if (!flowStage) {
                    return;
                }

                flowStage.classList.remove('is-running');
                void flowStage.offsetWidth;
                flowStage.classList.add('is-running');
                syncFlowPlayback();
            };

            const activateFlowTab = (tabId, focusTab = false) => {
                tabs.forEach((tab) => {
                    const isActive = tab.dataset.flowTab === tabId;
                    tab.classList.toggle('is-active', isActive);
                    tab.classList.toggle('bg-tamutap-primary', isActive);
                    tab.classList.toggle('text-white', isActive);
                    tab.classList.toggle('border-tamutap-primary', isActive);
                    tab.classList.toggle('bg-transparent', !isActive);
                    tab.classList.toggle('text-tamutap-muted', !isActive);
                    tab.classList.toggle('border-tamutap-border', !isActive);
                    tab.setAttribute('aria-selected', String(isActive));
                    tab.tabIndex = isActive ? 0 : -1;
                    if (focusTab && isActive) {
                        tab.focus();
                    }
                });

                panels.forEach((panel) => {
                    const isActive = panel.dataset.flowPanel === tabId;
                    panel.classList.toggle('hidden', !isActive);
                    panel.classList.toggle('is-active', isActive);
                });

                const activeIndex = tabs.findIndex((tab) => tab.dataset.flowTab === tabId);
                if (activeIndex >= 0) {
                    currentFlowIndex = activeIndex;
                }

                if (flowCurrent) {
                    flowCurrent.textContent = String(currentFlowIndex + 1);
                }

                restartFlowTimer();
            };

            tabs.forEach((tab, index) => {
                tab.addEventListener('click', () => activateFlowTab(tab.dataset.flowTab));

                tab.addEventListener('keydown', (event) => {
                    const key = event.key;
                    if (!['ArrowDown', 'ArrowRight', 'ArrowUp', 'ArrowLeft', 'Home', 'End'].includes(key)) {
                        return;
                    }

                    event.preventDefault();
                    let nextIndex = index;

                    if (key === 'ArrowDown' || key === 'ArrowRight') {
                        nextIndex = (index + 1) % tabs.length;
                    } else if (key === 'ArrowUp' || key === 'ArrowLeft') {
                        nextIndex = (index - 1 + tabs.length) % tabs.length;
                    } else if (key === 'Home') {
                        nextIndex = 0;
                    } else if (key === 'End') {
                        nextIndex = tabs.length - 1;
                    }

                    activateFlowTab(tabs[nextIndex].dataset.flowTab, true);
                });
            });

            if (flowToggle) {
                flowToggle.addEventListener('click', () => {
                    flowPaused = !flowPaused;
                    syncFlowPlayback();
                });
            }

            if (flowViewport) {
                flowViewport.addEventListener('pointerenter', () => {
                    flowHovered = true;
                    syncFlowPlayback();
                });

                flowViewport.addEventListener('pointerleave', () => {
                    flowHovered = false;
                    syncFlowPlayback();
                });

                flowViewport.addEventListener('focusin', () => {
                    flowHovered = true;
                    syncFlowPlayback();
                });

                flowViewport.addEventListener('focusout', (event) => {
                    if (!flowViewport.contains(event.relatedTarget)) {
                        flowHovered = false;
                        syncFlowPlayback();
                    }
                });
            }

            if (flowProgress) {
                flowProgress.addEventListener('animationend', () => {
                    if (flowIsPaused()) {
                        restartFlowTimer();

                        return;
                    }

                    const nextIndex = (currentFlowIndex + 1) % tabs.length;
                    activateFlowTab(tabs[nextIndex].dataset.flowTab);
                });
            }

            if (flowStage && 'IntersectionObserver' in window) {
                const flowObserver = new IntersectionObserver((entries) => {
                    entries.forEach((entry) => {
                        flowVisible = entry.isIntersecting;
                        syncFlowPlayback();
                    });
                }, { threshold: 0.25 });

                flowObserver.observe(flowStage);
            } else {
                flowVisible = true;
                syncFlowPlayback();
            }

            const handleMotionPreferenceChange = () => {
                if (motionQuery.matches) {
                    flowPaused = true;
                }
                syncFlowPlayback();
            };

            if (typeof motionQuery.addEventListener === 'function') {
                motionQuery.addEventListener('change', handleMotionPreferenceChange);
            } else if (typeof motionQuery.addListener === 'function') {
                motionQuery.addListener(handleMotionPreferenceChange);
            }

            restartFlowTimer();
        })();
    </script>
</body>
</html>
