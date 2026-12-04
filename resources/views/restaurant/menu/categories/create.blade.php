@extends('layouts.restaurant')

@section('title', 'New Category')
@section('page-title', 'New Category')
@section('page-subtitle', 'Add a section to organise your menu.')

@section('content')
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Category Details</h2>
            </div>
            <form action="/{{ $tenant->slug }}/menu/categories" method="POST" enctype="multipart/form-data">
                @csrf
                @include('restaurant.menu.categories.form', ['category' => null])

                <div class="mt-3">
                    <button type="submit" class="btn btn-dark">
                        <i class="bi bi-check-lg"></i> Create Category
                    </button>
                    <a href="/{{ $tenant->slug }}/menu/categories" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
