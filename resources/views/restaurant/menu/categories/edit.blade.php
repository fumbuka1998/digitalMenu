@extends('layouts.restaurant')

@section('title', 'Edit Category')
@section('page-title', 'Edit: '.$category->name)
@section('page-subtitle', 'Update category details and ordering.')

@section('content')
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Category Details</h2>
            </div>
            <form action="/{{ $tenant->slug }}/menu/categories/{{ $category->public_id }}" method="POST"
                  enctype="multipart/form-data">
                @csrf
                @method('PUT')
                @include('restaurant.menu.categories.form', ['category' => $category])

                <div class="mt-3">
                    <button type="submit" class="btn btn-dark">
                        <i class="bi bi-check-lg"></i> Save Changes
                    </button>
                    <a href="/{{ $tenant->slug }}/menu/categories" class="btn btn-outline-secondary">Back</a>
                </div>
            </form>
        </div>
    </div>
@endsection
