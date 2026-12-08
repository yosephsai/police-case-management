<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\UserPermissionOverride;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_deactivated_mid_session_is_signed_out(): void
    {
        $user = User::factory()->create(['role' => 'investigator']);

        $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $user->forceFill(['is_active' => false])->save();

        $this->actingAs($user)->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_staff_with_recorded_activity_cannot_be_deleted(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $officer = User::factory()->create(['role' => 'reporting_officer']);

        AuditLog::create([
            'user_id' => $officer->id,
            'action' => 'complaint.created',
            'details' => 'Fictional entry',
        ]);

        $this->actingAs($admin)
            ->from(route('staff.index'))
            ->delete(route('staff.destroy', $officer))
            ->assertSessionHasErrors('staff');

        $this->assertDatabaseHas('users', ['id' => $officer->id]);
    }

    public function test_staff_without_activity_can_be_deleted(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $officer = User::factory()->create(['role' => 'reporting_officer']);

        $this->actingAs($admin)
            ->delete(route('staff.destroy', $officer))
            ->assertRedirect(route('staff.index'));

        $this->assertDatabaseMissing('users', ['id' => $officer->id]);
    }

    public function test_a_delegated_staff_manager_cannot_promote_themselves_to_admin(): void
    {
        User::factory()->create(['role' => 'admin']);
        $commander = User::factory()->create(['role' => 'station_commander']);

        UserPermissionOverride::create([
            'user_id' => $commander->id,
            'permission' => 'manage-staff',
            'allowed' => true,
        ]);

        $this->actingAs($commander)
            ->from(route('staff.edit', $commander))
            ->put(route('staff.update', $commander), [
                'name' => $commander->name,
                'email' => $commander->email,
                'role' => 'admin',
            ])
            ->assertSessionHasErrors('role');

        $this->assertSame('station_commander', $commander->fresh()->role);
    }

    public function test_a_delegated_staff_manager_cannot_edit_an_admin_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $commander = User::factory()->create(['role' => 'station_commander']);

        UserPermissionOverride::create([
            'user_id' => $commander->id,
            'permission' => 'manage-staff',
            'allowed' => true,
        ]);

        $this->actingAs($commander)
            ->put(route('staff.update', $admin), [
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => 'admin',
                'password' => 'new-password-123',
            ])
            ->assertForbidden();
    }

    public function test_an_admin_cannot_change_their_own_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->from(route('staff.edit', $admin))
            ->put(route('staff.update', $admin), [
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => 'records_officer',
            ])
            ->assertSessionHasErrors('role');

        $this->assertSame('admin', $admin->fresh()->role);
    }
}
