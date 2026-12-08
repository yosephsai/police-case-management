<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    public function index()
    {
        $staff = User::orderBy('id')->get();

        return view('staff.index', compact('staff'));
    }

    public function create()
    {
        return view('staff.create', ['roles' => User::roleOptions()]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'min:8'],
            'role' => ['required', Rule::in(array_keys(User::roleOptions()))],
        ]);

        if ($validated['role'] === 'admin' && ! $this->canManageAdmins()) {
            return back()->withInput()->withErrors([
                'role' => __('Only an administrator can create administrator accounts.'),
            ]);
        }

        $member = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'is_active' => true,
        ]);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'staff.created',
            'table_name' => 'users',
            'record_id' => $member->id,
            'details' => 'Staff account created for ' . $member->name . ' with role ' . $member->role,
        ]);

        return redirect()->route('staff.index')
            ->with('success', __('Staff account created successfully.'));
    }

    public function edit(User $staff)
    {
        abort_unless($this->canEdit($staff), 403);

        return view('staff.edit', [
            'staff' => $staff,
            'roles' => User::roleOptions(),
        ]);
    }

    public function update(Request $request, User $staff)
    {
        abort_unless($this->canEdit($staff), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email,' . $staff->id],
            'role' => ['required', Rule::in(array_keys(User::roleOptions()))],
            'password' => ['nullable', 'min:8'],
        ]);

        if ($staff->id === auth()->id() && $validated['role'] !== $staff->role) {
            return back()->withErrors([
                'role' => __('You cannot change your own role.'),
            ]);
        }

        if ($validated['role'] === 'admin' && $staff->role !== 'admin' && ! $this->canManageAdmins()) {
            return back()->withErrors([
                'role' => __('Only an administrator can grant the administrator role.'),
            ]);
        }

        if ($this->isLastActiveAdmin($staff) && $validated['role'] !== 'admin') {
            return back()->withErrors([
                'role' => __('The last active administrator cannot be given a different role.'),
            ]);
        }

        $staff->name = $validated['name'];
        $staff->email = $validated['email'];
        $staff->role = $validated['role'];

        $passwordChanged = ! empty($validated['password']);

        if ($passwordChanged) {
            $staff->password = Hash::make($validated['password']);
            $staff->remember_token = Str::random(60);
        }

        $staff->save();

        if ($passwordChanged && $staff->id !== auth()->id()) {
            $this->endSessionsFor($staff);
        }

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'staff.updated',
            'table_name' => 'users',
            'record_id' => $staff->id,
            'details' => 'Staff account updated for ' . $staff->name . ' (role ' . $staff->role . ')',
        ]);

        return redirect()->route('staff.index')
            ->with('success', __('Staff account updated successfully.'));
    }

    public function toggle(User $staff)
    {
        abort_unless($this->canEdit($staff), 403);

        if ($staff->id === auth()->id()) {
            return back()->withErrors([
                'staff' => __('You cannot deactivate your own account.'),
            ]);
        }

        if ($this->isLastActiveAdmin($staff)) {
            return back()->withErrors([
                'staff' => __('The last active administrator cannot be deactivated.'),
            ]);
        }

        $staff->is_active = ! $staff->is_active;
        $staff->save();

        if (! $staff->is_active) {
            $this->endSessionsFor($staff);
        }

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => $staff->is_active ? 'staff.activated' : 'staff.deactivated',
            'table_name' => 'users',
            'record_id' => $staff->id,
            'details' => 'Staff account ' . ($staff->is_active ? 'activated' : 'deactivated') . ': ' . $staff->name,
        ]);

        return redirect()->route('staff.index')
            ->with('success', __('Staff account status updated successfully.'));
    }

    public function destroy(User $staff)
    {
        abort_unless($this->canEdit($staff), 403);

        if ($staff->id === auth()->id()) {
            return back()->withErrors([
                'staff' => __('You cannot delete your own account.'),
            ]);
        }

        if ($this->isLastActiveAdmin($staff)) {
            return back()->withErrors([
                'staff' => __('The last active administrator cannot be deleted.'),
            ]);
        }

        if ($this->hasRecordedActivity($staff)) {
            return back()->withErrors([
                'staff' => __(':name has recorded activity and cannot be deleted. Deactivate the account instead so the records stay traceable.', ['name' => $staff->name]),
            ]);
        }

        $name = $staff->name;

        $staff->delete();

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'staff.deleted',
            'table_name' => 'users',
            'record_id' => null,
            'details' => 'Staff account deleted: ' . $name,
        ]);

        return redirect()->route('staff.index')
            ->with('success', __('Staff account deleted successfully.'));
    }

    /**
     * Holders of manage-staff who are not permission managers must not be able
     * to touch administrator accounts; otherwise manage-staff could be used to
     * gain the non-delegatable manage-permissions capability.
     */
    private function canManageAdmins(): bool
    {
        return auth()->user()->hasPermission('manage-permissions');
    }

    private function canEdit(User $staff): bool
    {
        return $staff->role !== 'admin' || $this->canManageAdmins();
    }

    /**
     * A user who has authored workflow records or audit entries must be kept so
     * that those records remain attributable (foreign keys also restrict this).
     */
    private function hasRecordedActivity(User $staff): bool
    {
        return $staff->auditLogs()->exists()
            || $staff->caseAssignments()->exists()
            || $staff->investigationActivities()->exists()
            || $staff->evidences()->exists()
            || $staff->evidenceHistories()->exists()
            || $staff->complaintReviews()->exists()
            || DB::table('investigation_reports')->where('submitted_by', $staff->id)->exists()
            || DB::table('complaints')->where('registered_by', $staff->id)->exists();
    }

    private function endSessionsFor(User $staff): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $staff->id)
                ->delete();
        }
    }

    private function isLastActiveAdmin(User $staff): bool
    {
        if ($staff->role !== 'admin' || ! $staff->is_active) {
            return false;
        }

        return User::where('role', 'admin')->where('is_active', true)->count() <= 1;
    }
}
