@extends('layouts.app')

@section('title', 'Forgot Password | UniCare Student Counselling')

@section('content')
<div class="auth">

    @include('auth.partials.brand-panel', ['variant' => 'login'])

    <div class="auth-form-col">
        <form method="POST" action="{{ route('password.email') }}" class="card auth-card">
            @csrf

            <div class="card-header">
                <h1>Forgot your password?</h1>
                <p>Enter the <strong>email address</strong> you registered with. We'll send you a link to choose a new password.</p>
            </div>

            <div class="card-body">
                @if (session('status'))
                    <div class="alert alert-success" role="status">{{ session('status') }}</div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-error" role="alert">{{ $errors->first() }}</div>
                @endif

                <div class="field-group">
                    <label class="field-label" for="email">Email address</label>
                    <div class="input {{ $errors->has('email') ? 'has-error' : '' }}">
                        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                        <input type="email" id="email" name="email" placeholder="Enter your email address"
                               value="{{ old('email') }}" autocomplete="email" required autofocus>
                    </div>
                    <span class="field-hint">The link expires after 60 minutes and can only be used once.</span>
                </div>

                <button type="submit" class="btn btn-gold btn-lg btn-block">Send reset link</button>

                <p class="auth-switch">
                    Remember your password? <a href="{{ route('login') }}">Back to log in</a>
                </p>
            </div>
        </form>
    </div>
</div>
@endsection
