@extends('layouts.app')

@section('title', __('Dashboard'))
@section('heading', __('Dashboard'))

@section('content')

@php
    $user = auth()->user();
    $hasCaseAccess = $user->hasCaseAccess();
    $hasAdminStats = $user->canAny(['manage-staff', 'view-reports']);
    $hasPendingActions = $user->can('review-complaints') || $user->can('review-report') || $hasCaseAccess;

    $workspaceSubtitle = config('permissions.role_descriptions.' . $user->role, 'Here is your current workspace overview.');
@endphp

<div class="page-header">
    <div class="page-header-text">
        <span class="role-pill">{{ __($user->roleLabel()) }}</span>
        <h1>{{ __('Dashboard') }}</h1>
        <p class="page-subtitle">{{ __('Welcome, :name.', ['name' => $user->name]) }} {{ __($workspaceSubtitle) }}</p>
    </div>
    <div class="page-actions">
        @can('register-complaints')
            <a href="{{ route('complaints.create') }}" class="btn btn--primary">
                @include('partials.icon', ['name' => 'plus'])
                {{ __('Register Complaint') }}
            </a>
        @endcan
        @can('review-complaints')
            <a href="{{ route('complaints.index', ['status' => 'pending']) }}" class="btn btn--primary">
                {{ __('Review Pending') }} ({{ $complaintStatuses['pending'] ?? 0 }})
            </a>
        @endcan
        @can('assign-cases')
            <a href="{{ route('cases.index', ['status' => 'awaiting_assignment']) }}" class="btn btn--outline">
                {{ __('Awaiting Assignment') }} ({{ $caseStatuses['awaiting_assignment'] ?? 0 }})
            </a>
        @endcan
        @can('manage-staff')
            <a href="{{ route('staff.create') }}" class="btn btn--primary">
                @include('partials.icon', ['name' => 'plus'])
                {{ __('Add Staff') }}
            </a>
        @endcan
        <a href="{{ route('complaints.index') }}" class="btn btn--outline">{{ __('View complaints') }}</a>
        @if($hasCaseAccess)
            <a href="{{ route('cases.index') }}" class="btn btn--primary">{{ __('View cases') }}</a>
        @endif
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">{{ __('Total Complaints') }}</div>
        <div class="stat-value">{{ $complaints }}</div>
        <div class="stat-hint">{{ $hasCaseAccess ? __('Visible complaints') : __('Registered by you') }}</div>
    </div>

    @if(! $hasCaseAccess && ! $hasAdminStats)
        <div class="stat-card">
            <div class="stat-label">{{ __('Pending Review') }}</div>
            <div class="stat-value">{{ $complaintStatuses['pending'] ?? 0 }}</div>
            <div class="stat-hint">{{ __('Waiting for review decision') }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">{{ __('Approved') }}</div>
            <div class="stat-value">{{ $complaintStatuses['approved'] ?? 0 }}</div>
            <div class="stat-hint">{{ __('Accepted complaints') }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">{{ __('Rejected') }}</div>
            <div class="stat-value">{{ $complaintStatuses['rejected'] ?? 0 }}</div>
            <div class="stat-hint">{{ __('Declined at review') }}</div>
        </div>
    @endif

    @if($hasCaseAccess)
        <div class="stat-card">
            <div class="stat-label">{{ __('Total Cases') }}</div>
            <div class="stat-value">{{ $cases }}</div>
            <div class="stat-hint">{{ $user->can('view-all-cases') ? __('All station cases') : __('Assigned to you') }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">{{ __('Evidence Records') }}</div>
            <div class="stat-value">{{ $evidences }}</div>
            <div class="stat-hint">{{ __('On visible cases') }}</div>
        </div>
    @endif

    @canany(['manage-staff', 'view-reports'])
        <div class="stat-card">
            <div class="stat-label">{{ __('Staff Members') }}</div>
            <div class="stat-value">{{ $staff }}</div>
            <div class="stat-hint">
                @can('manage-staff')
                    {{ __(':count active accounts', ['count' => $activeStaffCount]) }}
                @else
                    {{ __('Registered accounts') }}
                @endcan
            </div>
        </div>
    @endcanany
</div>

@if($user->can('review-complaints') || $user->can('create-cases') || $user->can('assign-cases') || $user->can('review-report'))
    <div class="grid grid-2">
        @can('review-complaints')
            <section class="card">
                <div class="card-header">
                    <span class="card-title">{{ __('Review Queue') }}</span>
                    <a href="{{ route('complaints.index', ['status' => 'pending']) }}" class="btn btn--ghost btn--sm">{{ __('All pending') }}</a>
                </div>
                <div class="card-body">
                    @forelse($pendingReviewComplaints as $item)
                        <div class="queue-item">
                            <div class="queue-meta">
                                <a href="{{ route('complaints.show', $item) }}" class="queue-title">{{ $item->complaint_number }}</a>
                                <span class="form-help">{{ $item->complainant_name }} · {{ $item->incident_location }} · {{ $item->incident_date }}</span>
                            </div>
                            <a href="{{ route('complaints.show', $item) }}" class="btn btn--primary btn--sm">{{ __('Review') }}</a>
                        </div>
                    @empty
                        @include('partials.empty-state', ['title' => __('No pending complaints to review')])
                    @endforelse
                </div>
            </section>
        @endcan

        @can('create-cases')
            <section class="card">
                <div class="card-header">
                    <span class="card-title">{{ __('Ready to Convert to Case') }}</span>
                    <a href="{{ route('complaints.index', ['status' => 'approved']) }}" class="btn btn--ghost btn--sm">{{ __('Approved list') }}</a>
                </div>
                <div class="card-body">
                    @forelse($readyToConvertComplaints as $item)
                        <div class="queue-item">
                            <div class="queue-meta">
                                <a href="{{ route('complaints.show', $item) }}" class="queue-title">{{ $item->complaint_number }}</a>
                                <span class="form-help">{{ $item->complainant_name }} · {{ $item->incident_date }}</span>
                            </div>
                            <a href="{{ route('complaints.show', $item) }}" class="btn btn--outline btn--sm">{{ __('Convert') }}</a>
                        </div>
                    @empty
                        @include('partials.empty-state', ['title' => __('No approved complaints waiting for case creation')])
                    @endforelse
                </div>
            </section>
        @endcan

        @can('assign-cases')
            <section class="card">
                <div class="card-header">
                    <span class="card-title">{{ __('Cases Needing Investigator Assignment') }}</span>
                    <a href="{{ route('cases.index', ['status' => 'awaiting_assignment']) }}" class="btn btn--ghost btn--sm">{{ __('Awaiting assignment') }}</a>
                </div>
                <div class="card-body">
                    @forelse($unassignedCases as $item)
                        <div class="queue-item">
                            <div class="queue-meta">
                                <a href="{{ route('cases.show', $item) }}" class="queue-title">{{ $item->case_number }}</a>
                                <span class="form-help">{{ $item->title }}</span>
                            </div>
                            <a href="{{ route('cases.show', $item) }}#section-team" class="btn btn--primary btn--sm">{{ __('Assign Team') }}</a>
                        </div>
                    @empty
                        @include('partials.empty-state', ['title' => __('All visible cases have assigned investigators')])
                    @endforelse
                </div>
            </section>
        @endcan

        @can('review-report')
            <section class="card">
                <div class="card-header">
                    <span class="card-title">{{ __('Submitted Reports Queue') }}</span>
                    <a href="{{ route('cases.index', ['status' => 'pending_review']) }}" class="btn btn--ghost btn--sm">{{ __('Pending review') }}</a>
                </div>
                <div class="card-body">
                    @forelse($pendingReportList as $report)
                        <div class="queue-item">
                            <div class="queue-meta">
                                <a href="{{ route('cases.show', $report->case_id) }}#section-reports" class="queue-title">
                                    {{ $report->case?->case_number ?? __('Case #:id', ['id' => $report->case_id]) }}
                                </a>
                                <span class="form-help">
                                    {{ __('Submitted by :name', ['name' => $report->submittedBy?->name ?? __('Unknown')]) }} · {{ $report->submitted_at }}
                                </span>
                            </div>
                            <a href="{{ route('cases.show', $report->case_id) }}#section-reports" class="btn btn--outline btn--sm">{{ __('Review') }}</a>
                        </div>
                    @empty
                        @include('partials.empty-state', ['title' => __('No investigation reports awaiting review')])
                    @endforelse
                </div>
            </section>
        @endcan
    </div>
@endif

@if($hasCaseAccess)
    <div class="grid grid-3">
        <section class="card">
            <div class="card-header"><span class="card-title">{{ __('Complaints by Status') }}</span></div>
            <div class="card-body">
                @forelse($complaintStatuses as $status => $total)
                    <div class="meter-row">
                        <div class="meter-top">
                            @include('partials.status-badge', ['status' => $status, 'label' => null])
                            <strong>{{ $total }}</strong>
                        </div>
                        <div class="meter-track">
                            <div class="meter-fill" style="width: {{ $complaints > 0 ? round(($total / $complaints) * 100) : 0 }}%"></div>
                        </div>
                    </div>
                @empty
                    @include('partials.empty-state', ['title' => __('No complaints registered')])
                @endforelse
            </div>
        </section>

        <section class="card">
            <div class="card-header"><span class="card-title">{{ __('Cases by Status') }}</span></div>
            <div class="card-body">
                @forelse($caseStatuses as $status => $total)
                    <div class="meter-row">
                        <div class="meter-top">
                            @include('partials.status-badge', ['status' => $status, 'label' => null])
                            <strong>{{ $total }}</strong>
                        </div>
                        <div class="meter-track">
                            <div class="meter-fill" style="width: {{ $cases > 0 ? round(($total / $cases) * 100) : 0 }}%"></div>
                        </div>
                    </div>
                @empty
                    @include('partials.empty-state', ['title' => __('No cases created')])
                @endforelse

                @can('review-report')
                    <div class="detail-row">
                        <span class="detail-label">{{ __('Reports Awaiting Review') }}</span>
                        <span class="detail-value text-right">{{ $pendingReports }}</span>
                    </div>
                @endcan
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <span class="card-title">{{ __('Recent Cases') }}</span>
                <a href="{{ route('cases.index') }}" class="btn btn--ghost btn--sm">{{ __('View all') }}</a>
            </div>
            <div class="card-body">
                @forelse($recentCases as $case)
                    <div class="queue-item">
                        <div class="queue-meta">
                            <a href="{{ route('cases.show', $case) }}" class="queue-title">{{ $case->case_number }}</a>
                            <span class="form-help">{{ __(':count activities', ['count' => $case->activities_count]) }} · {{ __(':count evidence', ['count' => $case->evidences_count]) }}</span>
                        </div>
                        @include('partials.status-badge', ['status' => $case->status, 'label' => null])
                    </div>
                @empty
                    @include('partials.empty-state', ['title' => __('No cases created yet')])
                @endforelse
            </div>
        </section>
    </div>

    <div class="grid {{ $user->can('view-audit-logs') ? 'grid-3' : 'grid-2' }}">
        <section class="card">
            <div class="card-header">
                <span class="card-title">{{ __('Recent Complaints') }}</span>
                <a href="{{ route('complaints.index') }}" class="btn btn--ghost btn--sm">{{ __('View all') }}</a>
            </div>
            <div class="card-body">
                @forelse($recentComplaints as $complaint)
                    <div class="queue-item">
                        <div class="queue-meta">
                            <a href="{{ route('complaints.show', $complaint) }}" class="queue-title">{{ $complaint->complaint_number }}</a>
                            <span class="form-help">{{ $complaint->complainant_name }}</span>
                        </div>
                        @include('partials.status-badge', ['status' => $complaint->status, 'label' => null])
                    </div>
                @empty
                    @include('partials.empty-state', ['title' => __('No complaints registered')])
                @endforelse
            </div>
        </section>

        @if($hasPendingActions)
            <section class="card">
                <div class="card-header"><span class="card-title">{{ __('Pending Actions') }}</span></div>
                <div class="card-body">
                    @can('review-complaints')
                        <div class="detail-row">
                            <span class="detail-label">{{ __('Complaints awaiting review') }}</span>
                            <span class="detail-value text-right">
                                <a href="{{ route('complaints.index', ['status' => 'pending']) }}">
                                    {{ $complaintStatuses['pending'] ?? 0 }}
                                </a>
                            </span>
                        </div>
                    @endcan

                    @can('review-report')
                        <div class="detail-row">
                            <span class="detail-label">{{ __('Reports awaiting review') }}</span>
                            <span class="detail-value text-right">{{ $pendingReports }}</span>
                        </div>
                    @endcan

                    <div class="detail-row">
                        <span class="detail-label">{{ __('Cases under investigation') }}</span>
                        <span class="detail-value text-right">
                            <a href="{{ route('cases.index', ['status' => 'under_investigation']) }}">
                                {{ $caseStatuses['under_investigation'] ?? 0 }}
                            </a>
                        </span>
                    </div>
                </div>
            </section>
        @endif

        @can('view-audit-logs')
            <section class="card">
                <div class="card-header">
                    <span class="card-title">{{ __('Activity History') }}</span>
                    <a href="{{ route('audit-logs.index') }}" class="btn btn--ghost btn--sm">{{ __('Open log') }}</a>
                </div>
                <div class="card-body">
                    @forelse($recentActivity as $entry)
                        <div class="detail-row">
                            <span class="detail-value">
                                <code>{{ $entry->action }}</code>
                                <span class="form-help">{{ $entry->created_at?->format('d M Y, H:i') }}</span>
                            </span>
                            <span class="detail-value text-right">{{ $entry->user?->name ?? __('System') }}</span>
                        </div>
                    @empty
                        @include('partials.empty-state', ['title' => __('No recent activity recorded')])
                    @endforelse
                </div>
            </section>
        @endcan
    </div>
@else
    <div class="grid {{ ($hasPendingActions || $user->can('view-audit-logs')) ? 'grid-3' : 'grid-2' }}">
        <section class="card">
            <div class="card-header"><span class="card-title">{{ __('Complaints by Status') }}</span></div>
            <div class="card-body">
                @forelse($complaintStatuses as $status => $total)
                    <div class="meter-row">
                        <div class="meter-top">
                            @include('partials.status-badge', ['status' => $status, 'label' => null])
                            <strong>{{ $total }}</strong>
                        </div>
                        <div class="meter-track">
                            <div class="meter-fill" style="width: {{ $complaints > 0 ? round(($total / $complaints) * 100) : 0 }}%"></div>
                        </div>
                    </div>
                @empty
                    @include('partials.empty-state', ['title' => __('No complaints registered')])
                @endforelse
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <span class="card-title">{{ __('Recent Complaints') }}</span>
                <a href="{{ route('complaints.index') }}" class="btn btn--ghost btn--sm">{{ __('View all') }}</a>
            </div>
            <div class="card-body">
                @forelse($recentComplaints as $complaint)
                    <div class="queue-item">
                        <div class="queue-meta">
                            <a href="{{ route('complaints.show', $complaint) }}" class="queue-title">{{ $complaint->complaint_number }}</a>
                            <span class="form-help">{{ $complaint->complainant_name }} · {{ $complaint->incident_date }}</span>
                        </div>
                        @include('partials.status-badge', ['status' => $complaint->status, 'label' => null])
                    </div>
                @empty
                    @include('partials.empty-state', ['title' => __('No complaints registered')])
                @endforelse
            </div>
        </section>

        @if($hasPendingActions)
            <section class="card">
                <div class="card-header"><span class="card-title">{{ __('Pending Actions') }}</span></div>
                <div class="card-body">
                    @can('review-complaints')
                        <div class="detail-row">
                            <span class="detail-label">{{ __('Complaints awaiting review') }}</span>
                            <span class="detail-value text-right">
                                <a href="{{ route('complaints.index', ['status' => 'pending']) }}">
                                    {{ $complaintStatuses['pending'] ?? 0 }}
                                </a>
                            </span>
                        </div>
                    @endcan

                    @can('review-report')
                        <div class="detail-row">
                            <span class="detail-label">{{ __('Reports awaiting review') }}</span>
                            <span class="detail-value text-right">{{ $pendingReports }}</span>
                        </div>
                    @endcan
                </div>
            </section>
        @endif

        @can('view-audit-logs')
            <section class="card">
                <div class="card-header">
                    <span class="card-title">{{ __('Activity History') }}</span>
                    <a href="{{ route('audit-logs.index') }}" class="btn btn--ghost btn--sm">{{ __('Open log') }}</a>
                </div>
                <div class="card-body">
                    @forelse($recentActivity as $entry)
                        <div class="detail-row">
                            <span class="detail-value">
                                <code>{{ $entry->action }}</code>
                                <span class="form-help">{{ $entry->created_at?->format('d M Y, H:i') }}</span>
                            </span>
                            <span class="detail-value text-right">{{ $entry->user?->name ?? __('System') }}</span>
                        </div>
                    @empty
                        @include('partials.empty-state', ['title' => __('No recent activity recorded')])
                    @endforelse
                </div>
            </section>
        @endcan
    </div>
@endif

@can('view-reports')
    <section class="card">
        <div class="card-header"><span class="card-title">{{ __('Administrative Report Exports') }}</span></div>
        <div class="card-body">
            <p class="muted">
                {{ __('Download fictional/local reporting data as CSV. Exports are recorded in the audit log.') }}
            </p>
            <div class="page-actions">
                <a href="{{ route('reports.complaints') }}" class="btn btn--outline btn--sm">
                    @include('partials.icon', ['name' => 'download'])
                    {{ __('Download Complaints CSV') }}
                </a>
                <a href="{{ route('reports.cases') }}" class="btn btn--outline btn--sm">
                    @include('partials.icon', ['name' => 'download'])
                    {{ __('Download Cases CSV') }}
                </a>
                <a href="{{ route('reports.summary') }}" class="btn btn--outline btn--sm">
                    @include('partials.icon', ['name' => 'print'])
                    {{ __('Printable Summary') }}
                </a>
            </div>
        </div>
    </section>
@endcan

@endsection
