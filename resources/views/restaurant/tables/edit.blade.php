@extends('layouts.restaurant')

@section('title', 'Edit Table')
@section('page-title', 'Edit: Table '.$table->table_number)
@section('page-subtitle', 'Update table details and availability.')

@section('content')
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Table Details</h2>
            </div>
            <form action="/{{ $tenant->slug }}/tables/{{ $table->public_id }}" method="POST">
                @csrf
                @method('PUT')
                @include('restaurant.tables.form', ['table' => $table])

                <div class="mt-3">
                    <button type="submit" class="btn btn-dark">
                        <i class="bi bi-check-lg"></i> Save Changes
                    </button>
                    <a href="/{{ $tenant->slug }}/tables" class="btn btn-outline-secondary">Back</a>
                </div>
            </form>
        </div>
    </div>
@endsection
