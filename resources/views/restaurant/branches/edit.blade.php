@extends('layouts.restaurant')

@section('title', 'Edit Branch')
@section('page-title', 'Edit: '.$branch->name)
@section('page-subtitle', 'Update branch details and availability.')

@section('content')
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Branch Details</h2>
            </div>
            <form action="/{{ $tenant->slug }}/branches/{{ $branch->public_id }}" method="POST">
                @csrf
                @method('PUT')
                @include('restaurant.branches.form', ['branch' => $branch])

                <div class="mt-3">
                    <button type="submit" class="btn btn-dark">
                        <i class="bi bi-check-lg"></i> Save Changes
                    </button>
                    <a href="/{{ $tenant->slug }}/branches" class="btn btn-outline-secondary">Back</a>
                </div>
            </form>

            <hr>
            <small class="text-muted">
                Created {{ $branch->created_at->format('M j, Y') }}
                · Last updated {{ $branch->updated_at?->format('M j, Y H:i') ?? '—' }}
            </small>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Assigned Staff</h2>
            </div>
            <div class="d-flex flex-wrap gap-2">
                @forelse ($branch->members()->with('user')->get() as $membership)
                    <span class="badge bg-dark">{{ $membership->user?->name }}</span>
                @empty
                    <span class="text-muted small">No staff assigned to this branch yet.</span>
                @endforelse
            </div>
        </div>
    </div>
@endsection
