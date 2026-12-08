@extends('layouts.app')

@section('title', __('Two-Factor Authentication'))
@section('heading', __('System Settings'))

@section('content')

<div class="page-header">
    <div class="page-header-text">
        <h1>{{ __('Two-Factor Authentication') }}</h1>
        <p class="page-subtitle">{{ __('Add a second step to your staff sign-in.') }}</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('dashboard') }}" class="btn btn--outline">
            @include('partials.icon', ['name' => 'dashboard'])
            {{ __('Dashboard') }}
        </a>
    </div>
</div>

@if(session('two_factor_recovery_codes'))
    <div class="alert alert--warning" role="alert">
        @include('partials.icon', ['name' => 'warning'])
        <div class="w-100">
            <strong>{{ __('Save your recovery codes now') }}</strong>
            <p class="mb-2">{{ __('Each code works once if you lose access to your authenticator. They will not be shown again.') }}</p>
            <div class="recovery-grid">
                @foreach(session('two_factor_recovery_codes') as $code)
                    <code class="recovery-code">{{ $code }}</code>
                @endforeach
            </div>
        </div>
    </div>
@endif

@if($enabled)
    <div class="card">
        <div class="card-header">
            <span class="card-title">{{ __('Status') }}</span>
            @include('partials.status-badge', ['status' => 'active', 'label' => __('Enabled')])
        </div>
        <div class="card-body">
            <div class="detail-row">
                <span class="detail-label">{{ __('Authentication method') }}</span>
                <span class="detail-value">{{ __('Authenticator app (TOTP)') }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">{{ __('Recovery codes remaining') }}</span>
                <span class="detail-value">{{ count($user->two_factor_recovery_codes ?? []) }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">{{ __('Enabled on') }}</span>
                <span class="detail-value">{{ $user->two_factor_confirmed_at?->format('d M Y, H:i') }}</span>
            </div>
        </div>
    </div>

    <div class="grid grid-2">
        <div class="card">
            <div class="card-header"><span class="card-title">{{ __('Regenerate recovery codes') }}</span></div>
            <div class="card-body">
                <p class="muted">{{ __('Old codes stop working immediately.') }}</p>
                <form method="POST" action="{{ route('two-factor.recovery-codes') }}"
                      data-confirm="{{ __('Regenerate recovery codes? Existing codes will stop working.') }}">
                    @csrf
                    <div class="form-field">
                        <label class="form-label" for="regen-password">{{ __('Current password') }} <span class="required">*</span></label>
                        <input id="regen-password" type="password" name="password" class="input"
                               autocomplete="current-password" required>
                        @include('partials.field-error', ['field' => 'password'])
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn--outline">{{ __('Regenerate codes') }}</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><span class="card-title">{{ __('Disable two-factor authentication') }}</span></div>
            <div class="card-body">
                <p class="muted">{{ __('You will only need your password to sign in after disabling.') }}</p>
                <form method="POST" action="{{ route('two-factor.disable') }}"
                      data-confirm="{{ __('Disable two-factor authentication for this account?') }}" data-confirm-variant="danger">
                    @csrf
                    <div class="form-field">
                        <label class="form-label" for="disable-password">{{ __('Current password') }} <span class="required">*</span></label>
                        <input id="disable-password" type="password" name="password" class="input"
                               autocomplete="current-password" required>
                        @include('partials.field-error', ['field' => 'password'])
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn--danger">{{ __('Disable two-factor authentication') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@else
    <div class="card">
        <div class="card-header"><span class="card-title">{{ __('Set up your authenticator app') }}</span></div>
        <div class="card-body">
            <ol class="setup-steps">
                <li>{{ __('Open an authenticator app (Google Authenticator, Authy, 1Password, etc.).') }}</li>
                <li>{{ __('Add a new account using the setup key or setup link below.') }}</li>
                <li>{{ __('Enter the 6-digit code to confirm and enable protection.') }}</li>
            </ol>

            <div class="form-row">
                <div class="form-field">
                    <label class="form-label" for="setup-key">{{ __('Setup key') }}</label>
                    <input id="setup-key" type="text" class="input" value="{{ $secret }}" readonly>
                </div>
                <div class="form-field">
                    <label class="form-label" for="setup-link">{{ __('Setup link') }}</label>
                    <input id="setup-link" type="text" class="input" value="{{ $otpauth }}" readonly>
                </div>
            </div>

            <form method="POST" action="{{ route('two-factor.confirm') }}">
                @csrf
                <div class="form-field">
                    <label class="form-label" for="confirm-code">{{ __('6-digit code') }} <span class="required">*</span></label>
                    <input id="confirm-code" type="text" name="code" class="input" inputmode="numeric"
                           autocomplete="one-time-code" required>
                    @include('partials.field-error', ['field' => 'code'])
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn--primary">{{ __('Confirm & Enable') }}</button>
                </div>
            </form>
        </div>
    </div>
@endif

@endsection
