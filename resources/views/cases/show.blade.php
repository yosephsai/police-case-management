@extends('layouts.app')

@section('title', __('Case Details'))
@section('heading', __('Cases'))

@section('content')

<div class="page-header">
    <div class="page-header-text">
        <h1>{{ __('Case :number', ['number' => $case->case_number]) }}</h1>
        <p class="page-subtitle">{{ $case->title }}</p>
    </div>
    <div class="page-actions">
        @include('partials.status-badge', [
            'status' => $case->status,
            'label' => __($statuses[$case->status] ?? ucfirst($case->status)),
        ])
        <a href="{{ route('cases.print', $case) }}" class="btn btn--outline">
            @include('partials.icon', ['name' => 'print'])
            {{ __('Print / Save PDF') }}
        </a>
        <a href="{{ route('cases.index') }}" class="btn btn--outline">{{ __('Back to Cases') }}</a>
    </div>
</div>

<div class="grid grid-2">
<section class="card">
    <div class="card-header"><span class="card-title">{{ __('Case information') }}</span></div>
    <div class="card-body">
        <div class="detail-row">
            <span class="detail-label">{{ __('Description') }}</span>
            <span class="detail-value"><span class="prose-box">{{ $case->description ?? __('No description provided.') }}</span></span>
        </div>
        <div class="detail-row">
            <span class="detail-label">{{ __('Source complaint') }}</span>
            <span class="detail-value">
                @if($case->complaint && $case->complaint->isVisibleTo(auth()->user()))
                    <a href="{{ route('complaints.show', $case->complaint) }}">{{ $case->complaint->complaint_number }}</a>
                @elseif($case->complaint)
                    {{ __('Complaint record not available') }}
                @else
                    {{ __('Not linked') }}
                @endif
            </span>
        </div>
        <div class="detail-row">
            <span class="detail-label">{{ __('Opened at') }}</span>
            <span class="detail-value">{{ $case->opened_at ?? __('Not recorded') }}</span>
        </div>
        <div class="detail-row">
            <span class="detail-label">{{ __('Lead investigator') }}</span>
            <span class="detail-value">{{ $case->leadInvestigator()?->name ?? __('Not assigned') }}</span>
        </div>
    </div>
</section>

