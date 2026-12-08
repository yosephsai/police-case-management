<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_can_switch_between_english_afaan_oromoo_and_amharic(): void
    {
        $officer = User::factory()->create(['role' => 'reporting_officer']);

        $this->actingAs($officer)
            ->from(route('dashboard'))
            ->post(route('locale.switch'), ['locale' => 'om'])
            ->assertRedirect(route('dashboard'));

        $this->actingAs($officer)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Gabatee Hojii')
            ->assertSee('Komii Galmeessi');

        $this->actingAs($officer)
            ->from(route('dashboard'))
            ->post(route('locale.switch'), ['locale' => 'am'])
            ->assertRedirect(route('dashboard'));

        $this->actingAs($officer)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('ዳሽቦርድ')
            ->assertSee('አቤቱታ መዝግብ');

        $this->actingAs($officer)
            ->from(route('dashboard'))
            ->post(route('locale.switch'), ['locale' => 'en'])
            ->assertRedirect(route('dashboard'));

        $this->actingAs($officer)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Register Complaint');
    }

    public function test_unsupported_locale_is_rejected(): void
    {
        $this->from(route('login'))
            ->post(route('locale.switch'), ['locale' => 'xx'])
            ->assertSessionHasErrors('locale');
    }
}
