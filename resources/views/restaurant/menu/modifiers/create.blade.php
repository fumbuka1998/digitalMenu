@extends('layouts.restaurant')

@section('title', 'New Modifier Group')
@section('page-title', 'New Modifier Group')
@section('page-subtitle', 'Define a set of choices guests can add to items.')

@section('content')
    <div class="col-lg-9">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Group Details</h2>
            </div>
            <form action="/{{ $tenant->slug }}/menu/modifiers" method="POST">
                @csrf
                @include('restaurant.menu.modifiers.form', ['group' => null])

                <div class="mt-3">
                    <button type="submit" class="btn btn-dark">
                        <i class="bi bi-check-lg"></i> Create Group
                    </button>
                    <a href="/{{ $tenant->slug }}/menu/modifiers" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
