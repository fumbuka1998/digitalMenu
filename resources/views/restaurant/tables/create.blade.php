@extends('layouts.restaurant')

@section('title', 'New Table')
@section('page-title', 'New Table')
@section('page-subtitle', 'Add a dining table for QR ordering.')

@section('content')
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Table Details</h2>
            </div>
            <form action="/{{ $tenant->slug }}/tables" method="POST">
                @csrf
                @include('restaurant.tables.form', ['table' => null])

                <div class="mt-3">
                    <button type="submit" class="btn btn-dark">
                        <i class="bi bi-check-lg"></i> Create Table
                    </button>
                    <a href="/{{ $tenant->slug }}/tables" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
