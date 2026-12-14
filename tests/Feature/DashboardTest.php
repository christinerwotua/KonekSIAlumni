<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function job(User $alumnus, array $extra = [])
    {
        return $alumnus->jobReferrals()->create($extra + [
            'title' => 'Senior Data Scientist', 'company' => 'TechSolutions Indonesia', 'location' => 'Remote',
            'job_type' => 'Full-time', 'description' => 'Deskripsi', 'requirements' => 'Syarat', 'status' => 'open',
        ]);
    }

    public function test_hero_and_sections_use_the_figma_copy(): void
    {
        $this->actingAs(User::factory()->alumni()->create())->get(route('dashboard'))->assertOk()
            ->assertSee('Welcome back to the KonekSI Network.')
            ->assertSee('Connect with fellow alumni, discover talent, and explore exclusive job referrals within our academic community.')
            ->assertSee('Explore Directory')->assertSee('Update Profile')
            ->assertSee('Quick Access')->assertSee('Alumni Directory')->assertSee('Browse Now')
            ->assertSee('Recruiting? Browse vetted alumni portfolios', false)
            ->assertSee('Give back or get guidance.')->assertSee('Join Program')
            ->assertSee('Job Referral Highlights')->assertSee('Exclusive opportunities referred by fellow KonekSI alumni.')
            ->assertSee('View All Jobs');
    }

    public function test_quick_access_cards_use_the_figma_svg_icons(): void
    {
        $page = $this->actingAs(User::factory()->alumni()->create())->get(route('dashboard'))->assertOk();

        foreach (['alumni-directory', 'talent-pool', 'mentoring'] as $icon) {
            $page->assertSee("images/quick-access/{$icon}.svg", false);
            $this->assertFileExists(public_path("images/quick-access/{$icon}.svg"));
        }
    }

    public function test_job_card_shows_type_and_location_tags_and_referrer_with_class_year(): void
    {
        $referrer = User::factory()->alumni()->create(['name' => 'Sarah Jenkins']);
        $referrer->alumniProfile()->updateOrCreate([], ['graduation_year' => 2018]);
        $this->job($referrer);

        $this->actingAs(User::factory()->alumni()->create())->get(route('dashboard'))->assertOk()
            ->assertSee('Senior Data Scientist')->assertSee('TechSolutions Indonesia')
            ->assertSeeInOrder(['Full-time', 'Remote'])
            ->assertSee("Referred by Sarah '18"); // assertSee meng-escape jarum pencarian, cocok dengan &#039;
    }

    public function test_student_gets_an_apply_button_and_alumnus_gets_a_view_button(): void
    {
        $job = $this->job(User::factory()->alumni()->create());

        $this->actingAs(User::factory()->mahasiswa()->create())->get(route('dashboard'))->assertOk()
            ->assertSee('href="'.route('applications.create', $job).'"', false)->assertSee('Apply');

        $this->actingAs(User::factory()->alumni()->create())->get(route('dashboard'))->assertOk()
            ->assertDontSee(route('applications.create', $job), false)
            ->assertSee('href="'.route('jobs.show', $job).'"', false);
    }

    public function test_card_without_type_still_renders_and_closed_jobs_are_not_listed(): void
    {
        $alumnus = User::factory()->alumni()->create();
        $this->job($alumnus, ['title' => 'Tanpa Tipe', 'job_type' => null]);
        $this->job($alumnus, ['title' => 'Sudah Tutup', 'status' => 'closed']);

        $this->actingAs($alumnus)->get(route('dashboard'))->assertOk()
            ->assertSee('Tanpa Tipe')->assertDontSee('Sudah Tutup');
    }
}
