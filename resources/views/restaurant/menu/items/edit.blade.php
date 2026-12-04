@extends('layouts.restaurant')

@section('title', 'Edit Item')
@section('page-title', 'Edit: '.$item->name)
@section('page-subtitle', 'Update item details, pricing and modifiers.')

@section('content')
    <div class="col-lg-9">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Item Details</h2>
            </div>
            <form action="/{{ $tenant->slug }}/menu/items/{{ $item->public_id }}" method="POST"
                  enctype="multipart/form-data">
                @csrf
                @method('PUT')
                @include('restaurant.menu.items.form', [
                    'item' => $item,
                    'assignedGroupIds' => $assignedGroupIds,
                ])

                <div class="mt-3">
                    <button type="submit" class="btn btn-dark">
                        <i class="bi bi-check-lg"></i> Save Changes
                    </button>
                    <a href="/{{ $tenant->slug }}/menu/items" class="btn btn-outline-secondary">Back</a>
                </div>
            </form>

            <hr>
            <small class="text-muted">
                Created {{ $item->created_at->format('M j, Y') }}
                · Last updated {{ $item->updated_at?->format('M j, Y H:i') ?? '—' }}
            </small>
        </div>
    </div>
@endsection
