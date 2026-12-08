<?php

namespace Tests\Feature;

use App\Http\Middleware\SetLocale;
use App\Models\Complaint;
use App\Models\PoliceCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\TranslationKeys;
use Tests\TestCase;

class TranslationCoverageTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_interface_string_has_an_afaan_oromoo_and_amharic_translation(): void
    {
        $keys = TranslationKeys::all();

        foreach (array_diff(SetLocale::SUPPORTED, ['en']) as $locale) {
            $translations = json_decode(file_get_contents(lang_path($locale . '.json')), true);
            $missing = array_values(array_diff($keys, array_keys($translations)));

            $this->assertSame([], $missing, "lang/{$locale}.json is missing translations for these strings");
        }
    }

    public function test_translations_keep_their_placeholders(): void
    {
        foreach (array_diff(SetLocale::SUPPORTED, ['en']) as $locale) {
            $translations = json_decode(file_get_contents(lang_path($locale . '.json')), true);

            foreach ($translations as $key => $value) {
                preg_match_all('/:[a-z]+/', $key, $expected);
                preg_match_all('/:[a-z]+/', $value, $actual);
                sort($expected[0]);
                sort($actual[0]);

                $this->assertSame($expected[0], $actual[0], "{$locale}: placeholders differ for \"{$key}\"");
            }
        }
    }

    public function test_the_case_page_renders_in_afaan_oromoo_and_amharic(): void
    {
        $supervisor = User::factory()->create(['role' => 'supervisor']);
        $complaint = Complaint::create([
            'complaint_number' => 'CMP-20261208-I18N1',
            'complainant_name' => 'Fictional Complainant',
            'incident_location' => 'Adama',
            'incident_description' => 'Fictional incident description.',
            'incident_date' => '2026-12-01',
            'status' => 'approved',
        ]);
        $case = PoliceCase::create([
            'complaint_id' => $complaint->id,
            'case_number' => 'CASE-20261208-I18N1',
            'title' => 'Fictional Case',
            'description' => 'Fictional case description.',
            'status' => 'awaiting_assignment',
            'opened_at' => '2026-12-01',
        ]);

        $this->actingAs($supervisor)->withSession(['locale' => 'om'])
            ->get(route('cases.show', $case))
            ->assertOk()
            ->assertSee('Dhimma CASE-20261208-I18N1')
            ->assertSee('Ramaddii Eegaa Jira')
            ->assertDontSee('Assigned Investigators');

        $this->actingAs($supervisor)->withSession(['locale' => 'am'])
            ->get(route('cases.show', $case))
            ->assertOk()
            ->assertSee('ጉዳይ CASE-20261208-I18N1')
            ->assertSee('ምደባ በመጠባበቅ ላይ')
            ->assertDontSee('Assigned Investigators');
    }

    public function test_flash_and_validation_messages_follow_the_selected_language(): void
    {
        $officer = User::factory()->create(['role' => 'reporting_officer']);

        $this->actingAs($officer)->withSession(['locale' => 'om'])
            ->from(route('complaints.create'))
            ->post(route('complaints.store'), [])
            ->assertSessionHasErrors(['complainant_name' => 'maqaa komataa barbaachisaadha.']);

        $this->actingAs($officer)->withSession(['locale' => 'am'])
            ->post(route('complaints.store'), [
                'complainant_name' => 'Fictional Complainant',
                'incident_location' => 'Adama',
                'incident_description' => 'Fictional incident description.',
                'incident_date' => '2026-12-01',
            ])
            ->assertSessionHas('success', 'አቤቱታው በተሳካ ሁኔታ ተመዝግቧል።');
    }
}
