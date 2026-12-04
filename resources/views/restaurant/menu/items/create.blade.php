@extends('layouts.restaurant')

@section('title', 'New Menu Item')
@section('page-title', 'New Menu Item')
@section('page-subtitle', 'Add a product to your menu.')

@section('content')
    <div class="col-lg-9">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Item Details</h2>
            </div>
            <form action="/{{ $tenant->slug }}/menu/items" method="POST" enctype="multipart/form-data">
                @csrf
                @include('restaurant.menu.items.form', [
                    'item' => null,
                    'assignedGroupIds' => collect(),
                ])

                <div class="mt-3">
                    <button type="submit" class="btn btn-dark">
                        <i class="bi bi-check-lg"></i> Create Item
                    </button>
                    <a href="/{{ $tenant->slug }}/menu/items" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
