@extends('layouts.app')

@section('title', __('Cases'))
@section('heading', __('Cases'))

@section('content')

<div class="page-header">
    <div class="page-header-text">
        <h1>{{ __('Case Management') }}</h1>
        <p class="page-subtitle">{{ __('Cases created from approved complaints.') }}</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('complaints.index') }}" class="btn btn--outline">{{ __('View Complaints') }}</a>
    </div>
</div>

<form method="GET" action="{{ route('cases.index') }}" class="filter-bar">
    <div class="form-field">
        <label class="form-label" for="case-search">{{ __('Search') }}</label>
        <input id="case-search" type="search" name="search" class="input"
               placeholder="{{ __('Case number or title') }}" value="{{ request('search') }}">
    </div>
    <div class="form-field">
        <label class="form-label" for="case-status">{{ __('Status') }}</label>
        <select id="case-status" name="status" class="select">
            <option value="">{{ __('All statuses') }}</option>
            @foreach($statuses as $statusValue => $statusLabel)
                <option value="{{ $statusValue }}" @selected(request('status') === $statusValue)>{{ __($statusLabel) }}</option>
            @endforeach
        </select>
    </div>
    <div class="form-field">
        <label class="form-label" for="case-from">{{ __('Opened from') }}</label>
        <input id="case-from" type="date" name="from" class="input" value="{{ request('from') }}">
        @include('partials.field-error', ['field' => 'from'])
    </div>
    <div class="form-field">
        <label class="form-label" for="case-to">{{ __('Opened to') }}</label>
        <input id="case-to" type="date" name="to" class="input" value="{{ request('to') }}">
        @include('partials.field-error', ['field' => 'to'])
    </div>
    <div class="filter-actions">
        <button type="submit" class="btn btn--primary">{{ __('Filter') }}</button>
        <a href="{{ route('cases.index') }}" class="btn btn--outline">{{ __('Reset') }}</a>
    </div>
</form>

<section class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">{{ __('Case Number') }}</th>
                    <th scope="col">{{ __('Title') }}</th>
                    <th scope="col">{{ __('Status') }}</th>
                    <th scope="col" class="text-center">{{ __('Assignments') }}</th>
                    <th scope="col" class="text-center">{{ __('Activities') }}</th>
                    <th scope="col" class="text-center">{{ __('Evidence') }}</th>
                    <th scope="col" class="text-center">{{ __('People') }}</th>
                    <th scope="col" class="text-center">{{ __('Reports') }}</th>
                    <th scope="col" class="text-right">{{ __('Action') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($cases as $case)
                    <tr>
                        <td class="nowrap">{{ $case->case_number }}</td>
                        <td>{{ $case->title }}</td>
                        <td>@include('partials.status-badge', ['status' => $case->status, 'label' => null])</td>
                        <td class="text-center">{{ $case->assignments_count }}</td>
                        <td class="text-center">{{ $case->activities_count }}</td>
                        <td class="text-center">{{ $case->evidences_count }}</td>
                        <td class="text-center">{{ $case->people_count }}</td>
                        <td class="text-center">{{ $case->reports_count }}</td>
                        <td class="text-right">
                            <a href="{{ route('cases.show', $case) }}" class="btn btn--outline btn--sm">
                                @include('partials.icon', ['name' => 'view'])
                                {{ __('View Case') }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9">
                            @include('partials.empty-state', [
                                'title' => __('No cases have been created yet.'),
                                'message' => __('Approve a complaint and convert it into a case.'),
                            ])
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

@include('partials.pagination', ['paginator' => $cases])

@endsection
