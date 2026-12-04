@extends('layouts.restaurant')

@section('title', $reportTitle)
@section('page-title', $reportTitle)
@section('page-subtitle', $from->toDateString().' to '.$to->toDateString())

@section('content')
<div class="col-12">
    <div class="card mb-3">
        <div class="card-body d-flex flex-wrap gap-2 justify-content-between align-items-end">
            <form method="GET" class="row g-3 align-items-end flex-grow-1">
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
                    <button class="btn btn-dark w-100">Apply</button>
                </div>
            </form>
            <div class="d-flex gap-2">
                @foreach (['csv', 'xlsx', 'pdf'] as $fmt)
                    <a class="btn btn-outline-secondary" href="{{ (\Illuminate\Support\Facades\Route::has('reports.export.format') ? route('reports.export.format', ['tenant' => $tenant->slug, 'report' => $reportType, 'format' => $fmt, 'from' => $from->toDateString(), 'to' => $to->toDateString(), 'branch_id' => $branchId]) : url('/'.$tenant->slug.'/reports/'.$reportType.'/export.'.$fmt.'?'.http_build_query(array_filter(['from'=>$from->toDateString(),'to'=>$to->toDateString(),'branch_id'=>$branchId], fn($v)=>$v!==null && $v!=='')))) }}">{{ strtoupper($fmt) }}</a>
                @endforeach
            </div>
        </div>
    </div>

    @if (! empty($summary))
        <div class="row g-3 mb-3">
            @foreach ($summary as $label => $value)
                <div class="col-md-3">
                    <div class="card card-stat h-100">
                        <div class="card-header"><span class="stat-label">{{ $label }}</span></div>
                        <div class="stat-value">{{ $value }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <div class="card">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        @foreach ($headings as $heading)
                            <th>{{ $heading }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            @foreach ($row as $cell)
                                <td>{{ is_scalar($cell) || $cell === null ? (string) ($cell ?? '') : json_encode($cell) }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($headings) }}" class="text-muted">No data available.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
