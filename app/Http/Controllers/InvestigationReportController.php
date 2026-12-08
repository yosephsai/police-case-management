<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\InvestigationReport;
use App\Models\PoliceCase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class InvestigationReportController extends Controller
{
    public function store(Request $request, PoliceCase $case)
    {
        Gate::authorize('work-on-case', $case);

        $validated = $request->validate([
            'report_summary' => ['required', 'string', 'min:10'],
        ], [
            'report_summary.required' => __('Please provide a summary of the investigation findings.'),
            'report_summary.min' => __('The investigation report summary must be at least 10 characters.'),
        ]);

        $error = DB::transaction(function () use ($case, $validated) {
            // Lock the case row so two quick submissions cannot both pass the checks.
            $case = PoliceCase::lockForUpdate()->findOrFail($case->id);

            // Seeing every case is not enough: the submitter must be on the case team.
            if (! $case->assignments()->where('user_id', auth()->id())->exists()) {
                return __('Only an investigator assigned to this case can submit its report.');
            }

            if (! in_array($case->status, PoliceCase::REPORTABLE_STATUSES, true)) {
                return $case->status === 'pending_review'
                    ? __('A report for this case is already awaiting supervisory review.')
                    : __('A report cannot be submitted while the case is ":status".', ['status' => __($case->statusLabel())]);
            }

            $report = InvestigationReport::create([
                'case_id' => $case->id,
                'submitted_by' => auth()->id(),
                'report_summary' => $validated['report_summary'],
                'submitted_at' => now(),
                'review_status' => 'pending',
            ]);

            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'investigation_report.submitted',
                'table_name' => 'investigation_reports',
                'record_id' => $report->id,
                'details' => 'Investigation report submitted for case ' . $case->case_number,
            ]);

            $case->transitionTo('pending_review', 'Investigation report submitted for supervisory review.');

            return null;
        });

        if ($error) {
            return back()->withErrors(['report_summary' => $error]);
        }

        return back()->with('success', __('Investigation report submitted successfully.'));
    }

    public function review(Request $request, InvestigationReport $report)
    {
        Gate::authorize('view-case', $report->case);

        $validated = $request->validate([
            'decision' => ['required', 'in:accepted,returned'],
            'notes' => ['required_if:decision,returned', 'nullable', 'string'],
        ]);

        $error = DB::transaction(function () use ($report, $validated) {
            $report = InvestigationReport::lockForUpdate()->findOrFail($report->id);

            if ($report->review_status !== 'pending') {
                return __('This investigation report has already been reviewed.');
            }

            if ($report->submitted_by === auth()->id()) {
                return __('You cannot review a report you submitted.');
            }

            $report->update([
                'review_status' => $validated['decision'],
                'review_notes' => $validated['notes'] ?? null,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);

            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'investigation_report.reviewed',
                'table_name' => 'investigation_reports',
                'record_id' => $report->id,
                'details' => 'Investigation report review decision: ' . $validated['decision'],
            ]);

            // Accepting a report refers the case onward; it is not a legal
            // judgment, so the case is not concluded here (project.md §3.8).
            $case = $report->case;
            if ($case && $case->status === 'pending_review') {
                $nextStatus = $validated['decision'] === 'accepted'
                    ? 'submitted_to_prosecutor'
                    : 'further_investigation';

                $case->transitionTo(
                    $nextStatus,
                    $validated['notes'] ?? ('Investigation report ' . $validated['decision'] . '.')
                );
            }

            return null;
        });

        if ($error) {
            return back()->withErrors(['report' => $error]);
        }

        return back()->with('success', __('Investigation report review saved successfully.'));
    }
}
