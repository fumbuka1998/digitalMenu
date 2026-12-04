@extends('layouts.restaurant')

@section('title', 'New Branch')
@section('page-title', 'New Branch')
@section('page-subtitle', 'Add a physical location to this restaurant.')

@section('content')
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Branch Details</h2>
            </div>
            <form action="/{{ $tenant->slug }}/branches" method="POST">
                @csrf
                @include('restaurant.branches.form', ['branch' => null])

                <div class="mt-3">
                    <button type="submit" class="btn btn-dark">
                        <i class="bi bi-check-lg"></i> Create Branch
                    </button>
                    <a href="/{{ $tenant->slug }}/branches" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
