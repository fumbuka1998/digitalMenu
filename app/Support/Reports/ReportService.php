<?php

namespace App\Support\Reports;

use App\Enums\OrderStatus;
use App\Enums\PaymentTransactionStatus;
use App\Enums\RefundStatus;
use App\Models\CashierShift;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\TenantScope;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ReportService
{
    /**
     * @return array<int, string>
     */
    public static function exportTypes(): array
    {
        return [
            'summary',
            'daily',
            'items',
            'payments',
            'categories',
            'cashiers',
            'discounts',
            'cancelled_orders',
            'refunds',
            'shifts',
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function exportFormats(): array
    {
        return ['csv', 'xlsx', 'pdf'];
    }

    /**
     * @return array<string, array<int, string>>
     */
    public static function permissionMap(): array
    {
        return [
            'summary' => ['reports.view'],
            'daily' => ['reports.view'],
            'items' => ['reports.view'],
            'payments' => ['reports.view', 'reports.financial.view'],
            'categories' => ['reports.view', 'reports.categories.view'],
            'cashiers' => ['reports.view', 'reports.cashiers.view'],
            'discounts' => ['reports.view', 'reports.financial.view', 'reports.discounts.view'],
            'cancelled_orders' => ['reports.view', 'reports.cancelled.view'],
            'refunds' => ['reports.view', 'reports.financial.view', 'reports.refunds.view'],
            'shifts' => ['reports.view', 'reports.financial.view', 'reports.shifts.view'],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function catalogue(): array
    {
        $labels = [
            'summary' => 'Summary',
            'daily' => 'Daily Sales',
            'items' => 'Top Items',
            'payments' => 'Payments',
            'categories' => 'Categories',
            'cashiers' => 'Cashiers',
            'discounts' => 'Discounts',
            'cancelled_orders' => 'Cancelled Orders',
            'refunds' => 'Refunds',
            'shifts' => 'Cashier Shifts',
        ];

        return array_map(fn (string $type): array => [
            'type' => $type,
            'label' => $labels[$type] ?? Str::headline($type),
            'permissions' => self::permissionMap()[$type] ?? ['reports.view'],
            'formats' => self::exportFormats(),
        ], self::exportTypes());
    }

    /**
     * @return array<string, mixed>
     */
    public function build(Tenant $tenant, Carbon $from, Carbon $to, ?int $branchId, bool $canFinancial): array
    {
        $summary = $this->summary($from, $to, $branchId);
        $dayCount = $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) + 1;
        $previousFrom = $from->copy()->subDays($dayCount)->startOfDay();
        $previousTo = $from->copy()->subDay()->endOfDay();
        $previousSummary = $this->summary($previousFrom, $previousTo, $branchId);

        $orderBase = $this->orderQuery($from, $to, $branchId);
        $salesBase = (clone $orderBase)->whereNotIn('status', $this->excludedStatuses());

        $ordersByStatus = (clone $orderBase)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->orderBy('status')
            ->pluck('total', 'status');

        $ordersByType = (clone $orderBase)
            ->select('order_type', DB::raw('COUNT(*) as total'), DB::raw('SUM(grand_total) as amount'))
            ->groupBy('order_type')
            ->orderBy('order_type')
            ->get();

        $dailyTrend = $this->dailyTrend($from, $to, $branchId);
        $topItems = $this->topItems($tenant, $from, $to, $branchId, 10);
        $topCategories = $this->topCategories($tenant, $from, $to, $branchId, 10);
        $paymentSummary = collect();
        $refundTotal = '0.00';
        $outstanding = '0.00';
        $shifts = collect();

        if ($canFinancial) {
            $paymentSummary = $this->paymentSummary($from, $to, $branchId);
            $refundTotal = $this->refundTotal($tenant, $from, $to, $branchId);
            $outstanding = (string) (clone $salesBase)
                ->whereNotIn('payment_status', ['paid', 'refunded'])
                ->sum('balance_due');
            $shifts = CashierShift::query()
                ->with(['user:id,name', 'branch:id,name'])
                ->where(function ($query) use ($from, $to): void {
                    $query->whereBetween('opened_at', [$from, $to])
                        ->orWhereBetween('closed_at', [$from, $to]);
                })
                ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
                ->latest('opened_at')
                ->limit(20)
                ->get();
        }

        $peakHours = $this->peakHours($from, $to, $branchId);
        $branchComparison = $this->branchComparison($tenant, $from, $to);

        return [
            'from' => $from,
            'to' => $to,
            'previousFrom' => $previousFrom,
            'previousTo' => $previousTo,
            'branchId' => $branchId,
            'totalOrders' => $summary['totalOrders'],
            'completedOrders' => $summary['completedOrders'],
            'cancelledOrders' => $summary['cancelledOrders'],
            'grossSales' => $summary['grossSales'],
            'avgOrderValue' => $summary['avgOrderValue'],
            'previousTotalOrders' => $previousSummary['totalOrders'],
            'previousGrossSales' => $previousSummary['grossSales'],
            'previousAvgOrderValue' => $previousSummary['avgOrderValue'],
            'ordersChange' => $this->percentageChange($summary['totalOrders'], $previousSummary['totalOrders']),
            'salesChange' => $this->percentageChange((float) $summary['grossSales'], (float) $previousSummary['grossSales']),
            'avgOrderChange' => $this->percentageChange($summary['avgOrderValue'], $previousSummary['avgOrderValue']),
            'ordersByStatus' => $ordersByStatus,
            'ordersByType' => $ordersByType,
            'dailyTrend' => $dailyTrend,
            'paymentSummary' => $paymentSummary,
            'refundTotal' => $refundTotal,
            'outstanding' => $outstanding,
            'shifts' => $shifts,
            'topItems' => $topItems,
            'topCategories' => $topCategories,
            'peakHours' => $peakHours,
            'branchComparison' => $branchComparison,
            'canFinancial' => $canFinancial,
            'charts' => $this->chartPayload($dailyTrend, $paymentSummary, $topItems, $topCategories, $peakHours, $branchComparison, $branchId),
        ];
    }

    /**
     * @return array{headings: array<int, string>, rows: array<int, array<int, mixed>>, title: string, summary: array<string, string>}
     */
    public function exportPayload(Tenant $tenant, array $report, string $type, Carbon $from, Carbon $to, ?int $branchId): array
    {
        return match ($type) {
            'summary' => $this->summaryPayload($report),
            'daily' => $this->dailyPayload($report),
            'items' => $this->itemsPayload($report),
            'payments' => $this->paymentsPayload($report),
            'categories' => $this->categoriesPayload($tenant, $from, $to, $branchId),
            'cashiers' => $this->cashiersPayload($tenant, $from, $to, $branchId),
            'discounts' => $this->discountsPayload($tenant, $from, $to, $branchId),
            'cancelled_orders' => $this->cancelledOrdersPayload($tenant, $from, $to, $branchId),
            'refunds' => $this->refundsPayload($tenant, $from, $to, $branchId),
            'shifts' => $this->shiftsPayload($tenant, $from, $to, $branchId),
            default => throw new InvalidArgumentException("Unsupported report export type: {$type}"),
        };
    }

    /**
     * @param  array<string, mixed>  $report
     */
    public function csv(array $report, string $type, Tenant $tenant, Carbon $from, Carbon $to, ?int $branchId): string
    {
        $payload = $this->exportPayload($tenant, $report, $type, $from, $to, $branchId);

        return $this->csvFromRows($payload['headings'], $payload['rows']);
    }

    public function filename(string $type, string $format, Carbon $from, Carbon $to): string
    {
        $safeType = Str::of($type)->slug('_')->value();
        $safeFormat = Str::of($format)->lower()->value();

        return "report-{$safeType}-{$from->toDateString()}-{$to->toDateString()}.{$safeFormat}";
    }

    public function neutralizeSpreadsheetValue(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $trimmed = ltrim($value);

        if ($trimmed !== '' && preg_match('/^[=\+\-@\t]/', $trimmed) === 1) {
            return "'".$value;
        }

        return $value;
    }

    /**
     * @return array<int, string>
     */
    private function excludedStatuses(): array
    {
        return [OrderStatus::Cancelled->value, OrderStatus::Rejected->value];
    }

    private function orderQuery(Carbon $from, Carbon $to, ?int $branchId)
    {
        return Order::query()
            ->whereBetween('created_at', [$from, $to])
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId));
    }

    /**
     * @return array{totalOrders:int,completedOrders:int,cancelledOrders:int,grossSales:string,avgOrderValue:float}
     */
    private function summary(Carbon $from, Carbon $to, ?int $branchId): array
    {
        $excludedStatuses = $this->excludedStatuses();
        $orderBase = $this->orderQuery($from, $to, $branchId);
        $salesBase = (clone $orderBase)->whereNotIn('status', $excludedStatuses);
        $qualifyingOrders = (clone $salesBase)->count();
        $grossSales = (string) (clone $salesBase)->sum('grand_total');

        return [
            'totalOrders' => (clone $orderBase)->count(),
            'completedOrders' => (clone $orderBase)->where('status', OrderStatus::Completed->value)->count(),
            'cancelledOrders' => (clone $orderBase)->whereIn('status', $excludedStatuses)->count(),
            'grossSales' => $grossSales,
            'avgOrderValue' => $qualifyingOrders > 0 ? round((float) $grossSales / $qualifyingOrders, 2) : 0.0,
        ];
    }

    /**
     * @return Collection<int, array{date:string,sales:float,orders:int,salesPercent:float,ordersPercent:float}>
     */
    private function dailyTrend(Carbon $from, Carbon $to, ?int $branchId): Collection
    {
        $rows = (clone $this->orderQuery($from, $to, $branchId))
            ->whereNotIn('status', $this->excludedStatuses())
            ->selectRaw('DATE(created_at) as day, COUNT(*) as orders, COALESCE(SUM(grand_total), 0) as sales')
            ->groupByRaw('DATE(created_at)')
            ->orderBy('day')
            ->get()
            ->keyBy('day');

        $trend = collect();
        $cursor = $from->copy()->startOfDay();

        while ($cursor->lte($to)) {
            $date = $cursor->toDateString();
            $row = $rows->get($date);
            $trend->push([
                'date' => $date,
                'sales' => (float) ($row->sales ?? 0),
                'orders' => (int) ($row->orders ?? 0),
                'salesPercent' => 0.0,
                'ordersPercent' => 0.0,
            ]);
            $cursor->addDay();
        }

        $maxSales = (float) $trend->max('sales');
        $maxOrders = (int) $trend->max('orders');

        return $trend->map(function (array $day) use ($maxSales, $maxOrders): array {
            $day['salesPercent'] = $maxSales > 0 ? round(($day['sales'] / $maxSales) * 100, 2) : 0.0;
            $day['ordersPercent'] = $maxOrders > 0 ? round(($day['orders'] / $maxOrders) * 100, 2) : 0.0;

            return $day;
        });
    }

    private function percentageChange(float $current, float $previous): ?float
    {
        if ($previous <= 0.0) {
            return null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }

    private function paymentSummary(Carbon $from, Carbon $to, ?int $branchId): Collection
    {
        return Payment::query()
            ->where('status', PaymentTransactionStatus::Succeeded->value)
            ->whereBetween('confirmed_at', [$from, $to])
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->leftJoin('payment_methods', 'payment_methods.id', '=', 'payments.payment_method_id')
            ->selectRaw("COALESCE(payment_methods.name, payments.provider, 'Unknown') as method_name, SUM(payments.amount) as total, COUNT(*) as count")
            ->groupByRaw("COALESCE(payment_methods.name, payments.provider, 'Unknown')")
            ->orderByDesc('total')
            ->get();
    }

    private function refundTotal(Tenant $tenant, Carbon $from, Carbon $to, ?int $branchId): string
    {
        return (string) Refund::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('status', RefundStatus::Succeeded->value)
            ->whereBetween('processed_at', [$from, $to])
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->sum('amount');
    }

    private function topItems(Tenant $tenant, Carbon $from, Carbon $to, ?int $branchId, int $limit = 10): Collection
    {
        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.tenant_id', $tenant->id)
            ->whereBetween('orders.created_at', [$from, $to])
            ->whereNotIn('orders.status', $this->excludedStatuses())
            ->when($branchId, fn ($query) => $query->where('orders.branch_id', $branchId))
            ->select('order_items.item_name', DB::raw('SUM(order_items.quantity) as qty'), DB::raw('SUM(order_items.line_total) as revenue'))
            ->groupBy('order_items.item_name')
            ->orderByDesc('qty')
            ->orderBy('order_items.item_name')
            ->limit($limit)
            ->get();
    }

    private function topCategories(Tenant $tenant, Carbon $from, Carbon $to, ?int $branchId, int $limit = 10): Collection
    {
        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.tenant_id', $tenant->id)
            ->whereBetween('orders.created_at', [$from, $to])
            ->whereNotIn('orders.status', $this->excludedStatuses())
            ->when($branchId, fn ($query) => $query->where('orders.branch_id', $branchId))
            ->selectRaw("MAX(COALESCE(NULLIF(order_items.category_name, ''), 'Uncategorized')) as category_name, SUM(order_items.quantity) as qty, SUM(order_items.line_total) as revenue")
            ->groupBy(DB::raw("COALESCE(NULLIF(order_items.category_name, ''), 'Uncategorized')"))
            ->orderByDesc('revenue')
            ->limit($limit)
            ->get();
    }

    private function peakHours(Carbon $from, Carbon $to, ?int $branchId): Collection
    {
        $hourExpression = $this->hourExpression();

        $rows = (clone $this->orderQuery($from, $to, $branchId))
            ->whereNotIn('status', $this->excludedStatuses())
            ->selectRaw("{$hourExpression} as hour_of_day, COUNT(*) as orders, COALESCE(SUM(grand_total), 0) as sales")
            ->groupByRaw($hourExpression)
            ->get()
            ->keyBy('hour_of_day');

        return collect(range(0, 23))->map(function (int $hour) use ($rows): array {
            $row = $rows->get($hour);

            return [
                'hour' => str_pad((string) $hour, 2, '0', STR_PAD_LEFT).':00',
                'orders' => (int) ($row->orders ?? 0),
                'sales' => (float) ($row->sales ?? 0),
            ];
        });
    }

    private function branchComparison(Tenant $tenant, Carbon $from, Carbon $to): Collection
    {
        return DB::table('orders')
            ->leftJoin('branches', 'branches.id', '=', 'orders.branch_id')
            ->where('orders.tenant_id', $tenant->id)
            ->whereBetween('orders.created_at', [$from, $to])
            ->whereNotIn('orders.status', $this->excludedStatuses())
            ->selectRaw("COALESCE(branches.name, 'Unassigned') as branch_name, COUNT(*) as orders, COALESCE(SUM(orders.grand_total), 0) as sales")
            ->groupByRaw("COALESCE(branches.name, 'Unassigned')")
            ->orderByDesc('sales')
            ->get();
    }

    /**
     * @param  Collection<int, array{date:string,sales:float,orders:int,salesPercent:float,ordersPercent:float}>  $dailyTrend
     * @param  Collection<int, mixed>  $paymentSummary
     * @param  Collection<int, mixed>  $topItems
     * @param  Collection<int, mixed>  $topCategories
     * @param  Collection<int, array{hour:string,orders:int,sales:float}>  $peakHours
     * @param  Collection<int, mixed>  $branchComparison
     * @return array<string, mixed>
     */
    private function chartPayload(Collection $dailyTrend, Collection $paymentSummary, Collection $topItems, Collection $topCategories, Collection $peakHours, Collection $branchComparison, ?int $branchId): array
    {
        return [
            'salesTrend' => [
                'labels' => $dailyTrend->pluck('date')->values()->all(),
                'sales' => $dailyTrend->pluck('sales')->map(fn ($value): float => round((float) $value, 2))->values()->all(),
                'orders' => $dailyTrend->pluck('orders')->map(fn ($value): int => (int) $value)->values()->all(),
            ],
            'paymentMix' => [
                'labels' => $paymentSummary->pluck('method_name')->values()->all(),
                'series' => $paymentSummary->pluck('total')->map(fn ($value): float => round((float) $value, 2))->values()->all(),
            ],
            'topItems' => [
                'labels' => $topItems->pluck('item_name')->values()->all(),
                'series' => $topItems->pluck('revenue')->map(fn ($value): float => round((float) $value, 2))->values()->all(),
            ],
            'topCategories' => [
                'labels' => $topCategories->pluck('category_name')->values()->all(),
                'series' => $topCategories->pluck('revenue')->map(fn ($value): float => round((float) $value, 2))->values()->all(),
            ],
            'peakHours' => [
                'labels' => $peakHours->pluck('hour')->values()->all(),
                'orders' => $peakHours->pluck('orders')->map(fn ($value): int => (int) $value)->values()->all(),
            ],
            'branchComparison' => [
                'labels' => $branchComparison->pluck('branch_name')->values()->all(),
                'sales' => $branchComparison->pluck('sales')->map(fn ($value): float => round((float) $value, 2))->values()->all(),
                'orders' => $branchComparison->pluck('orders')->map(fn ($value): int => (int) $value)->values()->all(),
            ],
            'mode' => $branchId ? 'peak_hours' : 'branch_comparison',
        ];
    }

    /**
     * @param  array<string, mixed>  $report
     * @return array{headings: array<int, string>, rows: array<int, array<int, mixed>>, title: string, summary: array<string, string>}
     */
    private function summaryPayload(array $report): array
    {
        $rows = [
            ['Current period', $this->periodLabel($report['from'], $report['to']), $report['totalOrders'], $this->money($report['grossSales']), $this->money($report['avgOrderValue']), $report['completedOrders'], $report['cancelledOrders']],
            ['Previous period', $this->periodLabel($report['previousFrom'], $report['previousTo']), $report['previousTotalOrders'], $this->money($report['previousGrossSales']), $this->money($report['previousAvgOrderValue']), '', ''],
        ];

        return [
            'title' => 'Summary Report',
            'headings' => ['Period', 'Dates', 'Orders', 'Gross Sales', 'Average Order Value', 'Completed', 'Cancelled / Rejected'],
            'rows' => $rows,
            'summary' => [
                'Current Gross Sales' => $this->money($report['grossSales']),
                'Current Orders' => (string) $report['totalOrders'],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $report
     * @return array{headings: array<int, string>, rows: array<int, array<int, mixed>>, title: string, summary: array<string, string>}
     */
    private function dailyPayload(array $report): array
    {
        return [
            'title' => 'Daily Sales Report',
            'headings' => ['Date', 'Orders', 'Gross Sales'],
            'rows' => collect($report['dailyTrend'])->map(fn (array $day): array => [$day['date'], $day['orders'], $this->money($day['sales'])])->all(),
            'summary' => [],
        ];
    }

    /**
     * @param  array<string, mixed>  $report
     * @return array{headings: array<int, string>, rows: array<int, array<int, mixed>>, title: string, summary: array<string, string>}
     */
    private function itemsPayload(array $report): array
    {
        return [
            'title' => 'Items Report',
            'headings' => ['Item', 'Quantity', 'Revenue'],
            'rows' => collect($report['topItems'])->map(fn ($item): array => [$item->item_name, $this->quantity($item->qty), $this->money($item->revenue)])->all(),
            'summary' => [],
        ];
    }

    /**
     * @param  array<string, mixed>  $report
     * @return array{headings: array<int, string>, rows: array<int, array<int, mixed>>, title: string, summary: array<string, string>}
     */
    private function paymentsPayload(array $report): array
    {
        $rows = collect($report['paymentSummary'])->map(fn ($row): array => [$row->method_name, $row->count, $this->money($row->total)])->all();
        $rows[] = ['Refunds (processed)', '', $this->money($report['refundTotal'])];

        return [
            'title' => 'Payments Report',
            'headings' => ['Method', 'Transactions', 'Amount'],
            'rows' => $rows,
            'summary' => ['Outstanding' => $this->money($report['outstanding'])],
        ];
    }

    /**
     * @return array{headings: array<int, string>, rows: array<int, array<int, mixed>>, title: string, summary: array<string, string>}
     */
    private function categoriesPayload(Tenant $tenant, Carbon $from, Carbon $to, ?int $branchId): array
    {
        $rows = $this->topCategories($tenant, $from, $to, $branchId, 100)
            ->map(fn ($row): array => [$row->category_name, $this->quantity($row->qty), $this->money($row->revenue)])
            ->all();

        return [
            'title' => 'Categories Report',
            'headings' => ['Category', 'Quantity', 'Revenue'],
            'rows' => $rows,
            'summary' => [],
        ];
    }

    /**
     * @return array{headings: array<int, string>, rows: array<int, array<int, mixed>>, title: string, summary: array<string, string>}
     */
    private function cashiersPayload(Tenant $tenant, Carbon $from, Carbon $to, ?int $branchId): array
    {
        $ordersPlaced = DB::table('orders')
            ->join('users', 'users.id', '=', 'orders.placed_by_user_id')
            ->where('orders.tenant_id', $tenant->id)
            ->whereBetween('orders.created_at', [$from, $to])
            ->when($branchId, fn ($query) => $query->where('orders.branch_id', $branchId))
            ->selectRaw('users.id as user_id, users.name as user_name, COUNT(*) as orders_placed, COALESCE(SUM(CASE WHEN orders.status NOT IN (?, ?) THEN orders.grand_total ELSE 0 END), 0) as orders_sales', $this->excludedStatuses())
            ->groupBy('users.id', 'users.name')
            ->get()
            ->keyBy('user_id');

        $paymentsCollected = DB::table('payments')
            ->join('users', 'users.id', '=', 'payments.received_by_user_id')
            ->where('payments.tenant_id', $tenant->id)
            ->where('payments.status', PaymentTransactionStatus::Succeeded->value)
            ->whereBetween('payments.confirmed_at', [$from, $to])
            ->when($branchId, fn ($query) => $query->where('payments.branch_id', $branchId))
            ->selectRaw('users.id as user_id, users.name as user_name, COUNT(*) as payments_count, COALESCE(SUM(payments.amount), 0) as payments_collected')
            ->groupBy('users.id', 'users.name')
            ->get()
            ->keyBy('user_id');

        $userIds = $ordersPlaced->keys()->merge($paymentsCollected->keys())->unique()->values();
        $users = User::query()->whereIn('id', $userIds)->pluck('name', 'id');

        $rows = $userIds->map(function (int $userId) use ($ordersPlaced, $paymentsCollected, $users): array {
            $placed = $ordersPlaced->get($userId);
            $collected = $paymentsCollected->get($userId);

            return [
                $users->get($userId, $placed->user_name ?? $collected->user_name ?? 'Unknown'),
                (int) ($placed->orders_placed ?? 0),
                $this->money($placed->orders_sales ?? 0),
                (int) ($collected->payments_count ?? 0),
                $this->money($collected->payments_collected ?? 0),
            ];
        })->sortBy(fn (array $row): string => $row[0])->values()->all();

        return [
            'title' => 'Cashiers Report',
            'headings' => ['Cashier', 'Orders Placed', 'Sales from Placed Orders', 'Payments Collected', 'Amount Collected'],
            'rows' => $rows,
            'summary' => [],
        ];
    }

    /**
     * @return array{headings: array<int, string>, rows: array<int, array<int, mixed>>, title: string, summary: array<string, string>}
     */
    private function discountsPayload(Tenant $tenant, Carbon $from, Carbon $to, ?int $branchId): array
    {
        $rows = DB::table('orders')
            ->leftJoin('users as approvers', 'approvers.id', '=', 'orders.discount_approved_by_user_id')
            ->leftJoin('users as placers', 'placers.id', '=', 'orders.placed_by_user_id')
            ->where('orders.tenant_id', $tenant->id)
            ->whereBetween('orders.created_at', [$from, $to])
            ->when($branchId, fn ($query) => $query->where('orders.branch_id', $branchId))
            ->where(function ($query): void {
                $query->where('orders.discount_total', '>', 0)
                    ->orWhereNotNull('orders.coupon_code');
            })
            ->selectRaw('orders.order_number, orders.created_at, placers.name as placed_by, orders.discount_total, orders.coupon_code, orders.discount_reason, approvers.name as approved_by')
            ->orderByDesc('orders.created_at')
            ->get()
            ->map(fn ($row): array => [
                $row->order_number,
                Carbon::parse($row->created_at)->format('Y-m-d H:i'),
                $row->placed_by ?? '—',
                $this->money($row->discount_total),
                $row->coupon_code ?? '—',
                $row->discount_reason ?? '—',
                $row->approved_by ?? '—',
            ])
            ->all();

        $totalDiscount = DB::table('orders')
            ->where('tenant_id', $tenant->id)
            ->whereBetween('created_at', [$from, $to])
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->sum('discount_total');

        return [
            'title' => 'Discounts Report',
            'headings' => ['Order', 'Date', 'Placed By', 'Discount Amount', 'Coupon', 'Reason', 'Approved By'],
            'rows' => $rows,
            'summary' => ['Total Discounts' => $this->money($totalDiscount)],
        ];
    }

    /**
     * @return array{headings: array<int, string>, rows: array<int, array<int, mixed>>, title: string, summary: array<string, string>}
     */
    private function cancelledOrdersPayload(Tenant $tenant, Carbon $from, Carbon $to, ?int $branchId): array
    {
        $rows = DB::table('orders')
            ->leftJoin('users as placers', 'placers.id', '=', 'orders.placed_by_user_id')
            ->where('orders.tenant_id', $tenant->id)
            ->whereIn('orders.status', $this->excludedStatuses())
            ->whereBetween('orders.created_at', [$from, $to])
            ->when($branchId, fn ($query) => $query->where('orders.branch_id', $branchId))
            ->selectRaw('orders.id, orders.order_number, orders.status, orders.created_at, orders.cancelled_at, orders.cancellation_reason, orders.grand_total, placers.name as placed_by')
            ->orderByDesc('orders.created_at')
            ->get();

        $actors = DB::table('order_status_histories')
            ->join('users', 'users.id', '=', 'order_status_histories.changed_by_user_id')
            ->whereIn('order_status_histories.order_id', $rows->pluck('id')->all() ?: [0])
            ->whereIn('order_status_histories.to_status', $this->excludedStatuses())
            ->selectRaw('order_status_histories.order_id, MAX(order_status_histories.id) as history_id')
            ->groupBy('order_status_histories.order_id')
            ->pluck('history_id', 'order_id');

        $actorNames = collect();
        if ($actors->isNotEmpty()) {
            $actorNames = DB::table('order_status_histories')
                ->join('users', 'users.id', '=', 'order_status_histories.changed_by_user_id')
                ->whereIn('order_status_histories.id', $actors->values()->all())
                ->pluck('users.name', 'order_status_histories.order_id');
        }

        return [
            'title' => 'Cancelled Orders Report',
            'headings' => ['Order', 'Status', 'Created At', 'Cancelled At', 'Placed By', 'Cancelled By', 'Reason', 'Amount'],
            'rows' => $rows->map(fn ($row): array => [
                $row->order_number,
                Str::headline((string) $row->status),
                Carbon::parse($row->created_at)->format('Y-m-d H:i'),
                $row->cancelled_at ? Carbon::parse($row->cancelled_at)->format('Y-m-d H:i') : '—',
                $row->placed_by ?? '—',
                $actorNames->get($row->id, '—'),
                $row->cancellation_reason ?? '—',
                $this->money($row->grand_total),
            ])->all(),
            'summary' => ['Cancelled/Rejected Orders' => (string) $rows->count()],
        ];
    }

    /**
     * @return array{headings: array<int, string>, rows: array<int, array<int, mixed>>, title: string, summary: array<string, string>}
     */
    private function refundsPayload(Tenant $tenant, Carbon $from, Carbon $to, ?int $branchId): array
    {
        $rows = DB::table('refunds')
            ->leftJoin('payments', 'payments.id', '=', 'refunds.payment_id')
            ->leftJoin('payment_methods', 'payment_methods.id', '=', 'payments.payment_method_id')
            ->leftJoin('orders', 'orders.id', '=', 'refunds.order_id')
            ->leftJoin('users', 'users.id', '=', 'refunds.requested_by_user_id')
            ->where('refunds.tenant_id', $tenant->id)
            ->where('refunds.status', RefundStatus::Succeeded->value)
            ->whereBetween('refunds.processed_at', [$from, $to])
            ->when($branchId, fn ($query) => $query->where('refunds.branch_id', $branchId))
            ->selectRaw("refunds.refund_number, orders.order_number, refunds.amount, refunds.processed_at, refunds.reason, users.name as requested_by, COALESCE(payment_methods.name, payments.provider, 'Unknown') as method_name")
            ->orderByDesc('refunds.processed_at')
            ->get();

        return [
            'title' => 'Refunds Report',
            'headings' => ['Refund', 'Order', 'Processed At', 'Method', 'Amount', 'Reason', 'Requested By'],
            'rows' => $rows->map(fn ($row): array => [
                $row->refund_number,
                $row->order_number ?? '—',
                $row->processed_at ? Carbon::parse($row->processed_at)->format('Y-m-d H:i') : '—',
                $row->method_name,
                $this->money($row->amount),
                $row->reason ?? '—',
                $row->requested_by ?? '—',
            ])->all(),
            'summary' => ['Total Refunds' => $this->money($rows->sum('amount'))],
        ];
    }

    /**
     * @return array{headings: array<int, string>, rows: array<int, array<int, mixed>>, title: string, summary: array<string, string>}
     */
    private function shiftsPayload(Tenant $tenant, Carbon $from, Carbon $to, ?int $branchId): array
    {
        $shifts = CashierShift::query()
            ->with(['user:id,name', 'branch:id,name'])
            ->where('tenant_id', $tenant->id)
            ->where(function ($query) use ($from, $to): void {
                $query->whereBetween('opened_at', [$from, $to])
                    ->orWhereBetween('closed_at', [$from, $to]);
            })
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->orderByDesc('opened_at')
            ->get();

        $paymentTotals = DB::table('payments')
            ->where('tenant_id', $tenant->id)
            ->where('status', PaymentTransactionStatus::Succeeded->value)
            ->whereIn('cashier_shift_id', $shifts->pluck('id')->all() ?: [0])
            ->selectRaw('cashier_shift_id, COALESCE(SUM(amount), 0) as total, COUNT(*) as count')
            ->groupBy('cashier_shift_id')
            ->get()
            ->keyBy('cashier_shift_id');

        $movementTotals = DB::table('cash_movements')
            ->where('tenant_id', $tenant->id)
            ->whereIn('cashier_shift_id', $shifts->pluck('id')->all() ?: [0])
            ->selectRaw("cashier_shift_id, COALESCE(SUM(CASE WHEN movement_type IN ('cash_in', 'float_top_up') THEN amount ELSE 0 END), 0) as cash_in, COALESCE(SUM(CASE WHEN movement_type IN ('cash_out', 'expense', 'cash_drop') THEN amount ELSE 0 END), 0) as cash_out")
            ->groupBy('cashier_shift_id')
            ->get()
            ->keyBy('cashier_shift_id');

        $rows = $shifts->map(function (CashierShift $shift) use ($paymentTotals, $movementTotals): array {
            $payments = $paymentTotals->get($shift->id);
            $movements = $movementTotals->get($shift->id);

            return [
                $shift->shift_number,
                $shift->branch?->name ?? '—',
                $shift->user?->name ?? '—',
                Str::headline((string) ($shift->status->value ?? $shift->status)),
                $shift->opened_at?->format('Y-m-d H:i') ?? '—',
                $shift->closed_at?->format('Y-m-d H:i') ?? '—',
                $this->money($shift->opening_cash),
                $this->money($shift->expected_cash),
                $this->money($shift->counted_cash),
                $this->money($shift->variance),
                (int) ($payments->count ?? 0),
                $this->money($payments->total ?? 0),
                $this->money($movements->cash_in ?? 0),
                $this->money($movements->cash_out ?? 0),
            ];
        })->all();

        return [
            'title' => 'Cashier Shifts Report',
            'headings' => ['Shift', 'Branch', 'Cashier', 'Status', 'Opened', 'Closed', 'Opening', 'Expected', 'Counted', 'Variance', 'Payments', 'Payment Amount', 'Cash In', 'Cash Out'],
            'rows' => $rows,
            'summary' => ['Shifts' => (string) count($rows)],
        ];
    }

    private function periodLabel(Carbon $from, Carbon $to): string
    {
        return $from->toDateString().' to '.$to->toDateString();
    }

    private function money(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }

    private function quantity(mixed $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 3, '.', ''), '0'), '.');
    }

    private function hourExpression(): string
    {
        $driver = DB::connection()->getDriverName();

        return match ($driver) {
            'sqlite' => "CAST(strftime('%H', created_at) AS INTEGER)",
            'pgsql' => 'EXTRACT(HOUR FROM created_at)::int',
            default => 'HOUR(created_at)',
        };
    }

    /**
     * @param  array<int, mixed>  $header
     * @param  iterable<array<int, mixed>>  $rows
     */
    private function csvFromRows(array $header, iterable $rows): string
    {
        $lines = [$this->csvLine($header)];

        foreach ($rows as $row) {
            $lines[] = $this->csvLine($row);
        }

        return implode("\r\n", $lines)."\r\n";
    }

    /**
     * @param  array<int, mixed>  $values
     */
    private function csvLine(array $values): string
    {
        return implode(',', array_map(fn (mixed $value): string => $this->csvField($value), $values));
    }

    private function csvField(mixed $value): string
    {
        $text = is_float($value)
            ? number_format($value, 2, '.', '')
            : (string) ($value ?? '');

        $text = str_replace(["\r", "\n"], ' ', trim($text));

        if ($text !== '' && Str::startsWith(ltrim($text), ['=', '+', '-', '@', "\t"])) {
            $text = "'".$text;
        }

        return '"'.str_replace('"', '""', $text).'"';
    }
}
