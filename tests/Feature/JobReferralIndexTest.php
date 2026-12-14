<?php

namespace Tests\Feature;

use App\Models\JobReferral;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class JobReferralIndexTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function job(User $alumnus, string $title, string $status = 'open', ?string $deadline = null, ?string $createdAt = null): JobReferral
    {
        $job = $alumnus->jobReferrals()->create([
            'title' => $title, 'company' => 'Studio '.$title, 'location' => 'Surabaya',
            'description' => 'Deskripsi', 'requirements' => 'Syarat', 'status' => $status,
            'application_deadline' => $deadline,
        ]);

        if ($createdAt) {
            $job->forceFill(['created_at' => $createdAt])->save();
        }

        return $job;
    }

    public function test_sort_orders_by_newest_oldest_and_nearest_deadline(): void
    {
        $student = User::factory()->mahasiswa()->create();
        $alumnus = User::factory()->alumni()->create();
        $this->job($alumnus, 'Lama', deadline: now()->addDays(30)->toDateTimeString(), createdAt: now()->subDays(10));
        $this->job($alumnus, 'Baru', deadline: now()->addDays(60)->toDateTimeString(), createdAt: now()->subDay());
        $this->job($alumnus, 'Mendesak', deadline: now()->addDays(2)->toDateTimeString(), createdAt: now()->subDays(5));
        $this->job($alumnus, 'TanpaBatas', createdAt: now()->subDays(3));

        $this->actingAs($student);

        $this->get(route('jobs.index'))->assertSeeInOrder(['Baru', 'TanpaBatas', 'Mendesak', 'Lama'], false);
        $this->get(route('jobs.index', ['sort' => 'oldest']))->assertSeeInOrder(['Lama', 'Mendesak', 'TanpaBatas', 'Baru'], false);
        $this->get(route('jobs.index', ['sort' => 'deadline']))->assertSeeInOrder(['Mendesak', 'Lama', 'Baru', 'TanpaBatas'], false);
    }

    public function test_status_filter_and_invalid_values(): void
    {
        $student = User::factory()->mahasiswa()->create();
        $alumnus = User::factory()->alumni()->create();
        $this->job($alumnus, 'Posisi Terbuka');
        $this->job($alumnus, 'Posisi Tertutup', status: 'closed');

        $this->actingAs($student)->get(route('jobs.index', ['status' => 'open']))
            ->assertSee('Posisi Terbuka')->assertDontSee('Posisi Tertutup');
        $this->get(route('jobs.index', ['status' => 'closed']))
            ->assertSee('Posisi Tertutup')->assertDontSee('Posisi Terbuka');

        // Nilai asing diabaikan: kembali ke semua status, urutan terbaru.
        $this->get('/job-referral?status=zzz&sort=zzz')->assertOk()
            ->assertSee('Posisi Terbuka')->assertSee('Posisi Tertutup');
        $this->get('/job-referral?sort[]=deadline&status[]=open&q[]=x')->assertOk();
    }

    public function test_card_shows_referrer_and_posted_time(): void
    {
        $student = User::factory()->mahasiswa()->create();
        $alumnus = User::factory()->alumni()->create(['name' => 'Rina Referral']);
        $this->job($alumnus, 'Analis Data');

        $this->actingAs($student)->get(route('jobs.index'))->assertOk()
            ->assertSee('Referral: Rina Referral')->assertSee('Posted')->assertSee('Lihat Detail')
            ->assertSee('Search jobs...');
    }
}
