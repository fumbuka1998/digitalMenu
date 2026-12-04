@extends('layouts.platform')

@section('title', 'New Tenant')
@section('page-title', 'New Tenant')
@section('page-subtitle', 'Register a new restaurant on the platform.')

@section('content')
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Tenant Details</h2>
            </div>
            <form action="{{ route('platform.tenants.store') }}" method="POST">
                @csrf
                @include('platform.tenants.form', ['tenant' => null])

                <div class="mt-3">
                    <button type="submit" class="btn btn-dark">
                        <i class="bi bi-check-lg"></i> Create Tenant
                    </button>
                    <a href="{{ route('platform.tenants.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Owner Account</h2>
            </div>
            <p class="text-muted small mb-0">
                Optionally provision the restaurant owner in the same step. If left empty,
                the owner can be added later from the restaurant workspace (Staff).
            </p>
        </div>
    </div>
@endsection
