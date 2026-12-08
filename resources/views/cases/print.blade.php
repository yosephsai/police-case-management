@extends('layouts.app')

@section('title', 'Case ' . $case->case_number)
@section('heading', __('Cases'))

@section('content')

@include('partials.print-bar')

<article class="print-document">

<h1>{{ __('Case :number', ['number' => $case->case_number]) }}</h1>
<p class="print-muted">{{ $case->title }}</p>
<p><strong>{{ __('Status:') }}</strong> {{ __($statuses[$case->status] ?? ucfirst($case->status)) }}</p>

<section>
    <h2>{{ __('Case Information') }}</h2>
    <table>
        <tr>
            <th style="width: 25%">{{ __('Source Complaint') }}</th>
            <td>{{ $case->complaint?->complaint_number ?? __('Not linked') }}</td>
        </tr>
        <tr>
            <th>{{ __('Opened At') }}</th>
            <td>{{ $case->opened_at ?? __('Not recorded') }}</td>
        </tr>
        <tr>
            <th>{{ __('Lead Investigator') }}</th>
            <td>{{ $case->leadInvestigator()?->name ?? __('Not assigned') }}</td>
        </tr>
        <tr>
            <th>{{ __('Description') }}</th>
            <td>{{ $case->description ?? __('No description provided.') }}</td>
        </tr>
    </table>
</section>

<section>
    <h2>{{ __('Status History') }}</h2>
    @if($case->statusHistories->isEmpty())
        <p class="print-muted">{{ __('No status history recorded.') }}</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>{{ __('Changed At') }}</th>
                    <th>{{ __('From') }}</th>
                    <th>{{ __('To') }}</th>
                    <th>{{ __('By') }}</th>
                    <th>{{ __('Notes') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($case->statusHistories as $history)
                    <tr>
                        <td>{{ $history->changed_at }}</td>
                        <td>{{ __($statuses[$history->from_status] ?? ($history->from_status ?? '—')) }}</td>
                        <td>{{ __($statuses[$history->to_status] ?? $history->to_status) }}</td>
                        <td>{{ $history->user?->name ?? __('System') }}</td>
                        <td>{{ $history->notes ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</section>

<section>
    <h2>{{ __('Assigned Investigators') }}</h2>
    @if($case->assignments->isEmpty())
        <p class="print-muted">{{ __('No investigators assigned.') }}</p>
    @else
        <table>
            <thead>
                <tr><th>{{ __('Investigator') }}</th><th>{{ __('Role') }}</th><th>{{ __('Assigned At') }}</th></tr>
            </thead>
            <tbody>
                @foreach($case->assignments as $assignment)
                    <tr>
                        <td>{{ $assignment->user?->name ?? __('Unknown') }}</td>
                        <td>{{ __(ucfirst($assignment->role)) }}</td>
                        <td>{{ $assignment->assigned_at }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</section>

<section>
    <h2>{{ __('Investigation Activities') }}</h2>
    @if($case->activities->isEmpty())
        <p class="print-muted">{{ __('No activities recorded.') }}</p>
    @else
        <table>
            <thead>
                <tr><th>{{ __('Date') }}</th><th>{{ __('Type') }}</th><th>{{ __('Description') }}</th><th>{{ __('Recorded By') }}</th></tr>
            </thead>
            <tbody>
                @foreach($case->activities->sortByDesc('activity_date') as $activity)
                    <tr>
                        <td>{{ $activity->activity_date }}</td>
                        <td>{{ $activity->activity_type }}</td>
                        <td>{{ $activity->description }}</td>
                        <td>{{ $activity->user?->name ?? __('Unknown') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</section>

<section>
    <h2>{{ __('Evidence') }}</h2>
    @if($case->evidences->isEmpty())
        <p class="print-muted">{{ __('No evidence recorded.') }}</p>
    @else
        <table>
            <thead>
                <tr><th>{{ __('Number') }}</th><th>{{ __('Type') }}</th><th>{{ __('Description') }}</th><th>{{ __('Storage') }}</th><th>{{ __('Collected') }}</th></tr>
            </thead>
            <tbody>
                @foreach($case->evidences as $evidence)
                    <tr>
                        <td>{{ $evidence->evidence_number }}</td>
                        <td>{{ $evidence->evidence_type }}</td>
                        <td>{{ $evidence->description }}</td>
                        <td>{{ $evidence->storage_location ?? '—' }}</td>
                        <td>{{ $evidence->collected_at }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</section>

<section>
    <h2>{{ __('Evidence Handling History') }}</h2>
    @php
        $handling = [];

        foreach ($case->evidences as $evidence) {
            foreach ($evidence->histories as $history) {
                $handling[] = [
                    'evidence' => $evidence->evidence_number,
                    'handled_at' => $history->handled_at,
                    'action' => $history->action,
                    'notes' => $history->notes,
                    'user' => $history->user?->name ?? __('Unknown'),
                ];
            }
        }

        $handling = collect($handling)->sortByDesc('handled_at');
    @endphp

    @if($handling->isEmpty())
        <p class="print-muted">{{ __('No evidence handling history recorded.') }}</p>
    @else
        <table>
            <thead>
                <tr><th>{{ __('Evidence') }}</th><th>{{ __('Handled At') }}</th><th>{{ __('Action') }}</th><th>{{ __('Notes') }}</th><th>{{ __('By') }}</th></tr>
            </thead>
            <tbody>
                @foreach($handling as $entry)
                    <tr>
                        <td>{{ $entry['evidence'] }}</td>
                        <td>{{ $entry['handled_at'] }}</td>
                        <td>{{ $entry['action'] }}</td>
                        <td>{{ $entry['notes'] ?? '—' }}</td>
                        <td>{{ $entry['user'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</section>

<section>
    <h2>{{ __('Victims, Suspects and Witnesses') }}</h2>
    @if($case->people->isEmpty())
        <p class="print-muted">{{ __('No people associated.') }}</p>
    @else
        <table>
            <thead>
                <tr><th>{{ __('Name') }}</th><th>{{ __('Role') }}</th><th>{{ __('Phone') }}</th><th>{{ __('Notes') }}</th></tr>
            </thead>
            <tbody>
                @foreach($case->people as $person)
                    <tr>
                        <td>{{ $person->full_name }}</td>
                        <td>{{ __(ucfirst($person->role)) }}</td>
                        <td>{{ $person->phone ?? '—' }}</td>
                        <td>{{ $person->notes ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</section>

<section>
    <h2>{{ __('Investigation Reports') }}</h2>
    @if($case->reports->isEmpty())
        <p class="print-muted">{{ __('No investigation reports submitted.') }}</p>
    @else
        <table>
            <thead>
                <tr><th>{{ __('Submitted At') }}</th><th>{{ __('Submitted By') }}</th><th>{{ __('Status') }}</th><th>{{ __('Review Notes') }}</th><th>{{ __('Reviewed By') }}</th></tr>
            </thead>
            <tbody>
                @foreach($case->reports as $report)
                    <tr>
                        <td>{{ $report->submitted_at }}</td>
                        <td>{{ $report->submittedBy?->name ?? __('Unknown') }}</td>
                        <td>{{ __(ucfirst($report->review_status)) }}</td>
                        <td>{{ $report->review_notes ?? '—' }}</td>
                        <td>{{ $report->reviewedBy?->name ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</section>

<p class="print-muted">
    {{ __('Generated :date', ['date' => now()->format('d M Y, H:i')]) }} · {{ __('This document records application data and is not a legal judgment.') }}
</p>

</article>

@endsection
