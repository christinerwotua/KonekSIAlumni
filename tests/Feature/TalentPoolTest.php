<?php

namespace Tests\Feature;

use App\Models\MahasiswaProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class TalentPoolTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function talent(string $name, string $nim, ?string $expertise, bool $visible = true): User
    {
        $user = User::factory()->mahasiswa()->create(['name' => $name]);
        $user->mahasiswaProfile()->update(['nim' => $nim]);
        $user->talentProfile()->create([
            'headline' => 'Mahasiswa', 'skills' => 'SQL, Excel, Python, Figma',
            'expertise' => $expertise, 'is_visible' => $visible,
        ]);

        return $user;
    }

    public function test_batch_is_read_from_the_nim(): void
    {
        $this->assertSame(2023, MahasiswaProfile::batchFromNim('5026231001'));
        $this->assertSame(2021, MahasiswaProfile::batchFromNim('5026211234'));
        $this->assertNull(MahasiswaProfile::batchFromNim('ABC'));
        $this->assertNull(MahasiswaProfile::batchFromNim(null));
    }

    public function test_pool_filters_by_batch_and_expertise_and_only_offers_existing_batches(): void
    {
        $alumnus = User::factory()->alumni()->create();
        $this->talent('Dani Data', '5026231001', 'Data Science');
        $this->talent('Eka Engineer', '5026221002', 'Engineering');
        $this->talent('Fira Figma', '5026231003', 'Product Design');
        $this->talent('Gita Tersembunyi', '5026231004', 'Data Science', visible: false);

        $this->actingAs($alumnus)->get(route('talent.index'))->assertOk()
            ->assertSee('Class of 2023')->assertSee('Class of 2022')->assertDontSee('Class of 2021')
            ->assertSee('Dani Data')->assertSee('Eka Engineer')->assertDontSee('Gita Tersembunyi');

        $this->get(route('talent.index', ['batch' => [2023]]))
            ->assertSee('Dani Data')->assertSee('Fira Figma')->assertDontSee('Eka Engineer');

        $this->get(route('talent.index', ['batch' => [2023], 'expertise' => ['Data Science', 'Engineering']]))
            ->assertSee('Dani Data')->assertDontSee('Fira Figma')->assertDontSee('Eka Engineer');
    }

    public function test_card_shows_class_badge_instead_of_nim_and_list_view_works(): void
    {
        $alumnus = User::factory()->alumni()->create();
        $this->talent('Dani Data', '5026231001', 'Data Science');

        $this->actingAs($alumnus)->get(route('talent.index'))->assertOk()
            ->assertSee("Class of '23", false)->assertDontSee('5026231001')->assertSee('+1');

        $this->get(route('talent.index', ['view' => 'list']))->assertOk()
            ->assertSee('Dani Data')->assertSee('md:flex-row', false);
    }

    public function test_malformed_filters_do_not_break_the_pool(): void
    {
        $alumnus = User::factory()->alumni()->create();
        $this->talent('Dani Data', '5026231001', 'Data Science');

        $this->actingAs($alumnus)->get('/talent-pool?batch=abc&expertise=teks&view=zzz')->assertOk()->assertSee('Dani Data');
        $this->get('/talent-pool?batch[]=1999&batch[x][y]=2&expertise[]=Nope')->assertOk()->assertSee('Dani Data');
    }

    public function test_student_can_save_expertise_and_invalid_values_are_rejected(): void
    {
        $student = User::factory()->mahasiswa()->create();

        $this->actingAs($student)->put(route('talent.update'), [
            'name' => $student->name, 'expertise' => 'Product Design',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('talent_profiles', ['user_id' => $student->id, 'expertise' => 'Product Design']);

        $this->put(route('talent.update'), ['name' => $student->name, 'expertise' => 'Astrologi'])
            ->assertSessionHasErrors('expertise');
    }
}
