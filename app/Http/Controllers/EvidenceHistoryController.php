<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Evidence;
use App\Models\EvidenceHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class EvidenceHistoryController extends Controller
{
    public function store(Request $request, Evidence $evidence)
    {
        // Custody is recorded by the case team or by records staff for any case
        // they can see, and stays open after a case is concluded: evidence can
        // still be transferred, returned or disposed of.
        Gate::authorize('view-case', $evidence->case);

        $validated = $request->validate([
            'action' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'handled_at' => ['required', 'date', 'before_or_equal:now'],
        ], [
            'handled_at.before_or_equal' => __('The handling date cannot be in the future.'),
        ]);

        DB::transaction(function () use ($evidence, $validated) {
            $history = EvidenceHistory::create([
                'evidence_id' => $evidence->id,
                'user_id' => auth()->id(),
                'action' => $validated['action'],
                'notes' => $validated['notes'] ?? null,
                'handled_at' => $validated['handled_at'],
            ]);

            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'evidence.handling_recorded',
                'table_name' => 'evidence_histories',
                'record_id' => $history->id,
                'details' => 'Evidence handling recorded for evidence ' . $evidence->evidence_number,
            ]);
        });

        return back()->with('success', __('Evidence handling recorded successfully.'));
    }

    /**
     * Store a newly created resource in storage.
     */
}
