<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AlumniProfileDetailTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function alumnus(array $profile): User
    {
        $user = User::factory()->alumni()->create(['name' => 'Sarah Jenkins']);
        $user->alumniProfile()->updateOrCreate([], $profile);

        return $user;
    }

    public function test_profile_shows_location_contact_icons_linkedin_and_education(): void
    {
        $alumnus = $this->alumnus([
            'graduation_year' => 2015, 'major' => 'Sistem Informasi', 'company' => 'TechGlobal',
            'job_title' => 'UX Researcher', 'location' => 'Bay Area', 'industry' => 'Technology',
            'linkedin_url' => 'https://www.linkedin.com/in/sarahjenkins', 'bio' => 'Peneliti UX.',
        ]);

        $this->actingAs(User::factory()->mahasiswa()->create())->get(route('alumni.show', $alumnus))->assertOk()
            ->assertSee('UX Researcher at TechGlobal')->assertSee('Bay Area')
            ->assertSee('LinkedIn')->assertSee('linkedin.com/in/sarahjenkins')
            ->assertSee('href="https://www.linkedin.com/in/sarahjenkins"', false)
            ->assertSee('Education')->assertSee('Institut Teknologi Sepuluh Nopember')
            ->assertSee('Sistem Informasi')->assertSee('Lulus 2015')->assertSee('Technology');
    }

    public function test_optional_sections_are_hidden_when_data_is_missing(): void
    {
        // Factory mengisi jurusan & tahun lulus; kosongkan agar kartu Education tidak punya data.
        $alumnus = $this->alumnus(['bio' => 'Halo.', 'major' => null, 'graduation_year' => null, 'linkedin_url' => null]);

        $this->actingAs(User::factory()->mahasiswa()->create())->get(route('alumni.show', $alumnus))->assertOk()
            ->assertDontSee('LinkedIn')->assertDontSee('Education')->assertDontSee('Institut Teknologi');
    }

    public function test_alumnus_saves_linkedin_and_only_http_urls_are_accepted(): void
    {
        $alumnus = User::factory()->alumni()->create();
        $base = ['name' => $alumnus->name, 'email' => $alumnus->email];

        $this->actingAs($alumnus)->put(route('account.update'), $base + ['linkedin_url' => 'https://linkedin.com/in/x'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('alumni_profiles', ['user_id' => $alumnus->id, 'linkedin_url' => 'https://linkedin.com/in/x']);

        $this->put(route('account.update'), $base + ['linkedin_url' => 'javascript:alert(1)'])
            ->assertSessionHasErrors('linkedin_url');

        $this->put(route('account.update'), $base + ['linkedin_url' => ''])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('alumni_profiles', ['user_id' => $alumnus->id, 'linkedin_url' => null]);
    }
}
