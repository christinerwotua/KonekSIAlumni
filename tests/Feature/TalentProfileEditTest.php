<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TalentProfileEditTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_edit_page_has_figma_sections(): void
    {
        $student = User::factory()->mahasiswa()->create();
        $student->talentProfile()->create(['headline' => 'Dev', 'skills' => 'React JS, Figma', 'is_visible' => true]);

        $this->actingAs($student)->get(route('talent.edit'))->assertOk()
            ->assertSee('Edit Profil Talent')->assertSee('Informasi Pribadi')
            ->assertSee('Keahlian &amp; Spesialisasi', false)->assertSee('Ketik keahlian, mis. Python')
            ->assertSee('React JS')->assertSee('Ringkasan Profesional')->assertSee('Pengalaman')
            ->assertSee('Status Pekerjaan')->assertSee('Tersedia untuk Hire')->assertSee('Tampil di Talent Pool')
            ->assertSee('Dokumen Pendukung')->assertSee('Pilih file atau seret &amp; jatuhkan di sini', false)
            ->assertSee('PDF, DOC, DOCX hingga 10MB')
            ->assertSee('form="talent-form"', false)->assertSee('Simpan Perubahan');
    }

    public function test_open_to_hire_is_saved_independently_from_visibility_and_shown_on_detail(): void
    {
        $student = User::factory()->mahasiswa()->create();
        $this->actingAs($student);

        $this->put(route('talent.update'), ['name' => $student->name, 'open_to_hire' => 1, 'is_visible' => 1])
            ->assertSessionHasNoErrors();
        $profile = $student->talentProfile()->firstOrFail();
        $this->assertTrue($profile->open_to_hire);
        $this->assertTrue($profile->is_visible);

        $this->actingAs(User::factory()->alumni()->create())->get(route('talent.show', $profile))->assertOk()
            ->assertSee('Tersedia untuk Hire');

        // Toggle yang dimatikan tidak terkirim oleh browser: harus tersimpan false.
        $this->actingAs($student)->put(route('talent.update'), ['name' => $student->name, 'is_visible' => 1])
            ->assertSessionHasNoErrors();
        $this->assertFalse($profile->fresh()->open_to_hire);
        $this->assertTrue($profile->fresh()->is_visible);

        $this->actingAs(User::factory()->alumni()->create())->get(route('talent.show', $profile))->assertDontSee('Tersedia untuk Hire');
    }

    public function test_toggles_keep_last_input_after_a_failed_validation(): void
    {
        $student = User::factory()->mahasiswa()->create();
        $student->talentProfile()->create(['is_visible' => true, 'open_to_hire' => true]);

        // Kontrol: sebelum ada isian lama, keduanya tampil menyala sesuai data profil.
        $first = $this->actingAs($student)->get(route('talent.edit'))->getContent();
        $this->assertStringContainsString('name="is_visible" value="1" class="peer sr-only" checked', $first);
        $this->assertStringContainsString('name="open_to_hire" value="1" class="peer sr-only" checked', $first);

        // Keduanya dimatikan, tetapi validasi gagal: halaman tidak boleh menyalakannya kembali.
        $this->from(route('talent.edit'))
            ->put(route('talent.update'), ['name' => $student->name, 'phone' => 'abc'])
            ->assertRedirect(route('talent.edit'));

        $html = $this->followingRedirects()->get(route('talent.edit'))->getContent();
        $this->assertStringNotContainsString('name="is_visible" value="1" class="peer sr-only" checked', $html);
        $this->assertStringNotContainsString('name="open_to_hire" value="1" class="peer sr-only" checked', $html);
    }

    public function test_upload_still_works_from_the_new_dropzone_form(): void
    {
        Storage::fake('local');
        $student = User::factory()->mahasiswa()->create();

        $this->actingAs($student)->post(route('talent.documents.store'), [
            'type' => 'cv', 'file' => UploadedFile::fake()->create('Budi_CV.pdf', 100, 'application/pdf'),
        ])->assertSessionHas('status');

        $this->get(route('talent.edit'))->assertOk()->assertSee('Budi_CV.pdf')->assertSee('Hapus dokumen');
    }
}
