@extends('layouts.guest')

@section('title', 'Sign in')

@section('content')
    <div class="admin-guest__head">
        <h1 class="admin-guest__heading">Sign in</h1>
        <p class="admin-guest__lead">Secure administrator access to the portfolio.</p>
    </div>

    @if ($errors->any())
        <div class="alert alert--error admin-guest__error" role="alert">
            <x-icon name="alert" class="alert__icon" />
            <div>
                <p class="alert__title">Sign-in failed</p>
                <p class="alert__text">{{ $errors->first() }}</p>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}">
        @csrf

        <x-form.input
            name="email"
            label="Email address"
            type="email"
            :value="old('email')"
            autocomplete="username"
            placeholder="you@example.com"
            required
        />

        <x-form.input
            name="password"
            label="Password"
            type="password"
            autocomplete="current-password"
            placeholder="••••••••"
            required
        />

        <x-form.checkbox
            name="remember"
            label="Keep me signed in"
            hint="Securely persist your session on this device."
            :checked="old('remember') !== null"
        />

        <button class="btn btn--primary" type="submit">
            <x-icon name="shield" />
            Authenticate
        </button>
    </form>

    <p class="admin-guest__foot-link">
        <a href="{{ route('home') }}">
            <x-icon name="arrow-left" class="icon--sm" />
            Back to the portfolio
        </a>
    </p>
@endsection
