@extends('layouts.app')

@section('title', __('Administrative Summary'))
@section('heading', __('Reports'))

@section('content')

@include('partials.print-bar')

<article class="print-document">

<header class="print-header">
    <div>
        <span class="print-eyebrow">{{ __('Ethiopian Federal Police · Official Summary') }}</span>
        <h1>{{ __('Administrative Summary') }}</h1>
        <p class="print-muted">{{ __('Operational overview of complaints, active investigations, evidence, and staff records.') }}</p>
    </div>
    <div class="print-meta-box">
        <div><strong>{{ __('Generated:') }}</strong> {{ now()->format('d M Y, H:i') }}</div>
        <div><strong>{{ __('Prepared by:') }}</strong> {{ auth()->user()->name }} ({{ __(auth()->user()->roleLabel()) }})</div>
    </div>
</header>

<section aria-label="{{ __('Totals') }}">
    <h2>{{ __('System Totals') }}</h2>
    <div class="print-kpi-grid">
        <div class="print-kpi">
            <div class="print-kpi-label">{{ __('Complaints') }}</div>
            <div class="print-kpi-value">{{ $totals['complaints'] }}</div>
        </div>
        <div class="print-kpi">
            <div class="print-kpi-label">{{ __('Cases') }}</div>
            <div class="print-kpi-value">{{ $totals['cases'] }}</div>
        </div>
        <div class="print-kpi">
            <div class="print-kpi-label">{{ __('Evidence Records') }}</div>
            <div class="print-kpi-value">{{ $totals['evidences'] }}</div>
        </div>
        <div class="print-kpi">
            <div class="print-kpi-label">{{ __('Staff Accounts') }}</div>
            <div class="print-kpi-value">{{ $totals['staff'] }}</div>
        </div>
        <div class="print-kpi">
            <div class="print-kpi-label">{{ __('Reports Awaiting Review') }}</div>
            <div class="print-kpi-value">{{ $pendingReports }}</div>
        </div>
    </div>
</section>

<div class="print-grid-2">
    <section class="print-panel">
        <h2>{{ __('Complaints by Status') }}</h2>
        @if($complaintStatuses->isEmpty())
            <p class="print-muted">{{ __('No complaints registered.') }}</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>{{ __('Status') }}</th><th class="text-right">{{ __('Count') }}</th></tr></thead>
                    <tbody>
                        @foreach($complaintStatuses as $status => $total)
                            <tr>
                                <td>@include('partials.status-badge', ['status' => $status, 'label' => null])</td>
                                <td class="text-right"><strong>{{ $total }}</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="print-panel">
        <h2>{{ __('Cases by Status') }}</h2>
        @if($caseStatuses->isEmpty())
            <p class="print-muted">{{ __('No cases created.') }}</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>{{ __('Status') }}</th><th class="text-right">{{ __('Count') }}</th></tr></thead>
                    <tbody>
                        @foreach($caseStatuses as $status => $total)
                            <tr>
                                <td>@include('partials.status-badge', ['status' => $status, 'label' => null])</td>
                                <td class="text-right"><strong>{{ $total }}</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>

<section class="print-panel">
    <h2>{{ __('Recent Cases') }}</h2>
    @if($recentCases->isEmpty())
        <p class="print-muted">{{ __('No cases created.') }}</p>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>{{ __('Case Number') }}</th><th>{{ __('Title') }}</th><th>{{ __('Status') }}</th><th>{{ __('Opened At') }}</th></tr>
                </thead>
                <tbody>
                    @foreach($recentCases as $case)
                        <tr>
                            <td class="nowrap"><strong>{{ $case->case_number }}</strong></td>
                            <td>{{ $case->title }}</td>
                            <td>@include('partials.status-badge', ['status' => $case->status, 'label' => null])</td>
                            <td class="nowrap">{{ $case->opened_at ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

<p class="print-footer-note">
    {{ __('This summary is generated from application data for administrative review and is not a legal document.') }}
</p>

</article>

@endsection
