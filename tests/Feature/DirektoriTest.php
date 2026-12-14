<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class DirektoriTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function alumnus(string $name, array $profile): User
    {
        $user = User::factory()->alumni()->create(['name' => $name]);
        $user->alumniProfile()->update($profile);

        return $user;
    }

    public function test_directory_filters_by_industry_location_and_major(): void
    {
        $student = User::factory()->mahasiswa()->create();
        $this->alumnus('Tika Teknologi', ['industry' => 'Technology', 'location' => 'Surabaya, ID', 'major' => 'Sistem Informasi']);
        $this->alumnus('Fani Finansial', ['industry' => 'Finance', 'location' => 'Jakarta, ID', 'major' => 'Akuntansi']);
        $this->alumnus('Hana Health', ['industry' => 'Healthcare', 'location' => 'Jakarta, ID', 'major' => 'Sistem Informasi']);

        $this->actingAs($student)->get(route('alumni.index', ['industry' => ['Technology', 'Finance']]))
            ->assertOk()
            ->assertSee('Tika Teknologi')->assertSee('Fani Finansial')->assertDontSee('Hana Health');

        $this->get(route('alumni.index', ['location' => 'jakarta']))
            ->assertSee('Fani Finansial')->assertSee('Hana Health')->assertDontSee('Tika Teknologi');

        $this->get(route('alumni.index', ['major' => 'Sistem Informasi', 'industry' => ['Healthcare']]))
            ->assertSee('Hana Health')->assertDontSee('Tika Teknologi')->assertDontSee('Fani Finansial');
    }

    public function test_directory_card_shows_major_and_company_with_location(): void
    {
        $student = User::factory()->mahasiswa()->create();
        $this->alumnus('Sari Contoh', [
            'company' => 'Studio Data', 'location' => 'Bandung, ID', 'major' => 'Sistem Informasi', 'job_title' => 'Analis',
        ]);

        $this->actingAs($student)->get(route('alumni.index'))
            ->assertOk()
            ->assertSee('Sistem Informasi')
            ->assertSee('Studio Data • Bandung, ID');
    }

    public function test_unknown_or_malformed_filter_values_do_not_break_the_page(): void
    {
        $student = User::factory()->mahasiswa()->create();
        $this->alumnus('Tika Teknologi', ['industry' => 'Technology']);

        // ?industry=teks (bukan array) dan nilai asing diabaikan, bukan 500.
        $this->actingAs($student)->get('/direktori?industry=teks&batch=')->assertOk()->assertSee('Tika Teknologi');
        $this->get('/direktori?industry[]=Bukan+Industri&industry[a][b]=x')->assertOk()->assertSee('Tika Teknologi');
    }

    public function test_alumnus_can_save_major_location_and_industry_in_account_settings(): void
    {
        $alumnus = User::factory()->alumni()->create();

        $this->actingAs($alumnus)->put(route('account.update'), [
            'name' => $alumnus->name,
            'email' => $alumnus->email,
            'major' => 'Sistem Informasi',
            'location' => 'Malang, ID',
            'industry' => 'Education',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('alumni_profiles', [
            'user_id' => $alumnus->id, 'major' => 'Sistem Informasi', 'location' => 'Malang, ID', 'industry' => 'Education',
        ]);

        $this->put(route('account.update'), [
            'name' => $alumnus->name, 'email' => $alumnus->email, 'industry' => 'Bukan Industri',
        ])->assertSessionHasErrors('industry');
    }
}
