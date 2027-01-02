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

    public function test_alumni_get_the_featured_layout_and_students_keep_the_grid(): void
    {
        $alumnus = User::factory()->alumni()->create();
        foreach (['Satu', 'Dua', 'Tiga', 'Empat'] as $i => $title) {
            $this->job($alumnus, $title, createdAt: now()->subHours(10 - $i));
        }

        $this->actingAs($alumnus)->get(route('jobs.index'))->assertOk()
            ->assertSee('Job Referrals')->assertSee('Post Referral')->assertSee('Lowongan Saya')
            ->assertSeeInOrder(['Empat', 'Featured', 'Tiga', 'Dua', 'Boost Your Visibility', 'More Opportunities', 'Satu']);

        $this->actingAs(User::factory()->mahasiswa()->create())->get(route('jobs.index'))->assertOk()
            ->assertSee('Explore career opportunities recommended by alumni.')
            ->assertDontSee('Featured')->assertDontSee('Post Referral');
    }

    public function test_alumni_page_handles_few_or_no_jobs(): void
    {
        $alumnus = User::factory()->alumni()->create();
        $this->actingAs($alumnus)->get(route('jobs.index'))->assertOk()->assertSee('Lowongan tidak ditemukan');

        $this->job($alumnus, 'Satu Satunya');
        $this->get(route('jobs.index'))->assertOk()->assertSee('Featured')->assertDontSee('More Opportunities');
    }

    public function test_expired_or_closed_job_is_never_featured(): void
    {
        $alumnus = User::factory()->alumni()->create();
        $this->job($alumnus, 'Kedaluwarsa', deadline: now()->subDays(2)->toDateTimeString(), createdAt: now()->subHour());
        $this->job($alumnus, 'Ditutup Manual', status: 'closed', createdAt: now()->subHours(2));
        $this->actingAs($alumnus)->get(route('jobs.index'))->assertOk()
            ->assertSee('Kedaluwarsa')->assertDontSee('Featured');

        $this->job($alumnus, 'Masih Buka', createdAt: now()->subHours(3));
        $this->get(route('jobs.index'))->assertSeeInOrder(['Masih Buka', 'Featured', 'Kedaluwarsa']);
    }

    public function test_alumni_location_filter_and_search_by_referrer(): void
    {
        $alumnus = User::factory()->alumni()->create(['name' => 'Budi Pencari']);
        $other = User::factory()->alumni()->create(['name' => 'Rina Referral']);
        $this->job($alumnus, 'Posisi Surabaya');
        $this->job($other, 'Posisi Bandung')->update(['location' => 'Bandung']);

        $this->actingAs($alumnus)->get(route('jobs.index', ['location' => 'Bandung']))
            ->assertSee('Posisi Bandung')->assertDontSee('Posisi Surabaya')->assertDontSee('Featured');
        $this->get(route('jobs.index', ['q' => 'Rina']))
            ->assertSee('Posisi Bandung')->assertDontSee('Posisi Surabaya');
        $this->get('/job-referral?location[]=Bandung&show[]=x')->assertOk()
            ->assertSee('Posisi Bandung')->assertSee('Posisi Surabaya');
        $this->get(route('jobs.index', ['location' => 'Tidak Ada']))->assertOk()
            ->assertSee('Posisi Bandung')->assertSee('Posisi Surabaya');
    }

    public function test_applicant_count_is_only_shown_to_the_job_owner(): void
    {
        $owner = User::factory()->alumni()->create();
        $job = $this->job($owner, 'Lowongan Pemilik');
        $job->applications()->create(['mahasiswa_id' => User::factory()->mahasiswa()->create()->id, 'status' => 'pending']);

        $this->actingAs($owner)->get(route('jobs.index', ['mine' => 1]))->assertSee('1 pelamar');
        $this->actingAs(User::factory()->alumni()->create())->get(route('jobs.index', ['q' => 'Pemilik']))
            ->assertSee('Lowongan Pemilik')->assertDontSee('pelamar');
    }

    public function test_alumni_page_works_without_referrer_profile(): void
    {
        $alumnus = User::factory()->alumni()->create(['name' => 'Tanpa Profil']);
        $alumnus->alumniProfile()->delete();
        $this->job($alumnus, 'Posisi Polos');

        $this->actingAs($alumnus->fresh())->get(route('jobs.index'))->assertOk()
            ->assertSee('Tanpa Profil')->assertDontSee('Class of');
    }

    public function test_load_more_extends_the_alumni_list_and_keeps_filters(): void
    {
        $alumnus = User::factory()->alumni()->create();
        foreach (range(1, 11) as $i) {
            $this->job($alumnus, sprintf('Lowongan %02d', $i), createdAt: now()->subHours($i));
        }

        $this->actingAs($alumnus)->get(route('jobs.index', ['q' => 'Lowongan']))
            ->assertSee('Lowongan 09')->assertDontSee('Lowongan 10')
            ->assertSee('Load More Postings')->assertSee('q=Lowongan&amp;show=15', false);
        $this->get(route('jobs.index', ['show' => 15]))
            ->assertSee('Lowongan 11')->assertDontSee('Load More Postings');
    }
}
