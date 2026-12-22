@extends('layouts.app')

@section('title', 'Log in · '.config('app.name'))

@section('content')
    <div class="auth-card mx-auto">
        <div class="text-center mb-4">
            <h1 class="h3 mb-2">Sign in</h1>
            <p class="text-secondary mb-0">Use the username provided by your administrator.</p>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4 p-md-5">
                <form method="post" action="{{ route('login.store') }}">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label" for="username">Username</label>
                        <input
                            class="form-control @error('username') is-invalid @enderror"
                            id="username"
                            name="username"
                            type="text"
                            value="{{ old('username') }}"
                            autocomplete="username"
                            maxlength="100"
                            required
                            autofocus
                        >
                        @error('username')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="password">Password</label>
                        <input
                            class="form-control @error('password') is-invalid @enderror"
                            id="password"
                            name="password"
                            type="password"
                            autocomplete="current-password"
                            required
                        >
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-check mb-4">
                        <input class="form-check-input" id="remember" name="remember" type="checkbox" value="1">
                        <label class="form-check-label" for="remember">Remember me</label>
                    </div>

                    <button class="btn btn-primary w-100" type="submit">Log in</button>
                </form>
            </div>
        </div>
        <p class="small text-secondary text-center mt-3 mb-0">
            Accounts are created by the administrator. Registration is not available.
        </p>
    </div>
@endsection
