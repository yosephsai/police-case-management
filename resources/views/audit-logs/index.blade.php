@extends('layouts.app')

@section('title', __('Audit Log'))
@section('heading', __('Audit Log'))

@section('content')

<div class="page-header">
    <div class="page-header-text">
        <h1>{{ __('Audit Log') }}</h1>
        <p class="page-subtitle">{{ __('Traceable record of important actions performed in the system.') }}</p>
    </div>
</div>

<form method="GET" action="{{ route('audit-logs.index') }}" class="filter-bar">
    <div class="form-field">
        <label class="form-label" for="audit-search">{{ __('Search') }}</label>
        <input id="audit-search" type="search" name="search" class="input"
               placeholder="{{ __('Action or details') }}" value="{{ request('search') }}">
    </div>
    <div class="form-field">
        <label class="form-label" for="audit-user">{{ __('User') }}</label>
        <select id="audit-user" name="user_id" class="select">
            <option value="">{{ __('All users') }}</option>
            @foreach($users as $user)
                <option value="{{ $user->id }}" @selected((string) request('user_id') === (string) $user->id)>
                    {{ $user->name }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="form-field">
        <label class="form-label" for="audit-table">{{ __('Table') }}</label>
        <select id="audit-table" name="table_name" class="select">
            <option value="">{{ __('All tables') }}</option>
            @foreach($tables as $table)
                <option value="{{ $table }}" @selected(request('table_name') === $table)>{{ $table }}</option>
            @endforeach
        </select>
    </div>
    <button type="submit" class="btn btn--primary">{{ __('Filter') }}</button>
    <a href="{{ route('audit-logs.index') }}" class="btn btn--outline">{{ __('Reset') }}</a>
</form>

<section class="card">
    <div class="table-wrap">
        <table class="table table--compact">
            <thead>
                <tr>
                    <th scope="col">{{ __('When') }}</th>
                    <th scope="col">{{ __('User') }}</th>
                    <th scope="col">{{ __('Action') }}</th>
                    <th scope="col">{{ __('Table') }}</th>
                    <th scope="col">{{ __('Record') }}</th>
                    <th scope="col">{{ __('Details') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td class="nowrap">{{ $log->created_at?->format('d M Y, H:i') }}</td>
                        <td>{{ $log->user?->name ?? __('System') }}</td>
                        <td><code>{{ $log->action }}</code></td>
                        <td>{{ $log->table_name ?? '—' }}</td>
                        <td>{{ $log->record_id ?? '—' }}</td>
                        <td>{{ $log->details ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            @include('partials.empty-state', ['title' => __('No audit entries match the current filters')])
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

@include('partials.pagination', ['paginator' => $logs])

@endsection
