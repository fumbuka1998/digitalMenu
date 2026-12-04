@extends('layouts.restaurant')

@section('title', 'Menu Categories')
@section('page-title', 'Menu Categories')
@section('page-subtitle', 'Group your menu into browsable sections.')

@section('page-header-actions')
    @can('menu.manage')
        <a href="/{{ $tenant->slug }}/menu/categories/create" class="btn btn-dark">
            <i class="bi bi-plus-lg"></i> New Category
        </a>
    @endcan
@endsection

@section('content')
    <div class="col-12">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-warning">{{ session('error') }}</div>
        @endif

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">All Categories</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Category</th>
                            <th>Items</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($categories as $category)
                            <tr>
                                <td>{{ $category->sort_order }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $category->name }}</div>
                                    <small class="text-muted">{{ \Illuminate\Support\Str::limit($category->description ?? '', 70) }}</small>
                                </td>
                                <td>{{ $category->items_count }}</td>
                                <td>
                                    @if ($category->is_active)
                                        <span class="badge bg-success-subtle text-success">Active</span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary">Inactive</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @can('menu.manage')
                                        <a href="/{{ $tenant->slug }}/menu/categories/{{ $category->public_id }}/edit"
                                           class="btn btn-sm btn-outline-dark">Edit</a>
                                        <form action="/{{ $tenant->slug }}/menu/categories/{{ $category->public_id }}"
                                              method="POST" class="d-inline"
                                              onsubmit="return confirm('Delete category {{ $category->name }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-muted">No categories yet. Create the first one.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
