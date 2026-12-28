<?php

namespace Tests\Feature;

use App\Models\TalentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TalentProfileDetailTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function talent(array $profile = []): TalentProfile
    {
        $user = User::factory()->mahasiswa()->create(['name' => 'Jane Doe']);
        $user->mahasiswaProfile()->update(['nim' => '5026221001']);

        return $user->talentProfile()->create($profile + [
            'headline' => 'UI/UX Architect', 'skills' => 'User Research, Design Systems, Interaction Design, Figma',
            'bio' => 'Ringkasan.', 'is_visible' => true,
        ]);
    }

    public function test_detail_shows_class_of_contact_stars_and_message_button(): void
    {
        $talent = $this->talent(['phone' => '+62 812 3456 7890', 'linkedin_url' => 'https://www.linkedin.com/in/janedoe']);

        $this->actingAs(User::factory()->alumni()->create())->get(route('talent.show', $talent))->assertOk()
            ->assertSee("UI/UX Architect | Class of '22", false)
            ->assertSee('+62 812 3456 7890')->assertSee('href="tel:+6281234567890"', false)
            ->assertSee('linkedin.com/in/janedoe')->assertSee('href="https://www.linkedin.com/in/janedoe"', false)
            ->assertSee('Message')->assertDontSee('NIM 5026221001');
    }

    public function test_contact_rows_are_hidden_when_empty(): void
    {
        $talent = $this->talent();

        $this->actingAs(User::factory()->alumni()->create())->get(route('talent.show', $talent))->assertOk()
            ->assertDontSee('tel:')->assertDontSee('linkedin');
    }

    public function test_experience_blocks_become_timeline_entries(): void
    {
        $talent = $this->talent(['experience' => "UX Architect Intern\nMemimpin design system.\n\nUI Designer\nMerebrand tiga institusi.\n\nCatatan satu baris"]);

        $this->assertSame([
            ['title' => 'UX Architect Intern', 'body' => 'Memimpin design system.'],
            ['title' => 'UI Designer', 'body' => 'Merebrand tiga institusi.'],
            ['title' => null, 'body' => 'Catatan satu baris'],
        ], $talent->experienceEntries());

        $this->actingAs(User::factory()->alumni()->create())->get(route('talent.show', $talent))->assertOk()
            ->assertSee('UX Architect Intern')->assertSee('Merebrand tiga institusi.')->assertSee('Catatan satu baris');

        $this->assertSame([], $this->talent2(['experience' => null])->experienceEntries());
    }

    private function talent2(array $profile): TalentProfile
    {
        return TalentProfile::create($profile + ['user_id' => User::factory()->mahasiswa()->create()->id]);
    }

    public function test_document_shows_type_extension_and_size(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('talent-documents/cv.pdf', str_repeat('a', 2 * 1024 * 1024 + 300 * 1024));
        $talent = $this->talent();
        $talent->documents()->create(['type' => 'cv', 'file_name' => 'cv.pdf', 'file_path' => 'talent-documents/cv.pdf']);
        $talent->documents()->create(['type' => 'portofolio', 'file_name' => 'hilang.pdf', 'file_path' => 'talent-documents/hilang.pdf']);

        $this->actingAs(User::factory()->alumni()->create())->get(route('talent.show', $talent))->assertOk()
            ->assertSee('Curriculum Vitae')->assertSee('PDF • 2.3 MB')
            ->assertSee('title="cv.pdf"', false)
            // File yang hilang dari penyimpanan tidak membuat halaman error.
            ->assertSee('Portofolio');
    }

    public function test_student_saves_phone_and_linkedin_with_validation(): void
    {
        $student = User::factory()->mahasiswa()->create();
        $base = ['name' => $student->name];

        $this->actingAs($student)->put(route('talent.update'), $base + ['phone' => '+62 812 3456 7890', 'linkedin_url' => 'https://linkedin.com/in/x'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('talent_profiles', ['user_id' => $student->id, 'phone' => '+62 812 3456 7890', 'linkedin_url' => 'https://linkedin.com/in/x']);

        $this->put(route('talent.update'), $base + ['phone' => 'abc'])->assertSessionHasErrors('phone');
        $this->put(route('talent.update'), $base + ['linkedin_url' => 'javascript:alert(1)'])->assertSessionHasErrors('linkedin_url');
        $this->put(route('talent.update'), $base)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('talent_profiles', ['user_id' => $student->id, 'phone' => null, 'linkedin_url' => null]);
    }
}
