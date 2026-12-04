@extends('layouts.platform')

@section('title', 'Edit Tenant')
@section('page-title', 'Edit: '.$tenant->name)
@section('page-subtitle', 'Update tenant record and lifecycle status.')

@section('content')
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Tenant Details</h2>
            </div>
            <form action="{{ route('platform.tenants.update', $tenant) }}" method="POST">
                @csrf
                @method('PUT')
                @include('platform.tenants.form', ['tenant' => $tenant])

                <div class="mt-3">
                    <button type="submit" class="btn btn-dark">
                        <i class="bi bi-check-lg"></i> Save Changes
                    </button>
                    <a href="{{ route('platform.tenants.index') }}" class="btn btn-outline-secondary">Back</a>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Info</h2>
            </div>
            <p class="text-muted small">
                Status changes take effect immediately:
                <strong>suspended</strong> tenants lose workspace access while keeping all data.
            </p>
            <hr>
            <small class="text-muted">
                Created {{ $tenant->created_at->format('M j, Y H:i') }}<br>
                Last updated {{ $tenant->updated_at?->format('M j, Y H:i') ?? '—' }}
            </small>
        </div>
    </div>
@endsection
