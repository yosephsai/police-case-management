<?php

namespace Tests\Feature;

use App\Models\CaseAssignment;
use App\Models\Complaint;
use App\Models\Evidence;
use App\Models\PoliceCase;
use App\Models\User;
use App\Models\UserPermissionOverride;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkflowIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private function complaint(array $attributes = []): Complaint
    {
        return Complaint::create(array_merge([
            'complaint_number' => 'CMP-20261208-' . uniqid(),
            'complainant_name' => 'Fictional Complainant',
            'incident_location' => 'Adama',
            'incident_description' => 'Fictional incident description.',
            'incident_date' => '2026-12-01',
            'status' => 'pending',
        ], $attributes));
    }

    private function caseWithLead(string $status, User $lead): PoliceCase
    {
        $case = PoliceCase::create([
            'complaint_id' => $this->complaint(['status' => 'approved'])->id,
            'case_number' => 'CASE-20261208-' . uniqid(),
            'title' => 'Fictional Case',
            'description' => 'Fictional case description.',
            'status' => $status,
            'opened_at' => '2026-12-01',
        ]);

        CaseAssignment::create([
            'case_id' => $case->id,
            'user_id' => $lead->id,
            'role' => 'lead',
            'assigned_at' => '2026-12-01',
        ]);

        return $case;
    }

    public function test_a_complaint_cannot_be_reviewed_twice(): void
    {
        $reviewer = User::factory()->create(['role' => 'reviewing_officer']);
        $complaint = $this->complaint();

        $this->actingAs($reviewer)->post(route('complaints.review', $complaint), ['decision' => 'approved']);
        $this->actingAs($reviewer)
            ->from(route('complaints.show', $complaint))
            ->post(route('complaints.review', $complaint), ['decision' => 'rejected', 'reason' => 'Second try.'])
            ->assertSessionHasErrors('review');

        $this->assertDatabaseCount('complaint_reviews', 1);
        $this->assertSame('approved', $complaint->fresh()->status);
    }

    public function test_an_officer_cannot_review_a_complaint_they_registered(): void
    {
        $officer = User::factory()->create(['role' => 'reporting_officer']);
        UserPermissionOverride::create(['user_id' => $officer->id, 'permission' => 'review-complaints', 'allowed' => true]);
        $complaint = $this->complaint(['registered_by' => $officer->id]);

        $this->actingAs($officer)
            ->from(route('complaints.show', $complaint))
            ->post(route('complaints.review', $complaint), ['decision' => 'approved'])
            ->assertSessionHasErrors('review');

        $this->assertSame('pending', $complaint->fresh()->status);
    }

    public function test_a_concluded_case_refuses_new_activities_evidence_people_and_assignments(): void
    {
        $lead = User::factory()->create(['role' => 'lead_detective']);
        $supervisor = User::factory()->create(['role' => 'supervisor']);
        $newcomer = User::factory()->create(['role' => 'investigator']);
        $case = $this->caseWithLead('concluded', $lead);

        $this->actingAs($lead)->from(route('cases.show', $case))
            ->post(route('investigation-activities.store', $case), [
                'activity_type' => 'Interview', 'description' => 'Late.', 'activity_date' => '2026-12-02',
            ])->assertSessionHasErrors('activity_type');

        $this->actingAs($lead)->from(route('cases.show', $case))
            ->post(route('evidences.store', $case), [
                'evidence_number' => 'EVD-LATE-1', 'evidence_type' => 'Document',
                'description' => 'Late.', 'collected_at' => '2026-12-02',
            ])->assertSessionHasErrors('evidence_number');

        $this->actingAs($lead)->from(route('cases.show', $case))
            ->post(route('case-people.store', $case), ['full_name' => 'Fictional Witness', 'role' => 'witness'])
            ->assertSessionHasErrors('full_name');

        $this->actingAs($supervisor)->from(route('cases.show', $case))
            ->post(route('case-assignments.store', $case), ['user_id' => $newcomer->id])
            ->assertSessionHasErrors('user_id');

        $this->assertDatabaseCount('investigation_activities', 0);
        $this->assertDatabaseCount('evidences', 0);
        $this->assertDatabaseCount('case_people', 0);
        $this->assertDatabaseCount('case_assignments', 1);
    }

    public function test_evidence_custody_can_still_be_recorded_on_a_concluded_case(): void
    {
        $lead = User::factory()->create(['role' => 'lead_detective']);
        $case = $this->caseWithLead('concluded', $lead);
        $evidence = Evidence::create([
            'case_id' => $case->id, 'user_id' => $lead->id, 'evidence_number' => 'EVD-CUST-1',
            'evidence_type' => 'Document', 'description' => 'Fictional.', 'collected_at' => '2026-12-01',
        ]);

        $this->actingAs($lead)
            ->post(route('evidence-histories.store', $evidence), [
                'action' => 'Returned to owner', 'handled_at' => '2026-12-03 10:00',
            ])->assertRedirect();

        $this->assertDatabaseCount('evidence_histories', 1);
    }

    public function test_activity_and_handling_dates_cannot_be_in_the_future(): void
    {
        $lead = User::factory()->create(['role' => 'lead_detective']);
        $case = $this->caseWithLead('under_investigation', $lead);
        $evidence = Evidence::create([
            'case_id' => $case->id, 'user_id' => $lead->id, 'evidence_number' => 'EVD-FUT-1',
            'evidence_type' => 'Document', 'description' => 'Fictional.', 'collected_at' => '2026-12-01',
        ]);
        $future = now()->addDay()->format('Y-m-d H:i');

        $this->actingAs($lead)->from(route('cases.show', $case))
            ->post(route('investigation-activities.store', $case), [
                'activity_type' => 'Interview', 'description' => 'Future.', 'activity_date' => $future,
            ])->assertSessionHasErrors('activity_date');

        $this->actingAs($lead)->from(route('cases.show', $case))
            ->post(route('evidence-histories.store', $evidence), [
                'action' => 'Transferred', 'handled_at' => $future,
            ])->assertSessionHasErrors('handled_at');
    }

    public function test_case_people_roles_are_restricted(): void
    {
        $lead = User::factory()->create(['role' => 'lead_detective']);
        $case = $this->caseWithLead('under_investigation', $lead);

        $this->actingAs($lead)->from(route('cases.show', $case))
            ->post(route('case-people.store', $case), ['full_name' => 'Fictional Person', 'role' => 'judge'])
            ->assertSessionHasErrors('role');

        $this->assertDatabaseCount('case_people', 0);
    }
}
