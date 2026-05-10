@extends('layouts.app')
@section('title', 'Create account')

@section('content')
<div class="auth-wrapper" style="margin: -1.5rem -.75rem;">
    <div class="card auth-card">
        <div class="card-body">
            <div class="auth-brand">
                <div class="logo"><i class="bi bi-car-front-fill"></i></div>
                <h4 class="fw-bold mb-1">Create your account</h4>
                <p class="text-muted small mb-0">Start running professional VIN reports</p>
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

            <form method="POST" action="{{ route('register') }}">
                @csrf
                <div class="mb-3">
                    <label for="name" class="form-label small fw-semibold">Full name</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input id="name" name="name" type="text" class="form-control" required autofocus
                               value="{{ old('name') }}" placeholder="John Doe">
                    </div>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label small fw-semibold">Email</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                        <input id="email" name="email" type="email" class="form-control" required
                               value="{{ old('email') }}" placeholder="you@example.com">
                    </div>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label small fw-semibold">Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input id="password" name="password" type="password" class="form-control" required
                               placeholder="At least 8 chars, mixed case, with a number">
                    </div>
                </div>

                <div class="mb-3">
                    <label for="password_confirmation" class="form-label small fw-semibold">Confirm password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                        <input id="password_confirmation" name="password_confirmation" type="password" class="form-control" required
                               placeholder="••••••••">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 fw-semibold py-2">
                    <i class="bi bi-person-plus"></i> Create Account
                </button>
            </form>

            <hr class="my-4">
            <p class="text-center small text-muted mb-0">
                Already have an account?
                <a href="{{ route('login') }}" class="fw-semibold text-decoration-none">Sign in</a>
            </p>
        </div>
    </div>
</div>
@endsection
