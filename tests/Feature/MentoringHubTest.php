<?php

namespace Tests\Feature;

use App\Models\MentorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class MentoringHubTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_student_hub_shows_figma_hero_filters_and_card_without_separate_profile_button(): void
    {
        $alumnus = User::factory()->alumni()->create(['name' => 'Sarah Jenkins']);
        $alumnus->alumniProfile()->updateOrCreate([], ['graduation_year' => 2010, 'job_title' => 'VP of Engineering', 'company' => 'TechNova']);
        $mentor = MentorProfile::create([
            'alumni_id' => $alumnus->id, 'expertise' => 'Software Dev, Leadership', 'description' => 'Bio panjang mentor.',
            'industry' => 'Technology', 'experience_years' => 8, 'is_available' => true,
        ]);

        $response = $this->actingAs(User::factory()->mahasiswa()->create())->get(route('mentoring.index'))->assertOk()
            ->assertSee('Elevate Your Career with Mentorship')
            ->assertSee('images/mentoring-student-hero.webp', false)
            ->assertSee('Search mentors by expertise, industry, or name', false)
            ->assertSee('name="industry"', false)->assertSee('name="experience"', false)->assertSee('name="availability"', false)
            ->assertSee('Sarah Jenkins')->assertSee("Class of '10", false)->assertSee('Software Dev')->assertSee('Leadership')
            ->assertSee(route('mentoring.create', $mentor));

        // Figma: kartu hanya berisi nama/jabatan/angkatan, tag keahlian, dan Book Session; profil dibuka dari nama.
        $response->assertDontSee('Bio panjang mentor.')
            ->assertSee('aria-label="Profil Sarah Jenkins"', false);
        $this->assertStringNotContainsString('>Profil</a>', $response->getContent());
    }

    public function test_alumnus_hub_shows_the_empower_hero_and_apply_button(): void
    {
        $this->actingAs(User::factory()->alumni()->create())->get(route('mentoring.index'))->assertOk()
            ->assertSee('Empower the Next Generation of Alumni')
            ->assertSee('Share your expertise, guide students through career transitions, and build lasting professional connections within the KonekSI network.')
            ->assertSee('Apply to be a Mentor')->assertSee('images/mentoring-mentor-hero.webp', false)
            // Mahasiswa-only: alumni tidak melihat daftar mentor/Book Session.
            ->assertDontSee('Book Session')->assertDontSee('Search mentors by expertise');
    }

    public function test_hero_images_exist_in_public_folder(): void
    {
        $this->assertFileExists(public_path('images/mentoring-student-hero.webp'));
        $this->assertFileExists(public_path('images/mentoring-mentor-hero.webp'));
    }
}
