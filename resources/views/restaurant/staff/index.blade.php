@extends('layouts.restaurant')

@section('title', 'Staff')
@section('page-title', 'Staff')
@section('page-subtitle', 'Team accounts and role assignments.')

@section('content')
    <div class="col-12">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        @can('staff.manage')
            <div class="card mb-4">
                <div class="card-header">
                    <h2 class="card-title">Add Staff Member</h2>
                </div>
                <form action="/{{ $tenant->slug }}/staff" method="POST">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label" for="staff-name">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror"
                                   id="staff-name" name="name" value="{{ old('name') }}" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="staff-email">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control @error('email') is-invalid @enderror"
                                   id="staff-email" name="email" value="{{ old('email') }}" required>
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Roles <span class="text-danger">*</span></label>
                            <div class="d-flex flex-wrap gap-2 pt-1">
                                @foreach ($roles as $role)
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox"
                                               name="roles[]" value="{{ $role->id }}"
                                               id="role-{{ $role->id }}"
                                               @checked(in_array($role->id, old('roles', [])))>
                                        <label class="form-check-label" for="role-{{ $role->id }}">
                                            {{ $role->name }}
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                            @error('roles')<div class="text-danger small">{{ $message }}</div>@enderror
                            @error('roles.*')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <button type="submit" class="btn btn-dark mt-3">
                        <i class="bi bi-person-plus"></i> Add to Team
                    </button>
                </form>
            </div>
        @endcan

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Team ({{ $memberships->count() }})</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Member</th>
                            <th>Roles</th>
                            <th>Branches</th>
                            <th>Status</th>
                            @can('staff.manage')
                                <th class="text-end">Actions</th>
                            @endcan
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($memberships as $m)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $m->user?->name ?? '—' }}</div>
                                    <small class="text-muted">{{ $m->user?->email }}</small>
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        @foreach ($m->roles as $role)
                                            <span class="badge bg-dark">{{ $role->name }}</span>
                                        @endforeach
                                    </div>
                                </td>
                                <td>
                                    @if ($m->branches->isEmpty())
                                        <span class="text-muted small">—</span>
                                    @else
                                        {{ $m->branches->pluck('name')->join(', ') }}
                                    @endif
                                </td>
                                <td>
                                    @php
                                        $badge = match ($m->status->value) {
                                            'active' => 'bg-success-subtle text-success',
                                            'suspended' => 'bg-danger-subtle text-danger',
                                            'removed' => 'bg-secondary-subtle text-secondary',
                                            default => 'bg-warning-subtle text-warning',
                                        };
                                    @endphp
                                    <span class="badge {{ $badge }}">{{ ucfirst($m->status->value) }}</span>
                                </td>
                                @can('staff.manage')
                                    <td class="text-end">
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-dark"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#roles-modal-{{ $m->public_id }}">
                                                Roles
                                            </button>
                                            <form action="/{{ $tenant->slug }}/staff/{{ $m->public_id }}/status"
                                                  method="POST" class="d-inline">
                                                @csrf
                                                @method('PUT')
                                                @if ($m->status->value === 'active')
                                                    <input type="hidden" name="status" value="suspended">
                                                    <button type="submit" class="btn btn-outline-danger"
                                                            onclick="return confirm('Suspend this member?')">Suspend</button>
                                                @else
                                                    <input type="hidden" name="status" value="active">
                                                    <button type="submit" class="btn btn-outline-success">Activate</button>
                                                @endif
                                            </form>
                                        </div>

                                        <div class="modal fade" id="roles-modal-{{ $m->public_id }}" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <form action="/{{ $tenant->slug }}/staff/{{ $m->public_id }}/roles"
                                                          method="POST">
                                                        @csrf
                                                        @method('PUT')
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">
                                                                Roles — {{ $m->user?->name }}
                                                            </h5>
                                                            <button type="button" class="btn-close"
                                                                    data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            @foreach ($roles as $role)
                                                                <div class="form-check">
                                                                    <input class="form-check-input" type="checkbox"
                                                                           name="roles[]" value="{{ $role->id }}"
                                                                           id="m-role-{{ $m->public_id }}-{{ $role->id }}"
                                                                           @checked($m->roles->contains('id', $role->id))>
                                                                    <label class="form-check-label"
                                                                           for="m-role-{{ $m->public_id }}-{{ $role->id }}">
                                                                        {{ $role->name }}
                                                                        <small class="text-muted d-block">
                                                                            {{ $role->description }}
                                                                        </small>
                                                                    </label>
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-outline-secondary"
                                                                    data-bs-dismiss="modal">Cancel</button>
                                                            <button type="submit" class="btn btn-dark">Save Roles</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                @endcan
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-muted">No staff members yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
