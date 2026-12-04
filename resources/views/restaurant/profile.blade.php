@extends('layouts.restaurant')

@section('title', 'Restaurant Profile')
@section('page-title', 'Restaurant Profile')
@section('page-subtitle', 'Public identity of your restaurant.')

@section('content')
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Details</h2>
            </div>

            @if (session('status'))
                <div class="alert alert-success">{{ session('status') }}</div>
            @endif

            @can('settings.manage')
                <form action="/{{ $tenant->slug }}/profile" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="name">Restaurant Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror"
                                   id="name" name="name" value="{{ old('name', $tenant->name) }}" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="email">Email</label>
                            <input type="email" class="form-control @error('email') is-invalid @enderror"
                                   id="email" name="email" value="{{ old('email', $tenant->email) }}">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="phone">Phone</label>
                            <input type="text" class="form-control @error('phone') is-invalid @enderror"
                                   id="phone" name="phone" value="{{ old('phone', $tenant->phone) }}">
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="mt-3">
                        <button type="submit" class="btn btn-dark">Save Profile</button>
                    </div>
                </form>
            @else
                <div class="row g-3">
                    <div class="col-md-6"><strong>Name:</strong> {{ $tenant->name }}</div>
                    <div class="col-md-6"><strong>Email:</strong> {{ $tenant->email ?? '—' }}</div>
                    <div class="col-md-6"><strong>Phone:</strong> {{ $tenant->phone ?? '—' }}</div>
                </div>
                <div class="alert alert-secondary mt-3 mb-0">
                    You have <code>settings.view</code> but not <code>settings.manage</code>.
                </div>
            @endcan
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Workspace</h2>
            </div>
            <div class="d-flex flex-column gap-2 small">
                <div class="d-flex justify-content-between"><span class="text-muted">Slug</span><code>{{ $tenant->slug }}</code></div>
                <div class="d-flex justify-content-between"><span class="text-muted">Status</span><span class="badge bg-success-subtle text-success">{{ ucfirst($tenant->status->value) }}</span></div>
                <div class="d-flex justify-content-between"><span class="text-muted">Timezone</span><span>{{ $tenant->timezone }}</span></div>
                <div class="d-flex justify-content-between"><span class="text-muted">Currency</span><span>{{ $tenant->default_currency }}</span></div>
                <div class="d-flex justify-content-between"><span class="text-muted">Created</span><span>{{ $tenant->created_at->format('M j, Y') }}</span></div>
            </div>
        </div>
    </div>
@endsection
