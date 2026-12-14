<?php

namespace Tests\Feature;

use App\Models\MentorProfile;
use App\Models\TalentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountSettingsTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function mentor(?bool $available): User
    {
        $alumnus = User::factory()->alumni()->create();
        MentorProfile::create(['alumni_id' => $alumnus->id, 'expertise' => 'Analisis Data', 'is_available' => $available]);

        return $alumnus;
    }

    private function save(User $user, array $extra = [])
    {
        return $this->actingAs($user)->put(route('account.update'), ['name' => $user->name, 'email' => $user->email] + $extra);
    }

    public function test_alumnus_sees_basic_information_and_mentorship_but_not_professional_assets(): void
    {
        $this->actingAs($this->mentor(true))->get(route('account.edit'))->assertOk()
            ->assertSee('Basic Information')->assertSee('Major / Faculty')->assertSee('Graduation Year')
            ->assertSee('Mentorship Preferences')->assertSee('Available to be a Mentor')
            ->assertDontSee('Professional Assets');
    }

    public function test_alumnus_without_mentor_profile_gets_a_signup_link_instead_of_the_checkbox(): void
    {
        $this->actingAs(User::factory()->alumni()->create())->get(route('account.edit'))->assertOk()
            ->assertSee('Mentorship Preferences')->assertDontSee('Available to be a Mentor')
            ->assertSee('Daftar menjadi mentor');
    }

    public function test_mentor_availability_is_saved_with_the_account_form(): void
    {
        $alumnus = $this->mentor(true);

        $this->save($alumnus, ['mentorship_present' => 1])->assertSessionHasNoErrors(); // kotak tidak dicentang
        $this->assertDatabaseHas('mentor_profiles', ['alumni_id' => $alumnus->id, 'is_available' => false]);

        $this->save($alumnus, ['mentorship_present' => 1, 'mentor_available' => 1]);
        $this->assertDatabaseHas('mentor_profiles', ['alumni_id' => $alumnus->id, 'is_available' => true]);
    }

    public function test_availability_is_untouched_when_the_checkbox_was_not_on_the_form(): void
    {
        $alumnus = $this->mentor(true);

        // Permintaan lama/tanpa kotak (tanpa mentorship_present) tidak boleh mematikan ketersediaan.
        $this->save($alumnus);
        $this->assertDatabaseHas('mentor_profiles', ['alumni_id' => $alumnus->id, 'is_available' => true]);
    }

    public function test_undecided_availability_stays_null_when_saving_without_ticking(): void
    {
        $alumnus = $this->mentor(null);

        $this->save($alumnus, ['mentorship_present' => 1]);
        $this->assertDatabaseHas('mentor_profiles', ['alumni_id' => $alumnus->id, 'is_available' => null]);
    }

    public function test_student_cannot_change_mentor_availability_through_the_form(): void
    {
        $student = User::factory()->mahasiswa()->create();
        $other = $this->mentor(true);

        $this->save($student, [
            'nim' => '5026221001', 'study_program' => 'Sistem Informasi',
            'mentorship_present' => 1, 'mentor_available' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('mentor_profiles', ['alumni_id' => $other->id, 'is_available' => true]);
    }

    public function test_student_sees_professional_assets_with_documents_and_no_mentorship_card(): void
    {
        Storage::fake('local');
        $student = User::factory()->mahasiswa()->create();
        $profile = TalentProfile::create(['user_id' => $student->id, 'headline' => 'Dev', 'is_visible' => true]);
        Storage::disk('local')->put('talent-documents/cv.pdf', str_repeat('a', 2 * 1024 * 1024));
        $profile->documents()->create(['type' => 'cv', 'file_name' => 'Alex_Rivera_CV_2024.pdf', 'file_path' => 'talent-documents/cv.pdf']);

        $this->actingAs($student)->get(route('account.edit'))->assertOk()
            ->assertSee('Professional Assets')->assertSee('Click or drag file to this area to upload')
            ->assertSee('Alex_Rivera_CV_2024.pdf')->assertSee('2.0 MB')
            ->assertSee('PDF, DOC, DOCX up to 10MB')
            ->assertDontSee('Mentorship Preferences')->assertDontSee('Looking for a Mentor');
    }

    public function test_student_without_documents_sees_empty_note_and_can_upload_from_the_page(): void
    {
        Storage::fake('local');
        $student = User::factory()->mahasiswa()->create();

        $this->actingAs($student)->get(route('account.edit'))->assertOk()->assertSee('Belum ada dokumen.');

        $this->post(route('talent.documents.store'), ['type' => 'cv', 'file' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf')])
            ->assertSessionHasNoErrors();
        $this->get(route('account.edit'))->assertSee('cv.pdf')->assertDontSee('Belum ada dokumen.');
    }
}
