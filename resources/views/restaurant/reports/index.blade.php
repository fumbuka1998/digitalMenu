@extends('layouts.restaurant')

@section('title', 'Reports')
@section('page-title', 'Reports')
@section('page-subtitle', 'Sales, orders, payments and operational summaries.')

@section('content')
    @php
        $exportParams = [
            'tenant' => $tenant->slug,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'branch_id' => $branchId,
        ];
        $changeLabel = function (?float $change): string {
            if ($change === null) {
                return '—';
            }

            return ($change >= 0 ? '+' : '-').number_format(abs($change), 1).'%';
        };
        $catalogueByType = collect($catalogue)->keyBy('type');
    @endphp

    <div class="col-12">
        <div class="card mb-3">
            <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
                <span class="fw-semibold">Filters</span>
                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-sm btn-outline-dark" href="{{ (\Illuminate\Support\Facades\Route::has('reports.catalogue') ? route('reports.catalogue', $exportParams) : url('/'.$tenant->slug.'/reports/catalogue?'.http_build_query(array_filter($exportParams, fn($v)=>$v!==null && $v!=='')))) }}">Catalogue</a>
                    @foreach (['summary' => 'Summary', 'daily' => 'Daily', 'items' => 'Items'] as $type => $label)
                        @if ($catalogueByType->has($type))
                            <a class="btn btn-sm btn-outline-secondary" href="{{ (\Illuminate\Support\Facades\Route::has('reports.export.format') ? route('reports.export.format', $exportParams + ['report' => $type, 'format' => 'csv']) : url('/'.$tenant->slug.'/reports/export.csv?'.http_build_query(array_filter(['from'=>$from->toDateString(),'to'=>$to->toDateString(),'branch_id'=>$branchId,'type'=>$type], fn($v)=>$v!==null && $v!=='')))) }}">{{ $label }} CSV</a>
                        @endif
                    @endforeach
                    @if ($catalogueByType->has('payments'))
                        <a class="btn btn-sm btn-outline-secondary" href="{{ (\Illuminate\Support\Facades\Route::has('reports.export.format') ? route('reports.export.format', $exportParams + ['report' => 'payments', 'format' => 'csv']) : url('/'.$tenant->slug.'/reports/export.csv?'.http_build_query(array_filter(['from'=>$from->toDateString(),'to'=>$to->toDateString(),'branch_id'=>$branchId,'type'=>'payments'], fn($v)=>$v!==null && $v!=='')))) }}">Payments CSV</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <form method="GET" action="/{{ $tenant->slug }}/reports" class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label">From</label>
                        <input type="date" name="from" class="form-control" value="{{ $from->toDateString() }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">To</label>
                        <input type="date" name="to" class="form-control" value="{{ $to->toDateString() }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Branch</label>
                        <select name="branch_id" class="form-select">
                            <option value="">All branches</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" @selected((string) $branchId === (string) $branch->id)>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-dark w-100">Apply</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <div class="card card-stat h-100">
                    <div class="card-header"><span class="stat-label">Gross Sales</span></div>
                    <div class="stat-value">{{ number_format((float) $grossSales, 2) }}</div>
                    <small class="text-muted d-block">{{ $tenant->default_currency }} · excluding cancelled/rejected</small>
                    <small class="text-muted d-block">vs previous period: {{ $changeLabel($salesChange) }} ({{ number_format((float) $previousGrossSales, 2) }})</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card card-stat h-100">
                    <div class="card-header"><span class="stat-label">Orders</span></div>
                    <div class="stat-value">{{ $totalOrders }}</div>
                    <small class="text-muted d-block">{{ $completedOrders }} completed · {{ $cancelledOrders }} cancelled/rejected</small>
                    <small class="text-muted d-block">vs previous period: {{ $changeLabel($ordersChange) }} ({{ $previousTotalOrders }})</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card card-stat h-100">
                    <div class="card-header"><span class="stat-label">Avg Order Value</span></div>
                    <div class="stat-value">{{ number_format($avgOrderValue, 2) }}</div>
                    <small class="text-muted d-block">Based on qualifying orders</small>
                    <small class="text-muted d-block">vs previous period: {{ $changeLabel($avgOrderChange) }} ({{ number_format((float) $previousAvgOrderValue, 2) }})</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card card-stat h-100">
                    <div class="card-header"><span class="stat-label">Outstanding</span></div>
                    <div class="stat-value">{{ $canFinancial ? number_format((float) $outstanding, 2) : '—' }}</div>
                    <small class="text-muted">{{ $canFinancial ? 'Unpaid/partial balances' : 'Requires financial access' }}</small>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-lg-8">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h2 class="card-title mb-0">Sales Trend</h2>
                        <span class="text-muted small">{{ $from->toDateString() }} – {{ $to->toDateString() }}</span>
                    </div>
                    <div class="card-body">
                        <div id="report-sales-trend" style="min-height: 320px;"></div>
                        <div id="report-sales-trend-empty" class="text-muted d-none">No daily sales in period.</div>
                        <div class="table-responsive mt-3">
                            <table class="table table-sm mb-0 align-middle">
                                <thead><tr><th>Date</th><th class="text-end">Orders</th><th class="text-end">Gross Sales</th></tr></thead>
                                <tbody>
                                    @forelse ($dailyTrend as $day)
                                        <tr>
                                            <td>{{ $day['date'] }}</td>
                                            <td class="text-end">{{ $day['orders'] }}</td>
                                            <td class="text-end">{{ number_format((float) $day['sales'], 2) }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="3" class="text-muted">No daily sales in period.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header"><h2 class="card-title mb-0">Payments by Method</h2></div>
                    <div class="card-body">
                        @if (! $canFinancial)
                            <div class="text-muted">Requires <code>reports.financial.view</code>.</div>
                        @else
                            <div id="report-payment-mix" style="min-height: 320px;"></div>
                            <div id="report-payment-mix-empty" class="text-muted d-none">No successful payments in period.</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header"><h2 class="card-title mb-0">Top Items</h2></div>
                    <div class="card-body">
                        <div id="report-top-items" style="min-height: 320px;"></div>
                        <div id="report-top-items-empty" class="text-muted d-none">No item sales in period.</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header"><h2 class="card-title mb-0">Top Categories</h2></div>
                    <div class="card-body">
                        <div id="report-top-categories" style="min-height: 320px;"></div>
                        <div id="report-top-categories-empty" class="text-muted d-none">No category sales in period.</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header"><h2 class="card-title mb-0">{{ $branchId ? 'Peak Hours' : 'Branch Comparison' }}</h2></div>
                    <div class="card-body">
                        <div id="report-secondary" style="min-height: 320px;"></div>
                        <div id="report-secondary-empty" class="text-muted d-none">No data in period.</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header"><h2 class="card-title">Orders by Status</h2></div>
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead><tr><th>Status</th><th class="text-end">Count</th></tr></thead>
                            <tbody>
                                @forelse ($ordersByStatus as $status => $count)
                                    <tr><td>{{ ucfirst(str_replace('_', ' ', $status)) }}</td><td class="text-end">{{ $count }}</td></tr>
                                @empty
                                    <tr><td colspan="2" class="text-muted">No orders in period.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header"><h2 class="card-title">Orders by Type</h2></div>
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead><tr><th>Type</th><th class="text-end">Orders</th><th class="text-end">Amount</th></tr></thead>
                            <tbody>
                                @forelse ($ordersByType as $row)
                                    <tr>
                                        <td>{{ ucfirst(str_replace('_', ' ', $row->order_type ?? 'unknown')) }}</td>
                                        <td class="text-end">{{ $row->total }}</td>
                                        <td class="text-end">{{ number_format((float) $row->amount, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-muted">No orders in period.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h2 class="card-title mb-0">Recent Cashier Shifts</h2>
                        @if ($catalogueByType->has('shifts'))
                            <a class="btn btn-sm btn-outline-secondary" href="{{ (\Illuminate\Support\Facades\Route::has('reports.show') ? route('reports.show', $exportParams + ['report' => 'shifts']) : url('/'.$tenant->slug.'/reports/shifts?'.http_build_query(array_filter(['from'=>$from->toDateString(),'to'=>$to->toDateString(),'branch_id'=>$branchId], fn($v)=>$v!==null && $v!=='')))) }}">View report</a>
                        @endif
                    </div>
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead>
                                <tr>
                                    <th>Shift</th><th>Branch</th><th>Cashier</th><th>Status</th>
                                    <th class="text-end">Expected</th><th class="text-end">Counted</th><th class="text-end">Variance</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if (! $canFinancial)
                                    <tr><td colspan="7" class="text-muted">Requires <code>reports.financial.view</code>.</td></tr>
                                @else
                                    @forelse ($shifts as $shift)
                                        <tr>
                                            <td><code>{{ $shift->shift_number }}</code></td>
                                            <td>{{ $shift->branch?->name ?? '—' }}</td>
                                            <td>{{ $shift->user?->name ?? '—' }}</td>
                                            <td>{{ ucfirst($shift->status->value ?? $shift->status) }}</td>
                                            <td class="text-end">{{ $shift->expected_cash !== null ? number_format((float) $shift->expected_cash, 2) : '—' }}</td>
                                            <td class="text-end">{{ $shift->counted_cash !== null ? number_format((float) $shift->counted_cash, 2) : '—' }}</td>
                                            <td class="text-end">{{ $shift->variance !== null ? number_format((float) $shift->variance, 2) : '—' }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="7" class="text-muted">No shifts in period.</td></tr>
                                    @endforelse
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof ApexCharts === 'undefined') {
        return;
    }

    const charts = @json($charts);
    const hasData = function (series) {
        return Array.isArray(series) && series.some(function (value) { return Number(value) > 0; });
    };

    const renderOrEmpty = function (selector, emptySelector, options, seriesForCheck) {
        const el = document.querySelector(selector);
        const empty = document.querySelector(emptySelector);
        if (!el) { return; }
        if (!hasData(seriesForCheck)) {
            el.classList.add('d-none');
            if (empty) { empty.classList.remove('d-none'); }
            return;
        }
        new ApexCharts(el, options).render();
    };

    renderOrEmpty('#report-sales-trend', '#report-sales-trend-empty', {
        chart: { type: 'area', height: 320, toolbar: { show: false } },
        stroke: { curve: 'smooth', width: [2, 2] },
        dataLabels: { enabled: false },
        series: [
            { name: 'Gross Sales', data: charts.salesTrend.sales || [] },
            { name: 'Orders', data: charts.salesTrend.orders || [] }
        ],
        xaxis: { categories: charts.salesTrend.labels || [] },
        yaxis: [
            { title: { text: 'Sales' } },
            { opposite: true, title: { text: 'Orders' } }
        ],
        noData: { text: 'No daily sales in period.' }
    }, (charts.salesTrend.sales || []).concat(charts.salesTrend.orders || []));

    const paymentEl = document.querySelector('#report-payment-mix');
    const paymentEmpty = document.querySelector('#report-payment-mix-empty');
    if (paymentEl) {
        if (!hasData(charts.paymentMix.series || [])) {
            paymentEl.classList.add('d-none');
            if (paymentEmpty) { paymentEmpty.classList.remove('d-none'); }
        } else {
            new ApexCharts(paymentEl, {
                chart: { type: 'donut', height: 320 },
                labels: charts.paymentMix.labels || [],
                series: charts.paymentMix.series || [],
                legend: { position: 'bottom' },
                noData: { text: 'No successful payments in period.' }
            }).render();
        }
    }

    renderOrEmpty('#report-top-items', '#report-top-items-empty', {
        chart: { type: 'bar', height: 320, toolbar: { show: false } },
        plotOptions: { bar: { horizontal: true } },
        dataLabels: { enabled: false },
        series: [{ name: 'Revenue', data: charts.topItems.series || [] }],
        xaxis: { categories: charts.topItems.labels || [] },
        noData: { text: 'No item sales in period.' }
    }, charts.topItems.series || []);

    renderOrEmpty('#report-top-categories', '#report-top-categories-empty', {
        chart: { type: 'bar', height: 320, toolbar: { show: false } },
        plotOptions: { bar: { horizontal: true } },
        dataLabels: { enabled: false },
        series: [{ name: 'Revenue', data: charts.topCategories.series || [] }],
        xaxis: { categories: charts.topCategories.labels || [] },
        noData: { text: 'No category sales in period.' }
    }, charts.topCategories.series || []);

    const secondaryIsBranch = charts.mode !== 'peak_hours';
    const secondarySeries = secondaryIsBranch
        ? [{ name: 'Sales', data: charts.branchComparison.sales || [] }, { name: 'Orders', data: charts.branchComparison.orders || [] }]
        : [{ name: 'Orders', data: charts.peakHours.orders || [] }];
    const secondaryLabels = secondaryIsBranch ? (charts.branchComparison.labels || []) : (charts.peakHours.labels || []);
    const secondaryCheck = secondaryIsBranch ? (charts.branchComparison.sales || []).concat(charts.branchComparison.orders || []) : (charts.peakHours.orders || []);
    renderOrEmpty('#report-secondary', '#report-secondary-empty', {
        chart: { type: 'bar', height: 320, toolbar: { show: false } },
        dataLabels: { enabled: false },
        plotOptions: { bar: { columnWidth: '45%' } },
        series: secondarySeries,
        xaxis: { categories: secondaryLabels },
        noData: { text: 'No data in period.' }
    }, secondaryCheck);
});
</script>
@endpush
