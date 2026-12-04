<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Concerns\AuthorizesWorkspacePermissions;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Support\Audit\AuditLogger;
use App\Support\Reports\Exports\ReportArrayExport;
use App\Support\Reports\ReportService;
use App\Support\Subscriptions\SubscriptionService;
use App\Support\Tenancy\TenantContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    use AuthorizesWorkspacePermissions;

    public function __construct(
        private readonly ReportService $reports,
        private readonly SubscriptionService $subscriptions,
    ) {}

    public function index(Request $request, TenantContext $context): View
    {
        $this->authorizeReports($context);

        $filters = $this->reportFilters($request, $context);
        $canFinancial = $context->can('reports.financial.view');
        $report = $this->reports->build(
            $context->tenant(),
            $filters['from'],
            $filters['to'],
            $filters['branchId'],
            $canFinancial,
        );

        return view('restaurant.reports.index', [
            'tenant' => $context->tenant(),
            'branches' => Branch::query()->orderBy('name')->get(['id', 'name']),
            'catalogue' => $this->availableCatalogue($context),
            ...$report,
        ]);
    }

    public function catalogue(Request $request, TenantContext $context): View
    {
        $this->authorizeReports($context);

        $filters = $this->reportFilters($request, $context);

        return view('restaurant.reports.catalogue', [
            'tenant' => $context->tenant(),
            'branches' => Branch::query()->orderBy('name')->get(['id', 'name']),
            'catalogue' => $this->availableCatalogue($context),
            'from' => $filters['from'],
            'to' => $filters['to'],
            'branchId' => $filters['branchId'],
        ]);
    }

    public function show(Request $request, TenantContext $context, string $report): View
    {
        $this->authorizeReports($context);
        $this->authorizeReportType($context, $report);

        $filters = $this->reportFilters($request, $context);
        $canFinancial = $context->can('reports.financial.view');
        $summary = $this->reports->build($context->tenant(), $filters['from'], $filters['to'], $filters['branchId'], $canFinancial);
        $payload = $this->reports->exportPayload($context->tenant(), $summary, $report, $filters['from'], $filters['to'], $filters['branchId']);

        return view('restaurant.reports.show', [
            'tenant' => $context->tenant(),
            'branches' => Branch::query()->orderBy('name')->get(['id', 'name']),
            'catalogue' => $this->availableCatalogue($context),
            'reportType' => $report,
            'reportTitle' => $payload['title'],
            'headings' => $payload['headings'],
            'rows' => $payload['rows'],
            'summary' => $payload['summary'],
            'from' => $filters['from'],
            'to' => $filters['to'],
            'branchId' => $filters['branchId'],
        ]);
    }

    public function export(Request $request, TenantContext $context, mixed $report = null, mixed $format = null): Response
    {
        $this->authorizeReports($context);

        $routeReport = $request->route('report');
        $routeFormat = $request->route('format');
        $report = is_string($routeReport) ? $routeReport : (is_string($report) ? $report : (string) $request->query('type', ''));
        $format = is_string($routeFormat) ? $routeFormat : (is_string($format) ? $format : (string) $request->query('format', 'csv'));
        $format = strtolower($format);
        if ($report !== '' && ! in_array($report, ReportService::exportTypes(), true) && is_string($request->query('type'))) {
            $report = (string) $request->query('type');
        }

        abort_unless(in_array($format, ReportService::exportFormats(), true), 404);
        abort_unless(in_array($report, ReportService::exportTypes(), true), 422, 'Invalid report type: '.$report);

        $this->authorizeReportType($context, $report);

        $filters = $this->reportFilters($request, $context, false);
        $canFinancial = $context->can('reports.financial.view');
        $summary = $this->reports->build($context->tenant(), $filters['from'], $filters['to'], $filters['branchId'], $canFinancial);
        $payload = $this->reports->exportPayload($context->tenant(), $summary, $report, $filters['from'], $filters['to'], $filters['branchId']);
        $filename = $this->reports->filename($report, $format, $filters['from'], $filters['to']);

        AuditLogger::log(
            'report.exported',
            null,
            null,
            null,
            [
                'tenant_id' => $context->tenantId(),
                'branch_id' => $filters['branchId'],
                'user_id' => $request->user()?->id,
                'report' => $report,
                'format' => $format,
                'from' => $filters['from']->toDateString(),
                'to' => $filters['to']->toDateString(),
            ],
            "Exported {$report} report as {$format}",
        );

        return match ($format) {
            'csv' => $this->csvResponse($payload, $filename),
            'xlsx' => Excel::download(new ReportArrayExport($payload['headings'], $payload['rows']), $filename),
            'pdf' => $this->pdfResponse($context, $payload, $filename, $filters),
            default => abort(404),
        };
    }

    private function authorizeReports(TenantContext $context): void
    {
        $this->authorizePermission('reports.view');

        abort_if(
            $this->subscriptions->featureEnabled($context->tenant(), 'reports') === false,
            403,
            'Reports are not available on the current subscription plan.',
        );
    }

    private function authorizeReportType(TenantContext $context, string $type): void
    {
        abort_unless(in_array($type, ReportService::exportTypes(), true), 404);

        foreach (ReportService::permissionMap()[$type] ?? ['reports.view'] as $permission) {
            $this->authorizePermission($permission);
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function availableCatalogue(TenantContext $context): array
    {
        return array_values(array_filter(ReportService::catalogue(), function (array $entry) use ($context): bool {
            foreach ($entry['permissions'] as $permission) {
                if (! $context->can($permission)) {
                    return false;
                }
            }

            return true;
        }));
    }

    /**
     * @return array{from:Carbon,to:Carbon,branchId:?int}
     */
    private function reportFilters(Request $request, TenantContext $context): array
    {
        $request->merge([
            'from' => $request->input('from', now()->startOfMonth()->toDateString()),
            'to' => $request->input('to', now()->toDateString()),
        ]);

        $validated = $request->validate([
            'from' => ['required', 'date'],
            'to' => [
                'required',
                'date',
                'after_or_equal:from',
                function (string $attribute, mixed $value, Closure $fail) use ($request): void {
                    $from = $request->input('from');
                    if (! is_string($from) || $from === '') {
                        return;
                    }

                    $days = Carbon::parse($from)->diffInDays(Carbon::parse((string) $value));

                    if ($days > 365) {
                        $fail('The date range may not exceed 366 days.');
                    }
                },
            ],
            'branch_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('branches', 'id')->where('tenant_id', $context->tenantId()),
            ],
        ]);

        return [
            'from' => Carbon::parse($validated['from'])->startOfDay(),
            'to' => Carbon::parse($validated['to'])->endOfDay(),
            'branchId' => isset($validated['branch_id']) && $validated['branch_id'] !== '' ? (int) $validated['branch_id'] : null,
        ];
    }

    /**
     * @param  array{headings: array<int, string>, rows: array<int, array<int, mixed>>, title: string, summary: array<string, string>}  $payload
     */
    private function csvResponse(array $payload, string $filename): Response
    {
        $csv = $this->csvFromRows($payload['headings'], $payload['rows']);

        return response()->streamDownload(function () use ($csv): void {
            echo "\xEF\xBB\xBF";
            echo $csv;
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @param  array{headings: array<int, string>, rows: array<int, array<int, mixed>>, title: string, summary: array<string, string>}  $payload
     * @param  array{from:Carbon,to:Carbon,branchId:?int}  $filters
     */
    private function pdfResponse(TenantContext $context, array $payload, string $filename, array $filters): Response
    {
        $branchName = 'All branches';
        if ($filters['branchId']) {
            $branchName = Branch::query()->whereKey($filters['branchId'])->value('name') ?? 'Selected branch';
        }

        $pdf = Pdf::loadView('restaurant.reports.export-pdf', [
            'title' => $payload['title'],
            'tenantName' => $context->tenant()->name,
            'branchName' => $branchName,
            'from' => $filters['from']->toDateString(),
            'to' => $filters['to']->toDateString(),
            'headings' => $payload['headings'],
            'rows' => $payload['rows'],
            'summary' => $payload['summary'],
        ])->setPaper('a4', 'landscape');

        return $pdf->download($filename);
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
        $text = is_scalar($value) || $value === null ? (string) ($value ?? '') : json_encode($value);
        $text = str_replace(["\r", "\n"], ' ', trim($text === false ? '' : $text));

        if ($text !== '' && preg_match('/^[=\+\-@\t]/', ltrim($text)) === 1) {
            $text = "'".$text;
        }

        return '"'.str_replace('"', '""', $text).'"';
    }
}
