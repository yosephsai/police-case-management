<?php

namespace Tests\Feature;

use App\Models\CaseAssignment;
use App\Models\Complaint;
use App\Models\InvestigationReport;
use App\Models\PoliceCase;
use App\Models\User;
use App\Models\UserPermissionOverride;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CaseStatusWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function makeCase(string $status = 'awaiting_assignment'): PoliceCase
    {
        $complaint = Complaint::create([
            'complaint_number' => 'CMP-20261208-' . uniqid(),
            'complainant_name' => 'Fictional Complainant',
            'incident_location' => 'Adama',
            'incident_description' => 'Fictional incident description.',
            'incident_date' => '2026-12-01',
            'status' => 'approved',
        ]);

        return PoliceCase::create([
            'complaint_id' => $complaint->id,
            'case_number' => 'CASE-20261208-' . uniqid(),
            'title' => 'Fictional Case',
            'description' => 'Fictional case description.',
            'status' => $status,
            'opened_at' => '2026-12-01',
        ]);
    }

    private function assign(PoliceCase $case, User $user, string $role = 'lead'): void
    {
        CaseAssignment::create([
            'case_id' => $case->id,
            'user_id' => $user->id,
            'role' => $role,
            'assigned_at' => '2026-12-01',
        ]);
    }

    public function test_assigning_a_lead_moves_the_case_to_assigned(): void
    {
        $supervisor = User::factory()->create(['role' => 'supervisor']);
        $lead = User::factory()->create(['role' => 'lead_detective']);
        $case = $this->makeCase();

        $this->actingAs($supervisor)
            ->post(route('case-assignments.store', $case), ['user_id' => $lead->id])
            ->assertRedirect();

        $this->assertSame('assigned', $case->fresh()->status);
        $this->assertDatabaseHas('case_status_histories', [
            'case_id' => $case->id,
            'from_status' => 'awaiting_assignment',
            'to_status' => 'assigned',
        ]);
    }

    public function test_removing_the_lead_returns_an_assigned_case_to_awaiting_assignment(): void
    {
        $supervisor = User::factory()->create(['role' => 'supervisor']);
        $lead = User::factory()->create(['role' => 'lead_detective']);
        $case = $this->makeCase('assigned');
        $this->assign($case, $lead);

        $assignment = $case->assignments()->first();

        $this->actingAs($supervisor)
            ->delete(route('case-assignments.destroy', [$case, $assignment]))
            ->assertRedirect();

        $this->assertSame('awaiting_assignment', $case->fresh()->status);
    }

    public function test_the_lead_cannot_be_removed_while_a_report_awaits_review(): void
    {
        $supervisor = User::factory()->create(['role' => 'supervisor']);
        $lead = User::factory()->create(['role' => 'lead_detective']);
        $case = $this->makeCase('pending_review');
        $this->assign($case, $lead);

        $this->actingAs($supervisor)
            ->from(route('cases.show', $case))
            ->delete(route('case-assignments.destroy', [$case, $case->assignments()->first()]))
            ->assertSessionHasErrors('user_id');

        $this->assertDatabaseCount('case_assignments', 1);
    }

    public function test_recording_an_activity_starts_the_investigation(): void
    {
        $lead = User::factory()->create(['role' => 'lead_detective']);
        $case = $this->makeCase('assigned');
        $this->assign($case, $lead);

        $this->actingAs($lead)
            ->post(route('investigation-activities.store', $case), [
                'activity_type' => 'Interview',
                'description' => 'Fictional interview.',
                'activity_date' => '2026-12-02',
            ])
            ->assertRedirect();

        $this->assertSame('under_investigation', $case->fresh()->status);
    }

    public function test_a_supervisor_cannot_skip_report_review_by_changing_status(): void
    {
        $supervisor = User::factory()->create(['role' => 'supervisor']);
        $case = $this->makeCase('pending_review');

        foreach (['concluded', 'submitted_to_prosecutor', 'under_investigation'] as $target) {
            $this->actingAs($supervisor)
                ->from(route('cases.show', $case))
                ->patch(route('cases.status', $case), ['to_status' => $target, 'notes' => 'Attempt.'])
                ->assertSessionHasErrors('to_status');
        }

        $this->assertSame('pending_review', $case->fresh()->status);
    }

    public function test_concluding_a_case_requires_documented_notes(): void
    {
        $supervisor = User::factory()->create(['role' => 'supervisor']);
        $case = $this->makeCase('submitted_to_prosecutor');

        $this->actingAs($supervisor)
            ->from(route('cases.show', $case))
            ->patch(route('cases.status', $case), ['to_status' => 'concluded'])
            ->assertSessionHasErrors('notes');

        $this->actingAs($supervisor)
            ->patch(route('cases.status', $case), [
                'to_status' => 'concluded',
                'notes' => 'Fictional court decision reference recorded.',
            ])
            ->assertRedirect();

        $this->assertSame('concluded', $case->fresh()->status);
    }

    public function test_only_one_report_can_await_review_at_a_time(): void
    {
        $lead = User::factory()->create(['role' => 'lead_detective']);
        $case = $this->makeCase('under_investigation');
        $this->assign($case, $lead);

        $this->actingAs($lead)->post(route('investigation-reports.store', $case), [
            'report_summary' => 'First fictional report summary.',
        ]);

        $this->actingAs($lead)
            ->from(route('cases.show', $case))
            ->post(route('investigation-reports.store', $case), [
                'report_summary' => 'Second fictional report summary.',
            ])
            ->assertSessionHasErrors('report_summary');

        $this->assertDatabaseCount('investigation_reports', 1);
    }

    public function test_a_user_who_is_not_on_the_case_team_cannot_submit_its_report(): void
    {
        $commander = User::factory()->create(['role' => 'station_commander']);
        UserPermissionOverride::create([
            'user_id' => $commander->id,
            'permission' => 'submit-report',
            'allowed' => true,
        ]);
        $case = $this->makeCase('under_investigation');

        $this->actingAs($commander)
            ->from(route('cases.show', $case))
            ->post(route('investigation-reports.store', $case), [
                'report_summary' => 'Fictional report from outside the team.',
            ])
            ->assertSessionHasErrors('report_summary');

        $this->assertDatabaseCount('investigation_reports', 0);
    }

    public function test_a_reviewer_cannot_review_their_own_report(): void
    {
        $lead = User::factory()->create(['role' => 'lead_detective']);
        UserPermissionOverride::create([
            'user_id' => $lead->id,
            'permission' => 'review-report',
            'allowed' => true,
        ]);
        $case = $this->makeCase('pending_review');
        $this->assign($case, $lead);

        $report = InvestigationReport::create([
            'case_id' => $case->id,
            'submitted_by' => $lead->id,
            'report_summary' => 'Fictional report summary.',
            'submitted_at' => now(),
            'review_status' => 'pending',
        ]);

        $this->actingAs($lead)
            ->from(route('cases.show', $case))
            ->post(route('investigation-reports.review', $report), ['decision' => 'accepted'])
            ->assertSessionHasErrors('report');

        $this->assertSame('pending', $report->fresh()->review_status);
    }
}
