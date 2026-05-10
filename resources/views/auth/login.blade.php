@extends('layouts.app')
@section('title', 'Sign in')

@section('content')
<div class="auth-wrapper" style="margin: -1.5rem -.75rem;">
    <div class="card auth-card">
        <div class="card-body">
            <div class="auth-brand">
                <div class="logo"><i class="bi bi-car-front-fill"></i></div>
                <h4 class="fw-bold mb-1">Welcome back</h4>
                <p class="text-muted small mb-0">Sign in to your AutoReport account</p>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger small">
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div class="mb-3">
                    <label for="email" class="form-label small fw-semibold">Email</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                        <input id="email" name="email" type="email" class="form-control" required autofocus
                               value="{{ old('email') }}" placeholder="you@example.com">
                    </div>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label small fw-semibold">Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input id="password" name="password" type="password" class="form-control" required
                               placeholder="••••••••">
                    </div>
                </div>

                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" id="remember" name="remember">
                    <label class="form-check-label small" for="remember">Remember me on this device</label>
                </div>

                <button type="submit" class="btn btn-primary w-100 fw-semibold py-2">
                    <i class="bi bi-box-arrow-in-right"></i> Sign In
                </button>
            </form>

            <hr class="my-4">
            <p class="text-center small text-muted mb-0">
                Don't have an account?
                <a href="{{ route('register') }}" class="fw-semibold text-decoration-none">Create one</a>
            </p>
        </div>
    </div>
</div>
@endsection
