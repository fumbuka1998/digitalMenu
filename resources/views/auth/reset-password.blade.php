@extends('auth.layout')

@section('title', 'Reset password')

@section('content')
    <p class="login-subtitle">Choose a new password for your account</p>

    <form action="{{ route('password.update') }}" method="POST" id="loginForm" class="needs-validation" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="login-form-group">
            <label for="email" class="login-form-label">Email Address</label>
            <div class="login-input-group">
                <i class="bi bi-envelope input-icon"></i>
                <input type="email" id="email" name="email" value="{{ old('email', $email ?? '') }}"
                       class="login-input @error('email') is-invalid @enderror"
                       placeholder="name@company.com" required autofocus>
            </div>
            @error('email')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="login-form-group">
            <label for="password" class="login-form-label">New Password</label>
            <div class="login-input-group">
                <i class="bi bi-shield-lock input-icon"></i>
                <input type="password" id="password" name="password"
                       class="login-input login-input-password"
                       placeholder="••••••••" required>
                <button type="button" class="password-toggle-btn" id="toggle-password" aria-label="Show password">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
            @error('password')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="login-form-group">
            <label for="password_confirmation" class="login-form-label">Confirm Password</label>
            <div class="login-input-group">
                <i class="bi bi-shield-lock input-icon"></i>
                <input type="password" id="password_confirmation" name="password_confirmation"
                       class="login-input login-input-password"
                       placeholder="••••••••" required>
            </div>
        </div>

        <button type="submit" class="btn-login">
            <span>Reset Password</span>
            <i class="bi bi-arrow-right"></i>
        </button>
    </form>

    <p class="login-footer-text mt-3 mb-0">
        <a href="{{ route('login') }}">Back to sign in</a>
    </p>
@endsection
