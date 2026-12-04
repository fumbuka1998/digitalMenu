@extends('auth.layout')

@section('title', 'Forgot password')

@section('content')
    <p class="login-subtitle">Enter your email and we'll send you a reset link</p>

    <form action="{{ route('password.email') }}" method="POST" id="loginForm" class="needs-validation" novalidate>
        @csrf

        <div class="login-form-group">
            <label for="email" class="login-form-label">Email Address</label>
            <div class="login-input-group">
                <i class="bi bi-envelope input-icon"></i>
                <input type="email" id="email" name="email" value="{{ old('email') }}"
                       class="login-input @error('email') is-invalid @enderror"
                       placeholder="name@company.com" required autofocus>
            </div>
            @error('email')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn-login">
            <span>Send Reset Link</span>
            <i class="bi bi-arrow-right"></i>
        </button>
    </form>

    <p class="login-footer-text mt-3 mb-0">
        <a href="{{ route('login') }}">Back to sign in</a>
    </p>
@endsection
