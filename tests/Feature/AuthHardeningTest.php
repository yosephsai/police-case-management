<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_keep_me_signed_in_sets_a_remember_cookie(): void
    {
        $user = User::factory()->create(['password' => 'password']);

        $response = $this->post(route('login.submit'), [
            'email' => $user->email,
            'password' => 'password',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('dashboard'));
        $response->assertCookie(auth()->guard()->getRecallerName());
    }

    public function test_logins_logouts_and_failures_are_audited(): void
    {
        $user = User::factory()->create(['password' => 'password']);

        $this->post(route('login.submit'), ['email' => $user->email, 'password' => 'wrong']);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $user->id, 'action' => 'auth.login_failed']);

        $this->post(route('login.submit'), ['email' => $user->email, 'password' => 'password']);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $user->id, 'action' => 'auth.login']);

        $this->post(route('logout'));
        $this->assertDatabaseHas('audit_logs', ['user_id' => $user->id, 'action' => 'auth.logout']);
    }

    public function test_signed_in_users_are_sent_from_the_login_page_to_the_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('login'))->assertRedirect(route('dashboard'));
    }

    public function test_a_two_factor_code_cannot_be_replayed(): void
    {
        $user = User::factory()->create(['password' => 'password']);
        $user->forceFill([
            'two_factor_secret' => Totp::generateSecret(),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $code = Totp::code($user->two_factor_secret, time());

        $this->post(route('login.submit'), ['email' => $user->email, 'password' => 'password']);
        $this->post(route('two-factor.verify'), ['code' => $code])->assertRedirect(route('dashboard'));
        $this->post(route('logout'));

        $this->post(route('login.submit'), ['email' => $user->email, 'password' => 'password']);
        $this->from(route('two-factor.challenge'))
            ->post(route('two-factor.verify'), ['code' => $code])
            ->assertSessionHasErrors('code');

        $this->assertGuest();
    }
}
