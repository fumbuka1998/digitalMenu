@extends('layouts.restaurant')

@section('title', 'Modifier Groups')
@section('page-title', 'Modifier Groups')
@section('page-subtitle', 'Sizes, add-ons and other choices guests can pick.')

@section('page-header-actions')
    @can('menu.manage')
        <a href="/{{ $tenant->slug }}/menu/modifiers/create" class="btn btn-dark">
            <i class="bi bi-plus-lg"></i> New Group
        </a>
    @endcan
@endsection

@section('content')
    <div class="col-12">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        @forelse ($groups as $group)
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <h2 class="card-title mb-0">{{ $group->name }}</h2>
                        <small class="text-muted">
                            {{ $group->selection_type === 'single' ? 'Single choice' : 'Multiple choices' }}
                            · {{ $group->is_required ? 'Required' : 'Optional' }}
                            · select {{ $group->min_select }}–{{ $group->max_select }}
                        </small>
                    </div>
                    <div>
                        @if ($group->is_active)
                            <span class="badge bg-success-subtle text-success me-2">Active</span>
                        @else
                            <span class="badge bg-secondary-subtle text-secondary me-2">Inactive</span>
                        @endif
                        @can('menu.manage')
                            <a href="/{{ $tenant->slug }}/menu/modifiers/{{ $group->public_id }}/edit"
                               class="btn btn-sm btn-outline-dark">Edit</a>
                            <form action="/{{ $tenant->slug }}/menu/modifiers/{{ $group->public_id }}"
                                  method="POST" class="d-inline"
                                  onsubmit="return confirm('Delete group {{ $group->name }}? It will be removed from all items.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        @endcan
                    </div>
                </div>
                <div class="card-body">
                    @if ($group->options->isEmpty())
                        <span class="text-muted">No options yet.</span>
                    @else
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($group->options as $option)
                                <span class="badge bg-dark-subtle text-dark border">
                                    {{ $option->name }}
                                    @if ((float) $option->price_adjustment > 0)
                                        +{{ number_format((float) $option->price_adjustment, 2) }}
                                    @endif
                                    @unless ($option->is_available)
                                        <span class="text-danger">(unavailable)</span>
                                    @endunless
                                </span>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <div class="card">
                <div class="card-body text-muted">
                    No modifier groups yet.
                    @can('menu.manage')
                        <a href="/{{ $tenant->slug }}/menu/modifiers/create">Create the first one</a>.
                    @endcan
                </div>
            </div>
        @endforelse
    </div>
@endsection
