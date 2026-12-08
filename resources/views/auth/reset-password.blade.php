@extends('layouts.app')

@section('title', 'Choose a New Password | UniCare Student Counselling')

@section('content')
<div class="auth">

    @include('auth.partials.brand-panel', ['variant' => 'login'])

    <div class="auth-form-col">
        <form method="POST" action="{{ route('password.update') }}" class="card auth-card">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="card-header">
                <h1>Choose a new password</h1>
                <p>Set a new password for your UniCare account.</p>
            </div>

            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-error" role="alert">
                        {{ $errors->first() }}
                        @if ($errors->has('email'))
                            <a href="{{ route('password.request') }}">Request a new link</a>
                        @endif
                    </div>
                @endif

                <div class="field-group">
                    <label class="field-label" for="email">Email address</label>
                    <div class="input input-readonly {{ $errors->has('email') ? 'has-error' : '' }}">
                        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                        <input type="email" id="email" name="email" value="{{ old('email', $email) }}"
                               autocomplete="email" required readonly>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="field-group">
                        <label class="field-label" for="password">New password</label>
                        <div class="input {{ $errors->has('password') ? 'has-error' : '' }}">
                            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                            <input type="password" id="password" name="password" placeholder="New password"
                                   minlength="6" autocomplete="new-password" required autofocus>
                            <button type="button" class="icon-btn" data-toggle-password="password" aria-label="Show password">
                                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                    </div>

                    <div class="field-group">
                        <label class="field-label" for="confirmPassword">Confirm new password</label>
                        <div class="input {{ $errors->has('password') ? 'has-error' : '' }}">
                            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                            <input type="password" id="confirmPassword" name="password_confirmation" placeholder="Re-enter password"
                                   minlength="6" autocomplete="new-password" required>
                            <button type="button" class="icon-btn" data-toggle-password="confirmPassword" aria-label="Show password">
                                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                    </div>
                </div>
                <span class="field-hint" style="margin-top: -8px">At least 6 characters.</span>

                <button type="submit" class="btn btn-gold btn-lg btn-block">Change password</button>

                <p class="auth-switch">
                    <a href="{{ route('login') }}">Back to log in</a>
                </p>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
    @include('auth.partials.password-toggle')
@endpush
