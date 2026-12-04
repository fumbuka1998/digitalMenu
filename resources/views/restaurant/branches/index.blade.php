@extends('layouts.restaurant')

@section('title', 'Branches')
@section('page-title', 'Branches')
@section('page-subtitle', 'Physical locations where orders are processed.')

@section('page-header-actions')
    @can('branches.manage')
        <a href="/{{ $tenant->slug }}/branches/create" class="btn btn-dark">
            <i class="bi bi-plus-lg"></i> New Branch
        </a>
    @endcan
@endsection

@section('content')
    <div class="col-12">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif
        @if (session('new_qr_url'))
            <div class="alert alert-info">
                <div class="fw-semibold mb-1">New branch QR URL (save or print now — not recoverable later):</div>
                <code>{{ session('new_qr_url') }}</code>
            </div>
        @endif

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">All Branches</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Branch</th>
                            <th>Code</th>
                            <th>City</th>
                            <th>Staff</th>
                            <th>Status</th>
                            <th>Branch QR</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($branches as $branch)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $branch->name }}</div>
                                    <small class="text-muted">{{ $branch->address_line ?? '—' }}</small>
                                </td>
                                <td><code>{{ $branch->code }}</code></td>
                                <td>{{ $branch->city ?? '—' }}</td>
                                <td>{{ $branch->members_count }}</td>
                                <td>
                                    @if ($branch->is_active)
                                        <span class="badge bg-success-subtle text-success">Active</span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary">Inactive</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($branch->qrTokens->isNotEmpty())
                                        <span class="badge bg-success-subtle text-success">Active</span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary">None</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @can('branches.view')
                                        <a href="/{{ $tenant->slug }}/branches/{{ $branch->public_id }}/qr/download"
                                           class="btn btn-sm btn-outline-secondary">Download QR</a>
                                        <a href="/{{ $tenant->slug }}/branches/{{ $branch->public_id }}/qr/print"
                                           target="_blank" class="btn btn-sm btn-outline-secondary">Print</a>
                                    @endcan
                                    @can('branches.manage')
                                        <form action="/{{ $tenant->slug }}/branches/{{ $branch->public_id }}/qr/generate" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-dark">
                                                {{ $branch->qrTokens->isNotEmpty() ? 'Regenerate' : 'Generate' }}
                                            </button>
                                        </form>
                                        @if ($branch->qrTokens->isNotEmpty())
                                            <form action="/{{ $tenant->slug }}/branches/{{ $branch->public_id }}/qr/revoke" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-warning">Revoke</button>
                                            </form>
                                        @endif
                                        <a href="/{{ $tenant->slug }}/branches/{{ $branch->public_id }}/edit"
                                           class="btn btn-sm btn-outline-dark">Edit</a>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-muted">No branches yet. Create the first one.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
