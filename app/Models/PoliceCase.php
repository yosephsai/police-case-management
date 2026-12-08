<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PoliceCase extends Model
{
    protected $table = 'cases';

    /**
     * Case status labels proposed in project.md section 11. "Registered" is the
     * complaint stage, so a case starts at "Awaiting Assignment".
     */
    public const STATUSES = [
        'awaiting_assignment' => 'Awaiting Assignment',
        'assigned' => 'Assigned',
        'under_investigation' => 'Under Investigation',
        'pending_review' => 'Pending Review',
        'further_investigation' => 'Further Investigation Required',
        'submitted_to_prosecutor' => 'Submitted to Prosecutor',
        'pending_court' => 'Pending Court Proceedings',
        'concluded' => 'Concluded',
    ];

    public const INITIAL_STATUS = 'awaiting_assignment';

    /**
     * Transitions a user with update-case-status may make by hand. Every other
     * change is made by the workflow itself: assigning a lead, submitting a
     * report, and the supervisor's report review.
     */
    public const MANUAL_TRANSITIONS = [
        'awaiting_assignment' => [],
        'assigned' => ['under_investigation'],
        'under_investigation' => [],
        'pending_review' => [],
        'further_investigation' => ['under_investigation'],
        'submitted_to_prosecutor' => ['pending_court', 'concluded'],
        'pending_court' => ['concluded'],
        'concluded' => [],
    ];

    /** Later outcomes must be backed by documented information (project.md §7.11). */
    public const TRANSITIONS_REQUIRING_NOTES = ['pending_court', 'concluded'];

    /** Statuses from which the lead detective may submit a report. */
    public const REPORTABLE_STATUSES = ['assigned', 'under_investigation', 'further_investigation'];

    protected $fillable = [
        'complaint_id',
        'case_number',
        'title',
        'description',
        'status',
        'opened_at',
    ];

    public function complaint()
    {
        return $this->belongsTo(Complaint::class);
    }

    public function assignments()
    {
        return $this->hasMany(CaseAssignment::class, 'case_id');
    }

    public function investigators()
    {
        return $this->belongsToMany(
            User::class,
            'case_assignments',
            'case_id',
            'user_id'
        )->withPivot('role', 'assigned_at')->withTimestamps();
    }

    public function activities()
    {
        return $this->hasMany(InvestigationActivity::class, 'case_id');
    }

    public function evidences()
    {
        return $this->hasMany(Evidence::class, 'case_id');
    }

    public function people()
    {
        return $this->hasMany(CasePerson::class, 'case_id');
    }

    public function reports()
    {
        return $this->hasMany(InvestigationReport::class, 'case_id');
    }

    public function statusHistories()
    {
        return $this->hasMany(CaseStatusHistory::class, 'case_id')->latest('changed_at');
    }

    public function leadInvestigator()
    {
        return $this->assignments()->where('role', 'lead')->first()?->user;
    }

    public static function manualTransitionsFrom(string $status): array
    {
        return self::MANUAL_TRANSITIONS[$status] ?? [];
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucwords(str_replace('_', ' ', (string) $this->status));
    }

    /** A concluded case is read-only except for evidence custody records. */
    public function isConcluded(): bool
    {
        return $this->status === 'concluded';
    }

    public function hasLead(): bool
    {
        return $this->assignments()->where('role', 'lead')->exists();
    }

    /**
     * Change status and record who did it, when, and why. Call inside the
     * caller's transaction so the change and its history are written together.
     */
    public function transitionTo(string $status, ?string $notes = null): void
    {
        $from = $this->status;

        if ($from === $status) {
            return;
        }

        $this->update(['status' => $status]);

        CaseStatusHistory::create([
            'case_id' => $this->id,
            'user_id' => auth()->id(),
            'from_status' => $from,
            'to_status' => $status,
            'notes' => $notes,
            'changed_at' => now(),
        ]);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'case.status_changed',
            'table_name' => 'cases',
            'record_id' => $this->id,
            'details' => 'Case status changed from ' . $from . ' to ' . $status,
        ]);
    }

    public function scopeVisibleTo($query, User $user)
    {
        if ($user->hasPermission('view-all-cases')) {
            return $query;
        }

        return $query->whereHas('assignments', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        });
    }
}