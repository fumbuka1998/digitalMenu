@extends('layouts.restaurant')

@section('title', 'Menu Items')
@section('page-title', 'Menu Items')
@section('page-subtitle', 'Products your guests can order.')

@section('page-header-actions')
    @can('menu.manage')
        <a href="/{{ $tenant->slug }}/menu/items/create" class="btn btn-dark">
            <i class="bi bi-plus-lg"></i> New Item
        </a>
    @endcan
@endsection

@section('content')
    <div class="col-12">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        @forelse ($items as $categoryName => $group)
            <div class="card mb-3">
                <div class="card-header">
                    <h2 class="card-title">{{ $categoryName }}</h2>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead>
                            <tr>
                                <th>Order</th>
                                <th>Item</th>
                                <th>Price</th>
                                <th>Availability</th>
                                <th>Status</th>
                                <th>Publish</th>
                                <th>Sync</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($group as $item)
                                @php
                                    $itemPublications = ($publications ?? collect())->get($item->id, collect());
                                    $publishedCount = $itemPublications->where('publication_status', 'published')->count();
                                    $failedSync = $itemPublications->where('sync_status', 'failed')->isNotEmpty();
                                    $pendingSync = $itemPublications->where('sync_status', 'pending')->isNotEmpty();
                                @endphp
                                <tr>
                                    <td>{{ $item->sort_order }}</td>
                                    <td>
                                        <div class="fw-semibold">
                                            {{ $item->name }}
                                            @if ($item->is_featured)
                                                <span class="badge bg-warning-subtle text-warning">Featured</span>
                                            @endif
                                        </div>
                                        <small class="text-muted">
                                            {{ $item->sku ? $item->sku.' · ' : '' }}{{ \Illuminate\Support\Str::limit($item->description ?? '', 60) }}
                                        </small>
                                    </td>
                                    <td>{{ number_format((float) $item->base_price, 2) }} {{ $item->currency }}</td>
                                    <td>
                                        @if ($item->is_available)
                                            <span class="badge bg-success-subtle text-success">Available</span>
                                        @else
                                            <span class="badge bg-danger-subtle text-danger">Unavailable</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($item->is_active)
                                            <span class="badge bg-success-subtle text-success">Active</span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary">Inactive</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($itemPublications->isEmpty() || $publishedCount > 0)
                                            <span class="badge bg-success-subtle text-success">
                                                Published{{ $publishedCount > 0 ? " ({$publishedCount})" : '' }}
                                            </span>
                                        @elseif ($itemPublications->contains(fn ($publication) => $publication->publication_status === 'unpublished'))
                                            <span class="badge bg-danger-subtle text-danger">Unpublished</span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary">Draft</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($failedSync)
                                            <span class="badge bg-danger-subtle text-danger">Failed</span>
                                        @elseif ($pendingSync)
                                            <span class="badge bg-warning-subtle text-warning">Pending</span>
                                        @else
                                            <span class="badge bg-success-subtle text-success">Synced</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        @can('menu.publish')
                                            <form action="/{{ $tenant->slug }}/menu/items/{{ $item->public_id }}/publish"
                                                  method="POST" class="d-inline">
                                                @csrf
                                                <input type="hidden" name="publish_all" value="1">
                                                <button type="submit" class="btn btn-sm btn-outline-success">Publish all</button>
                                            </form>
                                        @endcan
                                        @can('menu.manage')
                                            <a href="/{{ $tenant->slug }}/menu/items/{{ $item->public_id }}/edit"
                                               class="btn btn-sm btn-outline-dark">Edit</a>
                                            <form action="/{{ $tenant->slug }}/menu/items/{{ $item->public_id }}"
                                                  method="POST" class="d-inline"
                                                  onsubmit="return confirm('Archive {{ $item->name }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Archive</button>
                                            </form>
                                        @endcan
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @empty
            <div class="card">
                <div class="card-body text-muted">
                    No menu items yet.
                    @can('menu.manage')
                        <a href="/{{ $tenant->slug }}/menu/items/create">Create the first item</a>.
                    @endcan
                </div>
            </div>
        @endforelse

        @if (($publicationHistory ?? collect())->isNotEmpty())
            <div class="card mt-3">
                <div class="card-header">
                    <h2 class="card-title h6 mb-0">Publication History</h2>
                </div>
                <div class="list-group list-group-flush small">
                    @foreach ($publicationHistory as $log)
                        <div class="list-group-item d-flex justify-content-between gap-2">
                            <span>
                                <span class="badge bg-{{ $log->event === 'menu.published' ? 'success' : 'danger' }}-subtle text-{{ $log->event === 'menu.published' ? 'success' : 'danger' }}">
                                    {{ $log->event === 'menu.published' ? 'Published' : 'Unpublished' }}
                                </span>
                                {{ $log->description }}
                            </span>
                            <span class="text-muted">{{ $log->created_at?->format('M j, Y H:i') }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
@endsection
