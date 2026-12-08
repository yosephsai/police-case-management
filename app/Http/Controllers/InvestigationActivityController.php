<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\InvestigationActivity;
use App\Models\PoliceCase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class InvestigationActivityController extends Controller
{
    public function store(Request $request, PoliceCase $case)
    {
        Gate::authorize('work-on-case', $case);

        if ($case->isConcluded()) {
            return back()->withErrors([
                'activity_type' => __('This case is concluded; no further activities can be recorded.'),
            ]);
        }

        $validated = $request->validate([
            'activity_type' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'activity_date' => ['required', 'date', 'before_or_equal:now'],
        ], [
            'activity_date.before_or_equal' => __('The activity date cannot be in the future.'),
        ]);

        DB::transaction(function () use ($case, $validated) {
            $activity = InvestigationActivity::create([
                'case_id' => $case->id,
                'user_id' => auth()->id(),
                'activity_type' => $validated['activity_type'],
                'description' => $validated['description'],
                'activity_date' => $validated['activity_date'],
            ]);

            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'investigation_activity.created',
                'table_name' => 'investigation_activities',
                'record_id' => $activity->id,
                'details' => 'Investigation activity recorded for case ' . $case->case_number,
            ]);

            if (in_array($case->status, ['assigned', 'further_investigation'], true)) {
                $case->transitionTo('under_investigation', 'Investigation activity recorded.');
            }
        });

        return back()->with('success', __('Investigation activity recorded successfully.'));
    }
}
