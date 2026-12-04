<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; margin: 24px; }
        h1 { font-size: 20px; margin: 0 0 4px; }
        .meta { color: #555; margin-bottom: 16px; }
        .summary { margin-bottom: 16px; width: 100%; border-collapse: collapse; }
        .summary td { padding: 4px 8px 4px 0; vertical-align: top; }
        .summary .label { font-weight: bold; width: 180px; }
        table.report { width: 100%; border-collapse: collapse; }
        table.report th, table.report td { border: 1px solid #ccc; padding: 6px; text-align: left; vertical-align: top; }
        table.report th { background: #f3f4f6; font-weight: bold; }
        .text-end { text-align: right; }
        .empty { color: #666; font-style: italic; margin-top: 12px; }
    </style>
</head>
<body>
    <h1>{{ $title }}</h1>
    <div class="meta">
        Tenant: {{ $tenantName }} |
        Period: {{ $from }} to {{ $to }} |
        Branch: {{ $branchName }}
    </div>

    @if (! empty($summary))
        <table class="summary">
            @foreach ($summary as $label => $value)
                <tr>
                    <td class="label">{{ $label }}</td>
                    <td>{{ $value }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    @if (empty($rows))
        <div class="empty">No data available for this report.</div>
    @else
        <table class="report">
            <thead>
                <tr>
                    @foreach ($headings as $heading)
                        <th>{{ $heading }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr>
                        @foreach ($row as $cell)
                            <td>{{ is_scalar($cell) || $cell === null ? (string) ($cell ?? '') : json_encode($cell) }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
