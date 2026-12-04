@extends('layouts.restaurant')

@section('title', 'Notifications')
@section('page-title', 'Notifications')
@section('page-subtitle', 'Billing and subscription updates for this workspace.')

@section('content')
    <div class="col-12">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h2 class="card-title mb-0">Notifications</h2>
                <form method="POST" action="{{ '/'.$tenant->slug.'/notifications/read-all' }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary btn-sm" {{ $notifications->getCollection()->whereNull('read_at')->isEmpty() ? 'disabled' : '' }}>Mark all read</button>
                </form>
            </div>
            <div class="list-group list-group-flush">
                @forelse ($notifications as $n)
                    @php($data = $n->data ?? [])
                    <div class="list-group-item {{ $n->read_at ? '' : 'bg-light' }}">
                        <div class="d-flex justify-content-between align-items-start gap-3">
                            <div>
                                <div class="fw-semibold">
                                    {{ $data['title'] ?? class_basename($n->type) }}
                                    @if (! $n->read_at)
                                        <span class="badge bg-primary ms-1">New</span>
                                    @endif
                                </div>
                                <div class="text-muted small">{{ $data['message'] ?? '' }}</div>
                                <div class="text-muted small mt-1">{{ $n->created_at?->format('M j, Y H:i') }}</div>
                            </div>
                            <div class="text-end">
                                @if (!empty($data['url']))
                                    <form method="POST" action="{{ '/'.$tenant->slug.'/notifications/'.$n->id.'/read' }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-dark">Open</button>
                                    </form>
                                @elseif (! $n->read_at)
                                    <form method="POST" action="{{ '/'.$tenant->slug.'/notifications/'.$n->id.'/read' }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-secondary">Mark read</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="list-group-item text-muted">No notifications yet.</div>
                @endforelse
            </div>
            @if ($notifications->hasPages())
                <div class="card-footer">{{ $notifications->links() }}</div>
            @endif
        </div>
    </div>
@endsection
