@extends('layouts.app')

@section('title', __('Add Staff'))
@section('heading', __('User Management'))

@section('content')

<div class="page-header">
    <div class="page-header-text">
        <h1>{{ __('Add New Staff Member') }}</h1>
        <p class="page-subtitle">{{ __('Create an account for a police staff member.') }}</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('staff.index') }}" class="btn btn--outline">{{ __('Back to Staff') }}</a>
    </div>
</div>

<div class="form-layout">
<form method="POST" action="{{ route('staff.store') }}">
    @csrf

    <div class="card">
        <div class="card-header"><span class="card-title">{{ __('Account details') }}</span></div>
        <div class="card-body">
            <div class="form-row">
                <div class="form-field">
                    <label class="form-label" for="staff-name">{{ __('Full name') }} <span class="required">*</span></label>
                    <input id="staff-name" type="text" name="name" class="input"
                           placeholder="{{ __('e.g. Abebe Kebede') }}"
                           value="{{ old('name') }}" required>
                    @include('partials.field-error', ['field' => 'name'])
                </div>
                <div class="form-field">
                    <label class="form-label" for="staff-email">{{ __('Email address') }} <span class="required">*</span></label>
                    <input id="staff-email" type="email" name="email" class="input"
                           placeholder="officer@police.gov.et"
                           value="{{ old('email') }}" required>
                    @include('partials.field-error', ['field' => 'email'])
                </div>
            </div>

            <div class="form-row">
                <div class="form-field">
                    <label class="form-label" for="staff-password">{{ __('Password') }} <span class="required">*</span></label>
                    <input id="staff-password" type="password" name="password" class="input"
                           placeholder="{{ __('Minimum 8 characters') }}" required>
                    @include('partials.field-error', ['field' => 'password'])
                    <span class="form-help">{{ __('At least 8 characters. Share securely with the staff member.') }}</span>
                </div>
                <div class="form-field">
                    <label class="form-label" for="staff-role">{{ __('Staff role') }} <span class="required">*</span></label>
                    <select id="staff-role" name="role" class="select" required>
                        <option value="">{{ __('Select a role') }}</option>
                        @foreach($roles as $value => $label)
                            <option value="{{ $value }}" @selected(old('role') === $value)>{{ __($label) }}</option>
                        @endforeach
                    </select>
                    @include('partials.field-error', ['field' => 'role'])
                    <span class="form-help">{{ __('Determines default dashboard, queues, and case permissions.') }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn--primary">{{ __('Create Staff Account') }}</button>
        <a href="{{ route('staff.index') }}" class="btn btn--outline">{{ __('Cancel') }}</a>
    </div>
</form>
</div>

@endsection
