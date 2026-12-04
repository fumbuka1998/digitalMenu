@extends('layouts.restaurant')

@section('title', 'Edit Modifier Group')
@section('page-title', 'Edit: '.$group->name)
@section('page-subtitle', 'Update selection rules and options.')

@section('content')
    <div class="col-lg-9">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Group Details</h2>
            </div>
            <form action="/{{ $tenant->slug }}/menu/modifiers/{{ $group->public_id }}" method="POST">
                @csrf
                @method('PUT')
                @include('restaurant.menu.modifiers.form', ['group' => $group])

                <div class="mt-3">
                    <button type="submit" class="btn btn-dark">
                        <i class="bi bi-check-lg"></i> Save Changes
                    </button>
                    <a href="/{{ $tenant->slug }}/menu/modifiers" class="btn btn-outline-secondary">Back</a>
                </div>
            </form>
        </div>
    </div>
@endsection
