<?php

namespace Tests\Feature;

use App\Models\JobReferral;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class JobReferralCreateTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function payload(array $override = []): array
    {
        return array_merge([
            'company' => 'Studio Data', 'title' => 'Analis Data', 'location' => 'Surabaya',
            'job_type' => 'Internship', 'description' => 'Menganalisis data.',
            'responsibilities' => "Bersihkan data\nBuat dashboard",
            'requirements' => "Menguasai SQL\nPaham statistik",
            'benefits' => ['Asuransi Kesehatan', 'Cuti Tahunan Berbayar'],
            'application_deadline' => now()->addWeek()->toDateString(),
        ], $override);
    }

    public function test_form_has_three_cards_and_new_fields(): void
    {
        $this->actingAs(User::factory()->alumni()->create())->get(route('jobs.create'))->assertOk()
            ->assertSee('Informasi Dasar')->assertSee('Detail Pekerjaan')->assertSee('Keuntungan &amp; Batas Waktu', false)
            ->assertSee('Tipe Pekerjaan')->assertSee('Pilih Tipe Pekerjaan')->assertSee('Tanggung Jawab Utama')
            ->assertSee('Keuntungan Standar (Opsional)')->assertSee('Asuransi Kesehatan')
            ->assertSee('Tunjangan Peralatan Kerja');
    }

    public function test_job_type_is_required_and_must_be_known(): void
    {
        $this->actingAs(User::factory()->alumni()->create());

        $this->post(route('jobs.preview'), $this->payload(['job_type' => '']))->assertSessionHasErrors('job_type');
        $this->post(route('jobs.preview'), $this->payload(['job_type' => 'Bebas']))->assertSessionHasErrors('job_type');
        $this->post(route('jobs.preview'), $this->payload(['benefits' => ['Mobil Dinas']]))->assertSessionHasErrors('benefits.0');
        $this->post(route('jobs.preview'), $this->payload(['benefits' => 'x']))->assertSessionHasErrors('benefits');
    }

    public function test_optional_fields_can_be_left_empty(): void
    {
        $alumnus = User::factory()->alumni()->create();

        $this->actingAs($alumnus)
            ->post(route('jobs.store'), $this->payload(['responsibilities' => null, 'benefits' => null]))
            ->assertRedirect();

        $job = JobReferral::firstOrFail();
        $this->assertSame([], $job->responsibilityList());
        $this->assertSame([], $job->benefitList());
    }

    public function test_preview_then_publish_keeps_all_fields(): void
    {
        $alumnus = User::factory()->alumni()->create();
        $this->actingAs($alumnus);

        $this->post(route('jobs.preview'), $this->payload())->assertOk()
            ->assertSee('Tanggung Jawab Utama')->assertSee('Bersihkan data')
            ->assertSee('Asuransi Kesehatan')->assertSee('name="benefits[]"', false);

        $this->post(route('jobs.store'), $this->payload())->assertRedirect();

        $job = JobReferral::firstOrFail();
        $this->assertSame('Internship', $job->job_type);
        $this->assertSame(['Bersihkan data', 'Buat dashboard'], $job->responsibilityList());
        $this->assertSame(['Asuransi Kesehatan', 'Cuti Tahunan Berbayar'], $job->benefitList());

        $student = User::factory()->mahasiswa()->create();
        $this->actingAs($student)->get(route('jobs.show', $job))->assertOk()
            ->assertSee('Key Responsibilities')->assertSee('Benefits')->assertSee('Cuti Tahunan Berbayar')
            ->assertSee('Internship');
        $this->get(route('jobs.index'))->assertSee('Internship');
    }

    public function test_back_to_edit_keeps_checked_benefits(): void
    {
        $this->actingAs(User::factory()->alumni()->create());

        $this->followingRedirects()->post(route('jobs.preview'), $this->payload() + ['edit' => 1])->assertOk()
            ->assertSee('value="Asuransi Kesehatan" checked', false)
            ->assertSee('value="Cuti Tahunan Berbayar" checked', false)
            ->assertDontSee('value="Bekerja Remote / Hybrid" checked', false);
    }
}
