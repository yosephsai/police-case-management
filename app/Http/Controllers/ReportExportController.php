<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Complaint;
use App\Models\Evidence;
use App\Models\InvestigationReport;
use App\Models\PoliceCase;
use App\Models\User;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportController extends Controller
{
    public function complaints(): StreamedResponse
    {
        $this->recordAudit('reports.complaints_exported', 'Complaints report exported as CSV.');

        $user = auth()->user();

        return response()->streamDownload(function () use ($user) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'Complaint Number',
                'Complainant',
                'Phone',
                'Location',
                'Incident Date',
                'Status',
                'Created At',
            ]);

            Complaint::query()->visibleTo($user)->orderBy('id')->chunk(500, function ($complaints) use ($handle) {
                foreach ($complaints as $complaint) {
                    fputcsv($handle, [
                        $complaint->complaint_number,
                        $complaint->complainant_name,
                        $complaint->complainant_phone,
                        $complaint->incident_location,
                        $complaint->incident_date,
                        $complaint->status,
                        $complaint->created_at,
                    ]);
                }
            });

            fclose($handle);
        }, 'complaints-' . now()->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv']);
    }

    public function cases(): StreamedResponse
    {
        $this->recordAudit('reports.cases_exported', 'Cases report exported as CSV.');

        $user = auth()->user();

        return response()->streamDownload(function () use ($user) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'Case Number',
                'Title',
                'Status',
                'Source Complaint',
                'Lead Investigator',
                'Opened At',
                'Created At',
            ]);

            PoliceCase::query()
                ->visibleTo($user)
                ->with(['complaint', 'assignments.user'])
                ->orderBy('id')
                ->chunk(500, function ($cases) use ($handle) {
                    foreach ($cases as $case) {
                        $lead = $case->assignments->firstWhere('role', 'lead');

                        fputcsv($handle, [
                            $case->case_number,
                            $case->title,
                            $case->status,
                            $case->complaint?->complaint_number,
                            $lead?->user?->name,
                            $case->opened_at,
                            $case->created_at,
                        ]);
                    }
                });

            fclose($handle);
        }, 'cases-' . now()->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv']);
    }

    public function summary()
    {
        $this->recordAudit('reports.summary_viewed', 'Printable administrative summary viewed.');

        // Exports and summaries follow the same record visibility as the lists
        // (D-015), so a delegated view-reports capability cannot leak records.
        $user = auth()->user();
        $complaints = fn () => Complaint::query()->visibleTo($user);
        $cases = fn () => PoliceCase::query()->visibleTo($user);

        return view('reports.summary', [
            'complaintStatuses' => $complaints()
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status'),
            'caseStatuses' => $cases()
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status'),
            'totals' => [
                'complaints' => $complaints()->count(),
                'cases' => $cases()->count(),
                'evidences' => Evidence::whereIn('case_id', $cases()->select('id'))->count(),
                'staff' => User::count(),
            ],
            'pendingReports' => InvestigationReport::where('review_status', 'pending')
                ->whereIn('case_id', $cases()->select('id'))
                ->count(),
            'recentCases' => $cases()->with('complaint')->latest()->limit(10)->get(),
        ]);
    }

    private function recordAudit(string $action, string $details): void
    {
        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'table_name' => null,
            'record_id' => null,
            'details' => $details,
        ]);
    }
}
