<?php

namespace Tests\Feature;

use App\Models\JobReferral;
use App\Models\TalentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class JobApplicationFormTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function setup_data(): array
    {
        $student = User::factory()->mahasiswa()->create();
        $profile = TalentProfile::create(['user_id' => $student->id, 'headline' => 'Dev', 'is_visible' => true]);
        $cv = $profile->documents()->create(['type' => 'cv', 'file_name' => 'cv.pdf', 'file_path' => 'x/cv.pdf']);
        $alumnus = User::factory()->alumni()->create();
        $job = $alumnus->jobReferrals()->create([
            'title' => 'Analis Data', 'company' => 'Studio Data', 'location' => 'Surabaya',
            'description' => 'Deskripsi', 'requirements' => 'Syarat', 'status' => 'open',
            'application_deadline' => now()->addWeek(),
        ]);

        return [$student, $cv, $job, $alumnus];
    }

    public function test_form_shows_figma_fields(): void
    {
        [$student, , $job] = $this->setup_data();

        $this->actingAs($student)->get(route('applications.create', $job))->assertOk()
            ->assertSee('Portfolio Link (Optional)')->assertSee('https://yourportfolio.com')
            ->assertSee('Why are you applying for this referral?')->assertSee('Submit Application')
            ->assertSee('cv.pdf');
    }

    public function test_portfolio_is_optional_but_must_be_http_url(): void
    {
        [$student, $cv, $job] = $this->setup_data();
        $base = ['cv_id' => $cv->id, 'message' => 'Saya cocok.'];

        $this->actingAs($student)->post(route('applications.review', $job), $base + ['portfolio_url' => ''])
            ->assertOk()->assertDontSee('Link portofolio');
        $this->post(route('applications.review', $job), $base + ['portfolio_url' => 'javascript:alert(1)'])
            ->assertSessionHasErrors('portfolio_url');
        $this->post(route('applications.review', $job), $base + ['portfolio_url' => 'https://me.dev'])
            ->assertOk()->assertSee('Link portofolio')->assertSee('https://me.dev');
    }

    public function test_portfolio_is_saved_and_visible_to_job_owner(): void
    {
        [$student, $cv, $job, $alumnus] = $this->setup_data();

        $this->actingAs($student)->post(route('applications.store', $job), [
            'cv_id' => $cv->id, 'message' => 'Saya cocok.', 'portfolio_url' => 'https://me.dev',
        ])->assertRedirect(route('jobs.show', $job));

        $this->assertDatabaseHas('job_applications', ['mahasiswa_id' => $student->id, 'portfolio_url' => 'https://me.dev']);

        $this->actingAs($alumnus)->get(route('jobs.show', $job))->assertOk()
            ->assertSee('href="https://me.dev"', false);
    }
}
