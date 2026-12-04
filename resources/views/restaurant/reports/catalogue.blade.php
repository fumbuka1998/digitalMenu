@extends('layouts.restaurant')

@section('title', 'Reports Catalogue')
@section('page-title', 'Reports Catalogue')
@section('page-subtitle', 'Available reports and export formats.')

@section('content')
<div class="col-12">
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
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
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>Report</th>
                        <th>Permissions</th>
                        <th>Formats</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($catalogue as $entry)
                        @php
                            $params = ['tenant' => $tenant->slug, 'report' => $entry['type'], 'from' => $from->toDateString(), 'to' => $to->toDateString(), 'branch_id' => $branchId];
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ (\Illuminate\Support\Facades\Route::has('reports.show') ? route('reports.show', $params) : url('/'.$tenant->slug.'/reports/'.$entry['type'].'?'.http_build_query(array_filter(['from'=>$from->toDateString(),'to'=>$to->toDateString(),'branch_id'=>$branchId], fn($v)=>$v!==null && $v!=='')))) }}" class="fw-semibold">{{ $entry['label'] }}</a>
                            </td>
                            <td><code>{{ implode(', ', $entry['permissions']) }}</code></td>
                            <td class="d-flex flex-wrap gap-2">
                                @foreach ($entry['formats'] as $fmt)
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ (\Illuminate\Support\Facades\Route::has('reports.export.format') ? route('reports.export.format', $params + ['format' => $fmt]) : url('/'.$tenant->slug.'/reports/'.$entry['type'].'/export.'.$fmt.'?'.http_build_query(array_filter(['from'=>$from->toDateString(),'to'=>$to->toDateString(),'branch_id'=>$branchId], fn($v)=>$v!==null && $v!=='')))) }}">{{ strtoupper($fmt) }}</a>
                                @endforeach
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
