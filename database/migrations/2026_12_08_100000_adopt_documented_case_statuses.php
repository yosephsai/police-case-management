<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Move existing cases from the interim four-status model to the labels in
 * project.md section 11. Status history rows are left untouched: they are a
 * record of what happened at the time.
 */
return new class extends Migration
{
    public function up(): void
    {
        $withLead = DB::table('case_assignments')->where('role', 'lead')->select('case_id');

        DB::table('cases')->where('status', 'open')->whereIn('id', $withLead)
            ->update(['status' => 'assigned']);

        DB::table('cases')->where('status', 'open')
            ->update(['status' => 'awaiting_assignment']);

        // "closed" was only ever reached by accepting an investigation report.
        DB::table('cases')->where('status', 'closed')
            ->update(['status' => 'submitted_to_prosecutor']);
    }

    public function down(): void
    {
        DB::table('cases')->whereIn('status', ['awaiting_assignment', 'assigned'])
            ->update(['status' => 'open']);

        DB::table('cases')->where('status', 'further_investigation')
            ->update(['status' => 'under_investigation']);

        DB::table('cases')->whereIn('status', ['submitted_to_prosecutor', 'pending_court', 'concluded'])
            ->update(['status' => 'closed']);
    }
};
