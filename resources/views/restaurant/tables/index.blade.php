@extends('layouts.restaurant')

@section('title', 'Tables & QR Codes')
@section('page-title', 'Tables & QR Codes')
@section('page-subtitle', 'Manage dining tables and generate QR menus.')

@section('page-header-actions')
    @can('tables.manage')
        <a href="/{{ $tenant->slug }}/tables/create" class="btn btn-dark">
            <i class="bi bi-plus-lg"></i> New Table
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
                <div class="fw-semibold mb-1">New QR URL (save or print now — the raw token is not recoverable later):</div>
                <code>{{ session('new_qr_url') }}</code>
            </div>
        @endif

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">All Tables</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Table</th>
                            <th>Branch</th>
                            <th>Capacity</th>
                            <th>Area</th>
                            <th>Status</th>
                            <th>QR</th>
                            <th>Session</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tables as $table)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $table->table_number }}</div>
                                    <small class="text-muted">{{ $table->name ?? '—' }}</small>
                                </td>
                                <td>{{ $table->branch?->name ?? '—' }}</td>
                                <td>{{ $table->capacity ?? '—' }}</td>
                                <td>{{ $table->area ?? '—' }}</td>
                                <td>
                                    @if ($table->is_active)
                                        <span class="badge bg-success-subtle text-success">{{ $table->status->label() }}</span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary">Inactive</span>
                                    @endif
                                </td>
                                 <td>
                                     @if ($table->activeQrToken)
                                         <span class="badge bg-success-subtle text-success">Active</span>
                                     @else
                                         <span class="badge bg-secondary-subtle text-secondary">None</span>
                                     @endif
                                 </td>
                                  <td>
                                      @if ($table->activeSession)
                                          <div class="small fw-semibold">{{ $table->activeSession->session_number }}</div>
                                          <div class="small mb-1">
                                              <span class="badge bg-primary-subtle text-primary">{{ ucfirst($table->activeSession->status) }}</span>
                                              <span class="text-muted">{{ $table->activeSession->guest_count ?? '—' }} guests</span>
                                          </div>
                                          @if ($table->activeSession->merged_from_session_id)
                                              <div class="text-muted small">Merged session</div>
                                          @endif
                                          @if ($table->activeSession->transferred_from_session_id)
                                              <div class="text-muted small">Transferred in</div>
                                          @endif
                                      @else
                                          <span class="text-muted small">No open session</span>
                                      @endif
                                  </td>
                                 <td class="text-end">
                                    @can('tables.view')
                                        <a href="/{{ $tenant->slug }}/tables/{{ $table->public_id }}/qr/download"
                                           class="btn btn-sm btn-outline-secondary" title="Download QR">Download</a>
                                        <a href="/{{ $tenant->slug }}/tables/{{ $table->public_id }}/qr/print"
                                           target="_blank" class="btn btn-sm btn-outline-secondary" title="Print QR">Print</a>
                                    @endcan
                                     @can('orders.create')
                                         @if ($table->activeSession)
                                             <form action="/{{ $tenant->slug }}/table-sessions/{{ $table->activeSession->public_id }}/close" method="POST" class="d-inline">
                                                 @csrf
                                                 <button type="submit" class="btn btn-sm btn-outline-warning">Close Session</button>
                                             </form>
                                         @else
                                             <form action="/{{ $tenant->slug }}/tables/{{ $table->public_id }}/sessions/open" method="POST" class="d-inline">
                                                 @csrf
                                                 <button type="submit" class="btn btn-sm btn-outline-success">Open Session</button>
                                             </form>
                                         @endif
                                     @endcan
                                     @can('tables.manage')
                                         @if ($table->activeSession)
                                             <details class="d-inline-block">
                                                 <summary class="btn btn-sm btn-outline-dark">Session actions</summary>
                                                 <div class="border rounded p-2 mt-2 text-start" style="min-width:240px;">
                                                     <form action="/{{ $tenant->slug }}/table-sessions/{{ $table->activeSession->public_id }}/move" method="POST" class="mb-2">
                                                         @csrf
                                                         <label class="form-label small mb-1">Move session to table</label>
                                                         <select name="new_table_public_id" class="form-select form-select-sm mb-1" required>
                                                             <option value="">Choose table…</option>
                                                             @foreach ($tables as $candidate)
                                                                 @if ($candidate->id !== $table->id)
                                                                     <option value="{{ $candidate->public_id }}">{{ $candidate->table_number }}</option>
                                                                 @endif
                                                             @endforeach
                                                         </select>
                                                         <button type="submit" class="btn btn-sm btn-outline-dark w-100">Move</button>
                                                     </form>
                                                     <form action="/{{ $tenant->slug }}/table-sessions/{{ $table->activeSession->public_id }}/transfer" method="POST" class="mb-2">
                                                         @csrf
                                                         <label class="form-label small mb-1">Transfer orders to table</label>
                                                         <select name="target_table_public_id" class="form-select form-select-sm mb-1" required>
                                                             <option value="">Choose table…</option>
                                                             @foreach ($tables as $candidate)
                                                                 @if ($candidate->id !== $table->id)
                                                                     <option value="{{ $candidate->public_id }}">{{ $candidate->table_number }}</option>
                                                                 @endif
                                                             @endforeach
                                                         </select>
                                                         <select name="target_session_public_id" class="form-select form-select-sm mb-1">
                                                             <option value="">Create a new session on that table</option>
                                                             @foreach ($tables as $candidate)
                                                                 @if ($candidate->activeSession && $candidate->id !== $table->id)
                                                                     <option value="{{ $candidate->activeSession->public_id }}">{{ $candidate->table_number }} — {{ $candidate->activeSession->session_number }}</option>
                                                                 @endif
                                                             @endforeach
                                                         </select>
                                                         <button type="submit" class="btn btn-sm btn-outline-primary w-100">Transfer orders</button>
                                                     </form>
                                                     <form action="/{{ $tenant->slug }}/table-sessions/{{ $table->activeSession->public_id }}/merge" method="POST">
                                                         @csrf
                                                         <label class="form-label small mb-1">Merge another session into this one</label>
                                                         <select name="source_session_public_id" class="form-select form-select-sm mb-1" required>
                                                             <option value="">Choose session…</option>
                                                             @foreach ($tables as $candidate)
                                                                 @if ($candidate->activeSession && $candidate->id !== $table->id)
                                                                     <option value="{{ $candidate->activeSession->public_id }}">{{ $candidate->table_number }} — {{ $candidate->activeSession->session_number }}</option>
                                                                 @endif
                                                             @endforeach
                                                         </select>
                                                         <button type="submit" class="btn btn-sm btn-outline-primary w-100">Merge session</button>
                                                     </form>
                                                 </div>
                                             </details>
                                         @endif
                                     @endcan
                                    @can('tables.manage')
                                        <form action="/{{ $tenant->slug }}/tables/{{ $table->public_id }}/qr/generate" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-dark">
                                                {{ $table->activeQrToken ? 'Regenerate' : 'Generate' }} QR
                                            </button>
                                        </form>
                                        @if ($table->activeQrToken)
                                            <form action="/{{ $tenant->slug }}/tables/{{ $table->public_id }}/qr/revoke" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-warning">Revoke</button>
                                            </form>
                                        @endif
                                        <a href="/{{ $tenant->slug }}/tables/{{ $table->public_id }}/edit"
                                           class="btn btn-sm btn-outline-dark">Edit</a>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-muted">No tables yet. Create the first one.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
