@extends('auth.layout')

@section('title', 'No workspace')

@section('content')
    <p class="login-subtitle">Your account isn't linked to an active restaurant workspace</p>

    <div class="alert alert-secondary">
        Ask your restaurant administrator to invite you, then sign in again.
    </div>

    <form action="{{ route('logout') }}" method="POST">
        @csrf
        <button type="submit" class="btn-login">
            <span>Sign Out</span>
            <i class="bi bi-box-arrow-right"></i>
        </button>
    </form>
@endsection
