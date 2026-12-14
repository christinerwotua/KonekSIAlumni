<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class JobReferralShowTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_detail_shows_requirements_referrer_and_apply_for_students(): void
    {
        $student = User::factory()->mahasiswa()->create();
        $alumnus = User::factory()->alumni()->create(['name' => 'Rina Referral']);
        $job = $alumnus->jobReferrals()->create([
            'title' => 'Analis Data', 'company' => 'Studio Data', 'location' => 'Surabaya',
            'description' => 'Menganalisis data.', 'requirements' => "- Menguasai SQL\n- Paham statistik",
            'application_deadline' => now()->addWeek(), 'status' => 'open',
        ]);

        $this->actingAs($student)->get(route('jobs.show', $job))->assertOk()
            ->assertSee('Analis Data')->assertSee('Menguasai SQL')->assertSee('Paham statistik')
            ->assertSee('Rina Referral')->assertSee('REFERRED BY')->assertSee('Apply for this role')
            ->assertSee(route('applications.create', $job));
    }
}