<section class="card">
    <div class="card-header"><span class="card-title">{{ __('Case status') }}</span></div>
    <div class="card-body">
        @can('update-case-status')
            @if(count($allowedTransitions) > 0)
                <form method="POST" action="{{ route('cases.status', $case) }}"
                      data-confirm="{{ __('Update the status of this case?') }}">
                    @csrf
                    @method('PATCH')

                    <div class="form-row form-row--inline">
                        <div class="form-field">
                            <label class="form-label" for="to_status">{{ __('New status') }} <span class="required">*</span></label>
                            <select id="to_status" name="to_status" class="select" required>
                                <option value="">{{ __('Select new status') }}</option>
                                @foreach($allowedTransitions as $status)
                                    <option value="{{ $status }}">{{ __($statuses[$status]) }}</option>
                                @endforeach
                            </select>
                            @include('partials.field-error', ['field' => 'to_status'])
                        </div>
                        <div class="form-field">
                            <label class="form-label" for="status-notes">{{ __('Notes') }}</label>
                            <input id="status-notes" type="text" name="notes" class="input"
                                   placeholder="{{ __('Required for court and conclusion outcomes') }}" value="{{ old('notes') }}">
                            @include('partials.field-error', ['field' => 'notes'])
                        </div>
                        <button type="submit" class="btn btn--primary">{{ __('Update Status') }}</button>
                    </div>
                </form>
            @else
                <p class="muted">{{ __('No further status changes are permitted from the current status.') }}</p>
            @endif
        @endcan

        @if($case->statusHistories->isEmpty())
            @include('partials.empty-state', ['title' => __('No status history recorded')])
        @else
            <div class="table-wrap">
                <table class="table table--compact">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('Changed At') }}</th>
                            <th scope="col">{{ __('From') }}</th>
                            <th scope="col">{{ __('To') }}</th>
                            <th scope="col">{{ __('By') }}</th>
                            <th scope="col">{{ __('Notes') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($case->statusHistories as $history)
                            <tr>
                                <td class="nowrap">{{ $history->changed_at }}</td>
                                <td>{{ __($statuses[$history->from_status] ?? ($history->from_status ?? '—')) }}</td>
                                <td>{{ __($statuses[$history->to_status] ?? $history->to_status) }}</td>
                                <td>{{ $history->user?->name ?? __('System') }}</td>
                                <td>{{ $history->notes ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</section>
</div>

<section id="section-team" class="card">
    <div class="card-header">
        <span class="card-title">{{ __('Assigned investigators') }} <span class="card-count">{{ $case->assignments->count() }}</span></span>
    </div>
    <div class="card-body">
        @if($case->assignments->isEmpty())
            @include('partials.empty-state', ['title' => __('No investigators assigned yet')])
        @else
            <div class="table-wrap mb-3">
                <table class="table table--compact">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('Investigator') }}</th>
                            <th scope="col">{{ __('Role') }}</th>
                            <th scope="col">{{ __('Assigned At') }}</th>
                            @can('assign-cases')
                                <th scope="col" class="text-right">{{ __('Action') }}</th>
                            @endcan
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($case->assignments as $assignment)
                            <tr>
                                <td>{{ $assignment->user?->name ?? __('Unknown') }}</td>
                                <td>{{ __(ucfirst($assignment->role)) }}</td>
                                <td class="nowrap">{{ $assignment->assigned_at }}</td>
                                @can('assign-cases')
                                    <td class="text-right">
                                        <form method="POST"
                                              action="{{ route('case-assignments.destroy', [$case, $assignment]) }}"
                                              data-confirm="Unassign {{ $assignment->user?->name ?? 'this officer' }} from case {{ $case->case_number }}? This action will be recorded in the audit log."
                                              data-confirm-title="{{ __('Unassign Officer') }}"
                                              data-confirm-ok="{{ __('Unassign') }}"
                                              data-confirm-variant="danger">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn--danger btn--sm">{{ __('Unassign Officer') }}</button>
                                        </form>
                                    </td>
                                @endcan
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @can('assign-cases')
            <form method="POST" action="{{ route('case-assignments.store', $case) }}">
                @csrf
                <div class="form-row form-row--inline">
                        <div class="form-field">
                            <label class="form-label" for="assign-user">{{ __('Staff member') }} <span class="required">*</span></label>
                            <select id="assign-user" name="user_id" class="select" data-assign-user required>
                                <option value="">{{ __('Select lead detective or investigator') }}</option>
                                @foreach($investigators as $investigator)
                                    @php
                                        $assignmentRole = $investigator->caseAssignmentRole();
                                        $assignmentRoleLabel = $assignmentRole === 'lead' ? 'Lead Investigator' : 'Investigator';
                                    @endphp
                                    <option value="{{ $investigator->id }}"
                                            data-assignment-role="{{ $assignmentRole }}"
                                            data-assignment-role-label="{{ __($assignmentRoleLabel) }}"
                                            @selected((string) old('user_id') === (string) $investigator->id)>
                                        {{ $investigator->name }} ({{ __($investigator->roleLabel()) }})
                                    </option>
                                @endforeach
                            </select>
                            @include('partials.field-error', ['field' => 'user_id'])
                        </div>
                        <div class="form-field">
                            <label class="form-label" for="assign-role-display">{{ __('Assignment role') }}</label>
                            <input id="assign-role-display" type="text" class="input"
                                   value="" placeholder="{{ __('Picked automatically from staff role') }}"
                                   data-assign-role-display readonly>
                            <input id="assign-role" type="hidden" name="role" value="{{ old('role') }}" data-assign-role-input>
                            @include('partials.field-error', ['field' => 'role'])
                        </div>
                    <button type="submit" class="btn btn--primary">{{ __('Assign') }}</button>
                </div>
            </form>
        @endcan
    </div>
</section>

<section id="section-activities" class="card">
    <div class="card-header">
        <span class="card-title">{{ __('Investigation activities') }} <span class="card-count">{{ $case->activities->count() }}</span></span>
    </div>
    <div class="card-body">
        @if($case->activities->isEmpty())
            @include('partials.empty-state', ['title' => __('No investigation activities recorded')])
        @else
            <div class="table-wrap mb-3">
                <table class="table table--compact">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('Date') }}</th>
                            <th scope="col">{{ __('Type') }}</th>
                            <th scope="col">{{ __('Description') }}</th>
                            <th scope="col">{{ __('Recorded By') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($case->activities->sortByDesc('activity_date') as $activity)
                            <tr>
                                <td class="nowrap">{{ $activity->activity_date }}</td>
                                <td>{{ $activity->activity_type }}</td>
                                <td>{{ $activity->description }}</td>
                                <td>{{ $activity->user?->name ?? __('Unknown') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @can('record-activities')
            <form method="POST" action="{{ route('investigation-activities.store', $case) }}">
                @csrf
                <div class="form-row">
                    <div class="form-field">
                        <label class="form-label" for="activity_type">{{ __('Activity type') }} <span class="required">*</span></label>
                        <input id="activity_type" type="text" name="activity_type" class="input"
                               placeholder="{{ __('Interview, scene visit, etc.') }}" value="{{ old('activity_type') }}" required>
                        @include('partials.field-error', ['field' => 'activity_type'])
                    </div>
                    <div class="form-field">
                        <label class="form-label" for="activity_date">{{ __('Activity date') }} <span class="required">*</span></label>
                        <input id="activity_date" type="datetime-local" name="activity_date" class="input"
                               max="{{ now()->format('Y-m-d\TH:i') }}"
                               value="{{ old('activity_date', now()->format('Y-m-d\TH:i')) }}" required>
                        @include('partials.field-error', ['field' => 'activity_date'])
                    </div>
                </div>
                <div class="form-field">
                    <label class="form-label" for="activity-description">{{ __('Description') }} <span class="required">*</span></label>
                    <textarea id="activity-description" name="description" class="textarea" rows="2"
                              required>{{ old('description') }}</textarea>
                    @include('partials.field-error', ['field' => 'description'])
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn--primary">{{ __('Record Activity') }}</button>
                </div>
            </form>
        @endcan
    </div>
</section>

<section id="section-evidence" class="card">
    <div class="card-header">
        <span class="card-title">{{ __('Evidence') }} <span class="card-count">{{ $case->evidences->count() }}</span></span>
    </div>
    <div class="card-body">
        @forelse($case->evidences as $evidence)
            @php
                $ext = $evidence->attachment_path ? strtolower(pathinfo($evidence->attachment_path, PATHINFO_EXTENSION)) : '';
                $isImageAttachment = in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
                $isPdfAttachment = $ext === 'pdf';
            @endphp
            <div class="evidence-item">
                <div class="evidence-item-header">
                    <div>
                        <strong>{{ $evidence->evidence_number }}</strong>
                        <span class="badge badge--neutral">{{ $evidence->evidence_type }}</span>
                    </div>
                    <span class="muted">{{ __('Collected :date', ['date' => $evidence->collected_at]) }}</span>
                </div>
                <div class="evidence-item-body">
                    <p>{{ $evidence->description }}</p>
                    <div class="evidence-meta-grid">
                        <span><strong>{{ __('Storage:') }}</strong> {{ $evidence->storage_location ?? __('Not recorded') }}</span>
                        <span><strong>{{ __('Recorded by:') }}</strong> {{ $evidence->user?->name ?? __('Unknown') }}</span>
                        @if($evidence->attachment_path && ! $isImageAttachment && ! $isPdfAttachment)
                            <a href="{{ route('evidences.attachment', $evidence) }}" class="btn btn--outline btn--sm">
                                @include('partials.icon', ['name' => 'download'])
                                {{ __('Download attachment') }}
                            </a>
                        @endif
                    </div>

                    @if($evidence->attachment_path && $isImageAttachment)
                        <div class="evidence-preview">
                            <a href="{{ route('evidences.attachment', ['evidence' => $evidence, 'inline' => 1]) }}"
                               target="_blank" rel="noopener" title="{{ __('Open full-size image') }}">
                                <img src="{{ route('evidences.attachment', ['evidence' => $evidence, 'inline' => 1]) }}"
                                     alt="Attachment for {{ $evidence->evidence_number }}"
                                     class="evidence-preview-img">
                            </a>
                            <div>
                                <div><strong>{{ __('Image attachment') }}</strong> ({{ strtoupper($ext) }})</div>
                                <div class="row-actions mt-2">
                                    <a href="{{ route('evidences.attachment', ['evidence' => $evidence, 'inline' => 1]) }}"
                                       target="_blank" rel="noopener" class="btn btn--outline btn--sm">
                                        @include('partials.icon', ['name' => 'view'])
                                        {{ __('View Full Size') }}
                                    </a>
                                    <a href="{{ route('evidences.attachment', $evidence) }}" class="btn btn--outline btn--sm">
                                        @include('partials.icon', ['name' => 'download'])
                                        {{ __('Download attachment') }}
                                    </a>
                                </div>
                            </div>
                        </div>
                    @elseif($evidence->attachment_path && $isPdfAttachment)
                        <div class="evidence-preview evidence-preview--pdf">
                            <div class="evidence-preview-pdf-header">
                                <strong>{{ __('PDF document preview') }}</strong>
                                <div class="row-actions">
                                    <button type="button"
                                            class="btn btn--outline btn--sm"
                                            data-toggle-preview="pdf-preview-{{ $evidence->id }}"
                                            aria-controls="pdf-preview-{{ $evidence->id }}"
                                            aria-expanded="true">
                                        {{ __('Hide Preview') }}
                                    </button>
                                    <a href="{{ route('evidences.attachment', ['evidence' => $evidence, 'inline' => 1]) }}"
                                       target="_blank" rel="noopener" class="btn btn--outline btn--sm">
                                        @include('partials.icon', ['name' => 'view'])
                                        {{ __('Open Full View') }}
                                    </a>
                                    <a href="{{ route('evidences.attachment', $evidence) }}" class="btn btn--outline btn--sm">
                                        @include('partials.icon', ['name' => 'download'])
                                        {{ __('Download PDF') }}
                                    </a>
                                </div>
                            </div>
                            <iframe id="pdf-preview-{{ $evidence->id }}"
                                    src="{{ route('evidences.attachment', ['evidence' => $evidence, 'inline' => 1]) }}"
                                    title="PDF preview for {{ $evidence->evidence_number }}"
                                    class="evidence-preview-pdf"></iframe>
                        </div>
                    @endif

                    @if($evidence->histories->isEmpty())
                        <p class="muted">{{ __('No handling history recorded.') }}</p>
                    @else
                        <div class="table-wrap">
                            <table class="table table--compact">
                                <thead>
                                    <tr>
                                        <th scope="col">{{ __('Handled At') }}</th>
                                        <th scope="col">{{ __('Action') }}</th>
                                        <th scope="col">{{ __('Notes') }}</th>
                                        <th scope="col">{{ __('By') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($evidence->histories->sortByDesc('handled_at') as $history)
                                        <tr>
                                            <td class="nowrap">{{ $history->handled_at }}</td>
                                            <td>{{ $history->action }}</td>
                                            <td>{{ $history->notes ?? '—' }}</td>
                                            <td>{{ $history->user?->name ?? __('Unknown') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif

                    @can('handle-evidence')
                        <form method="POST" action="{{ route('evidence-histories.store', $evidence) }}">
                            @csrf
                            <div class="form-row form-row--inline">
                                <div class="form-field">
                                    <label class="form-label" for="handling-action-{{ $evidence->id }}">{{ __('Action') }} <span class="required">*</span></label>
                                    <input id="handling-action-{{ $evidence->id }}" type="text" name="action" class="input"
                                           placeholder="{{ __('Transfer, review, etc.') }}" required>
                                    @include('partials.field-error', ['field' => 'action'])
                                </div>
                                <div class="form-field">
                                    <label class="form-label" for="handled-at-{{ $evidence->id }}">{{ __('Handled at') }} <span class="required">*</span></label>
                                    <input id="handled-at-{{ $evidence->id }}" type="datetime-local" name="handled_at" class="input"
                                           max="{{ now()->format('Y-m-d\TH:i') }}"
                                           value="{{ now()->format('Y-m-d\TH:i') }}" required>
                                    @include('partials.field-error', ['field' => 'handled_at'])
                                </div>
                                <div class="form-field">
                                    <label class="form-label" for="handling-notes-{{ $evidence->id }}">{{ __('Notes') }}</label>
                                    <input id="handling-notes-{{ $evidence->id }}" type="text" name="notes" class="input"
                                           placeholder="{{ __('Optional notes') }}">
                                    @include('partials.field-error', ['field' => 'notes'])
                                </div>
                                <button type="submit" class="btn btn--outline btn--sm">{{ __('Record Handling') }}</button>
                            </div>
                        </form>
                    @endcan
                </div>
            </div>
        @empty
            @include('partials.empty-state', ['title' => __('No evidence recorded for this case')])
        @endforelse

        @can('add-evidence')
            @php
                $uploadIni = trim((string) ini_get('upload_max_filesize'));
                $uploadUnit = strtolower(substr($uploadIni, -1));
                $uploadNum = (int) $uploadIni;
                $serverMaxBytes = match ($uploadUnit) {
                    'g' => $uploadNum * 1024 * 1024 * 1024,
                    'm' => $uploadNum * 1024 * 1024,
                    'k' => $uploadNum * 1024,
                    default => $uploadNum > 0 ? $uploadNum : 2 * 1024 * 1024,
                };
                $effectiveMaxBytes = min($serverMaxBytes, 10 * 1024 * 1024);
                $effectiveMaxMb = rtrim(rtrim(number_format($effectiveMaxBytes / (1024 * 1024), 1), '0'), '.');
            @endphp
            <div class="evidence-composer">
                <div class="evidence-composer-header">
                    <h3>{{ __('Add New Evidence') }}</h3>
                    <p class="form-help">{{ __('Log physical items, documents, or photographs into the case chain of custody.') }}</p>
                </div>
                <form method="POST" action="{{ route('evidences.store', $case) }}" enctype="multipart/form-data">
                    @csrf
                    <div class="form-row">
                        <div class="form-field">
                            <label class="form-label" for="evidence_number">{{ __('Evidence number') }} <span class="required">*</span></label>
                            <input id="evidence_number" type="text" name="evidence_number" class="input"
                                   value="{{ old('evidence_number', 'EVD-' . now()->format('Ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(4))) }}"
                                   placeholder="{{ __('e.g. EVD-20261125-001') }}" required>
                            @include('partials.field-error', ['field' => 'evidence_number'])
                        </div>
                        <div class="form-field">
                            <label class="form-label" for="evidence_type">{{ __('Evidence type') }} <span class="required">*</span></label>
                            <input id="evidence_type" type="text" name="evidence_type" class="input"
                                   list="evidence-types"
                                   value="{{ old('evidence_type') }}"
                                   placeholder="{{ __('Photograph, Document, Physical Item…') }}" required>
                            <datalist id="evidence-types">
                                <option value="Photograph"></option>
                                <option value="Document"></option>
                                <option value="Digital File"></option>
                                <option value="Physical Item"></option>
                                <option value="CCTV Footage"></option>
                                <option value="Forensic Sample"></option>
                            </datalist>
                            @include('partials.field-error', ['field' => 'evidence_type'])
                        </div>
                        <div class="form-field">
                            <label class="form-label" for="storage_location">{{ __('Storage location') }}</label>
                            <input id="storage_location" type="text" name="storage_location" class="input"
                                   value="{{ old('storage_location') }}"
                                   placeholder="{{ __('e.g. Evidence Locker B-12') }}">
                            @include('partials.field-error', ['field' => 'storage_location'])
                        </div>
                        <div class="form-field">
                            <label class="form-label" for="collected_at">{{ __('Collected at') }} <span class="required">*</span></label>
                            <input id="collected_at" type="date" name="collected_at" class="input"
                                   max="{{ now()->toDateString() }}"
                                   value="{{ old('collected_at', now()->toDateString()) }}" required>
                            @include('partials.field-error', ['field' => 'collected_at'])
                        </div>
                    </div>
                    <div class="form-field">
                        <label class="form-label" for="evidence-description">{{ __('Description') }} <span class="required">*</span></label>
                        <textarea id="evidence-description" name="description" class="textarea" rows="3"
                                  placeholder="{{ __('Describe the item, condition, and where/how it was found.') }}"
                                  required>{{ old('description') }}</textarea>
                        @include('partials.field-error', ['field' => 'description'])
                    </div>
                    <div class="form-field">
                        <label class="form-label" for="attachment">{{ __('Image or Document Attachment') }}</label>
                        <div class="file-dropzone" data-file-dropzone data-max-bytes="{{ $effectiveMaxBytes }}">
                            <input id="attachment" type="file" name="attachment" class="file-input"
                                   accept=".pdf,.jpg,.jpeg,.png,.webp,.gif,.doc,.docx,.txt">
                            <img class="file-dropzone-preview" data-file-preview alt="{{ __('Selected image preview') }}" hidden>
                            <span class="file-dropzone-meta" data-file-meta
                                  data-default-text="{{ __('Optional: JPG, PNG, WEBP, GIF, PDF, DOC, DOCX, or TXT (up to :size MB).', ['size' => $effectiveMaxMb]) }}">
                                {{ __('Optional: JPG, PNG, WEBP, GIF, PDF, DOC, DOCX, or TXT (up to :size MB).', ['size' => $effectiveMaxMb]) }}
                            </span>
                        </div>
                        @include('partials.field-error', ['field' => 'attachment'])
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn--primary">
                            @include('partials.icon', ['name' => 'plus'])
                            {{ __('Add Evidence') }}
                        </button>
                    </div>
                </form>
            </div>
        @endcan
    </div>
</section>

<section id="section-people" class="card">
    <div class="card-header">
        <span class="card-title">{{ __('Victims, suspects and witnesses') }} <span class="card-count">{{ $case->people->count() }}</span></span>
    </div>
    <div class="card-body">
        @if($case->people->isEmpty())
            @include('partials.empty-state', ['title' => __('No people associated with this case yet')])
        @else
            <div class="table-wrap mb-3">
                <table class="table table--compact">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('Name') }}</th>
                            <th scope="col">{{ __('Role') }}</th>
                            <th scope="col">{{ __('Phone') }}</th>
                            <th scope="col">{{ __('Notes') }}</th>
                        </tr>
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
            </div>
        @endif

        @can('manage-people')
            <form method="POST" action="{{ route('case-people.store', $case) }}">
                @csrf
                <div class="form-row form-row--inline">
                    <div class="form-field">
                        <label class="form-label" for="person-name">{{ __('Full name') }} <span class="required">*</span></label>
                        <input id="person-name" type="text" name="full_name" class="input" placeholder="{{ __('Full name') }}" required>
                        @include('partials.field-error', ['field' => 'full_name'])
                    </div>
                    <div class="form-field">
                        <label class="form-label" for="person-role">{{ __('Role') }} <span class="required">*</span></label>
                        <select id="person-role" name="role" class="select" required>
                            <option value="">{{ __('Select role') }}</option>
                            <option value="victim">{{ __('Victim') }}</option>
                            <option value="suspect">{{ __('Suspect') }}</option>
                            <option value="witness">{{ __('Witness') }}</option>
                            <option value="other">{{ __('Other') }}</option>
                        </select>
                        @include('partials.field-error', ['field' => 'role'])
                    </div>
                    <div class="form-field">
                        <label class="form-label" for="person-phone">{{ __('Phone') }}</label>
                        <input id="person-phone" type="text" name="phone" class="input" placeholder="{{ __('Optional phone') }}">
                        @include('partials.field-error', ['field' => 'phone'])
                    </div>
                    <div class="form-field">
                        <label class="form-label" for="person-notes">{{ __('Notes') }}</label>
                        <input id="person-notes" type="text" name="notes" class="input" placeholder="{{ __('Statement or address') }}">
                        @include('partials.field-error', ['field' => 'notes'])
                    </div>
                    <button type="submit" class="btn btn--primary">{{ __('Add Person') }}</button>
                </div>
            </form>
        @endcan
    </div>
</section>

<section id="section-reports" class="card">
    <div class="card-header">
        <span class="card-title">{{ __('Investigation reports') }} <span class="card-count">{{ $case->reports->count() }}</span></span>
    </div>
    <div class="card-body">
        @if($case->reports->isEmpty())
            @include('partials.empty-state', ['title' => __('No investigation reports submitted')])
        @else
            <div class="table-wrap mb-3">
                <table class="table table--compact">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('Submitted At') }}</th>
                            <th scope="col">{{ __('Submitted By') }}</th>
                            <th scope="col">{{ __('Report Summary') }}</th>
                            <th scope="col">{{ __('Status') }}</th>
                            <th scope="col">{{ __('Review Notes') }}</th>
                            <th scope="col">{{ __('Reviewed By') }}</th>
                            <th scope="col">{{ __('Review') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($case->reports as $report)
                            <tr>
                                <td class="nowrap">{{ $report->submitted_at }}</td>
                                <td>{{ $report->submittedBy?->name ?? __('Unknown') }}</td>
                                <td>{{ $report->report_summary ?: '—' }}</td>
                                <td>@include('partials.status-badge', ['status' => $report->review_status, 'label' => null])</td>
                                <td>{{ $report->review_notes ?? '—' }}</td>
                                <td>{{ $report->reviewedBy?->name ?? '—' }}</td>
                                <td>
                                    @can('review-report')
                                        @if($report->review_status === 'pending')
                                            <form method="POST"
                                                  action="{{ route('investigation-reports.review', $report) }}"
                                                  data-confirm="{{ __('Record this supervisory review decision?') }}"
                                                  data-confirm-title="{{ __('Confirm Report Review') }}"
                                                  data-confirm-select="#decision-{{ $report->id }}"
                                                  data-confirm-accepted="{{ __('Accept this investigation report? The case will be marked as submitted to the prosecutor.') }}"
                                                  data-confirm-returned="{{ __('Return this investigation report for further investigation?') }}">
                                                @csrf
                                                <div class="form-inline-group">
                                                    <label class="sr-only" for="decision-{{ $report->id }}">{{ __('Decision') }}</label>
                                                    <select id="decision-{{ $report->id }}" name="decision" class="select" required>
                                                        <option value="">{{ __('Decision') }}</option>
                                                        <option value="accepted">{{ __('Accept') }}</option>
                                                        <option value="returned">{{ __('Return') }}</option>
                                                    </select>
                                                    @include('partials.field-error', ['field' => 'decision'])
                                                    <label class="sr-only" for="review-notes-{{ $report->id }}">{{ __('Notes') }}</label>
                                                    <input id="review-notes-{{ $report->id }}" type="text" name="notes" class="input" placeholder="{{ __('Notes') }}">
                                                    @include('partials.field-error', ['field' => 'notes'])
                                                    <button type="submit" class="btn btn--outline btn--sm">{{ __('Save') }}</button>
                                                </div>
                                            </form>
                                        @else
                                            <span class="muted">{{ __('Reviewed') }}</span>
                                        @endif
                                    @else
                                        <span class="muted">—</span>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @can('submit-report')
            <div class="section">
                <h2 class="section-title">{{ __('Submit investigation report') }}</h2>
                @if(! $case->assignments->contains('user_id', auth()->id()))
                    <p class="note">{{ __('Only an investigator assigned to this case can submit its report.') }}</p>
                @elseif($case->status === 'pending_review')
                    <p class="note">{{ __('A report for this case is already awaiting supervisory review.') }}</p>
                @elseif(! in_array($case->status, \App\Models\PoliceCase::REPORTABLE_STATUSES, true))
                    <p class="note">{{ __('Reports cannot be submitted while the case is ":status".', ['status' => __($case->statusLabel())]) }}</p>
                @else
                    <form method="POST" action="{{ route('investigation-reports.store', $case) }}">
                        @csrf
                        <div class="form-field">
                            <label class="form-label" for="report_summary">{{ __('Report summary') }} <span class="required">*</span></label>
                            <textarea id="report_summary" name="report_summary" class="textarea" rows="3"
                                      placeholder="{{ __('Summary of the investigation findings for supervisory review (minimum 10 characters)') }}"
                                      required>{{ old('report_summary') }}</textarea>
                            <span class="form-help">{{ __('Submitting this report moves the case to Pending Review for supervisory decision.') }}</span>
                            @include('partials.field-error', ['field' => 'report_summary'])
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn btn--primary">{{ __('Submit Investigation Report') }}</button>
                        </div>
                    </form>
                @endif
            </div>
        @else
            <p class="note">{{ __('Only an assigned Lead Detective can submit an investigation report for supervisory review.') }}</p>
        @endcan
    </div>
</section>

@endsection
