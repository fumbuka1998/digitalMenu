@extends('auth.layout')

@section('title', 'Sign in')

@section('content')
    <p class="login-subtitle">Please sign in to access your dashboard</p>

    <form action="{{ route('login') }}" method="POST" id="loginForm" class="needs-validation" novalidate>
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

        <div class="login-form-group">
            <label for="password" class="login-form-label">Password</label>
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

        <div class="login-options">
            <label class="custom-control-label">
                <input type="checkbox" class="custom-checkbox-input" name="remember" id="rememberMe" value="1">
                <span>Remember Me</span>
            </label>
            <a href="{{ route('password.request') }}" class="forgot-password-link">Forgot Password?</a>
        </div>

        <button type="submit" class="btn-login" id="btn-submit">
            <span>Sign In to Dashboard</span>
            <i class="bi bi-arrow-right"></i>
        </button>
    </form>

    <p class="login-footer-text mt-3 mb-0">
        Need an account? Contact your restaurant administrator.
    </p>

    <div class="text-center mt-3">
        <a href="{{ route('home') }}" class="d-inline-flex align-items-center gap-2 text-decoration-none small fw-semibold" style="color:#E65100;">
            <i class="bi bi-arrow-left"></i>
            Back to home
        </a>
    </div>
@endsection
