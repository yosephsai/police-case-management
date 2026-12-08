<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CaseAssignment;
use App\Models\PoliceCase;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CaseAssignmentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    public function store(Request $request, PoliceCase $case)
    {
        Gate::authorize('view-case', $case);

        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
        ]);

        $assignee = User::find($validated['user_id']);
        $assignmentRole = $assignee?->caseAssignmentRole();

        if (! $assignee || ! $assignee->is_active || $assignmentRole === null) {
            return back()->withErrors([
                'user_id' => 'Only active lead detectives or assistant investigators can be assigned to a case.',
            ]);
        }

        $error = DB::transaction(function () use ($case, $assignee, $assignmentRole) {
            // Lock the case so two supervisors cannot both add a lead at once.
            $case = PoliceCase::lockForUpdate()->findOrFail($case->id);

            if ($case->isConcluded()) {
                return ['user_id', 'This case is concluded; the team can no longer change.'];
            }

            if ($case->assignments()->where('user_id', $assignee->id)->exists()) {
                return ['user_id', 'This investigator has already been assigned to this case.'];
            }

            if ($assignmentRole === 'lead' && $case->hasLead()) {
                return ['role', 'This case already has a lead investigator.'];
            }

            $assignment = CaseAssignment::create([
                'case_id' => $case->id,
                'user_id' => $assignee->id,
                'role' => $assignmentRole,
                'assigned_at' => now()->toDateString(),
            ]);

            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'case_assignment.created',
                'table_name' => 'case_assignments',
                'record_id' => $assignment->id,
                'details' => $assignee->name . ' assigned as ' . $assignmentRole . ' to case ' . $case->case_number,
            ]);

            if ($assignmentRole === 'lead' && $case->status === 'awaiting_assignment') {
                $case->transitionTo('assigned', 'Lead investigator ' . $assignee->name . ' assigned.');
            }

            return null;
        });

        if ($error) {
            return back()->withErrors([$error[0] => $error[1]]);
        }

        return back()->with('success', 'Investigator assigned to case successfully.');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(PoliceCase $case, CaseAssignment $assignment)
    {
        Gate::authorize('view-case', $case);

        abort_unless($assignment->case_id === $case->id, 404);

        if ($case->isConcluded()) {
            return back()->withErrors([
                'user_id' => 'This case is concluded; the team can no longer change.',
            ]);
        }

        if ($assignment->role === 'lead' && $case->status === 'pending_review') {
            return back()->withErrors([
                'user_id' => 'The lead investigator cannot be removed while their report is awaiting review.',
            ]);
        }

        $assigneeName = $assignment->user?->name ?? 'Unknown';
        $assignmentRole = $assignment->role;
        $assignmentId = $assignment->id;

        DB::transaction(function () use ($case, $assignment, $assigneeName, $assignmentRole, $assignmentId) {
            $assignment->delete();

            if ($assignmentRole === 'lead' && $case->status === 'assigned') {
                $case->transitionTo('awaiting_assignment', 'Lead investigator ' . $assigneeName . ' unassigned.');
            }

            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'case_assignment.removed',
                'table_name' => 'case_assignments',
                'record_id' => $assignmentId,
                'details' => $assigneeName . ' unassigned (' . $assignmentRole . ') from case ' . $case->case_number,
            ]);
        });

        return redirect(route('cases.show', $case) . '#section-team')
            ->with('success', 'Investigator unassigned from case successfully.');
    }
}
