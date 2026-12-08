<?php

namespace Tests\Feature;

use App\Http\Controllers\TalentController;
use App\Models\MentoringRequest;
use App\Models\MentorProfile;
use App\Models\TalentDocument;
use App\Models\TalentProfile;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Mockery;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class MentoringTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_student_can_search_for_a_mentor_and_open_the_booking_form(): void
    {
        $student = User::factory()->mahasiswa()->create();
        $mentor = $this->mentor();
        $other = $this->mentor('Akuntansi');
        $document = $this->existingDocument($student);
        $form = route('mentoring.create', $mentor);

        $this->actingAs($student)->get(route('mentoring.index', ['q' => 'Analisis Data']))
            ->assertOk()
            ->assertSee($mentor->alumni->name)
            ->assertDontSee($other->alumni->name)
            ->assertSee('Book Session')
            ->assertSee($form);

        $this->get($form)->assertOk()
            ->assertViewIs('mentoring.create')
            ->assertSee($mentor->alumni->name)
            ->assertSee($document->file_name)
            ->assertSee('Gunakan CV yang sudah tersimpan')
            ->assertSeeInOrder(['Tujuan Mentoring', 'Pengalaman & Persiapan', 'Ketersediaan Waktu', 'Pesan Tambahan (Opsional)'])
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="attachment"', false)
            ->assertSee('maks. 10 MB');
        $this->get(route('mentoring.create', 999999))->assertNotFound();
    }

    public function test_job_filter_and_company_search_survive_mentor_pagination(): void
    {
        $student = User::factory()->mahasiswa()->create();
        for ($index = 0; $index < 10; $index++) {
            $this->mentor()->alumni->alumniProfile()->updateOrCreate([], [
                'job_title' => 'Data Analyst', 'company' => 'Studio Data',
            ]);
        }
        $other = $this->mentor();
        $other->alumni->alumniProfile()->updateOrCreate([], [
            'job_title' => 'Auditor', 'company' => 'Studio Data',
        ]);
        $filters = ['q' => 'Studio Data', 'job' => 'Data Analyst'];
        $secondPage = route('mentoring.index', $filters + ['page' => 2]);

        $this->actingAs($student)->get(route('mentoring.index', $filters))->assertOk()
            ->assertSee('Load More Mentors')
            ->assertSee($secondPage)
            ->assertDontSee($other->alumni->name)
            ->assertViewHas('mentors', fn ($mentors) => $mentors->total() === 10 && $mentors->count() === 9);

        $this->get($secondPage)->assertOk()->assertDontSee('Load More Mentors')
            ->assertViewHas('mentors', fn ($mentors) => $mentors->total() === 10 && $mentors->count() === 1);
    }

    public function test_mentor_search_can_be_reset_when_no_mentors_match(): void
    {
        $student = User::factory()->mahasiswa()->create();
        $mentor = $this->mentor();
        $mentor->alumni->alumniProfile()->updateOrCreate([], ['job_title' => 'Data Analyst']);
        $hub = route('mentoring.index');

        $response = $this->actingAs($student)->get(route('mentoring.index', [
            'q' => 'Kata kunci tanpa hasil',
            'job' => 'Data Analyst',
        ]))->assertOk()->assertSee('Mentor tidak ditemukan')->assertDontSee($mentor->alumni->name);

        $html = new \DOMDocument;
        $html->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $reset = (new \DOMXPath($html))->query('//a[normalize-space(.) = "Reset filter"]')->item(0);
        $this->assertSame($hub, $reset?->getAttribute('href'));

        $this->get($hub)->assertOk()->assertDontSee('Reset filter')->assertSee($mentor->alumni->name)
            ->assertSee(route('mentoring.create', $mentor));
    }

    public function test_industry_experience_and_availability_combine_with_search_and_paginate(): void
    {
        $student = User::factory()->mahasiswa()->create();
        $matching = ['industry' => 'Teknologi', 'experience_years' => 5, 'is_available' => true];
        for ($index = 0; $index < 10; $index++) {
            $this->mentor()->update($matching);
        }

        $this->mentor()->update(['industry' => 'Keuangan'] + $matching);
        $this->mentor()->update(['experience_years' => 4] + $matching);
        $unavailable = $this->mentor();
        $unavailable->update(['is_available' => false] + $matching);
        $this->mentor('Akuntansi')->update($matching);
        $legacy = $this->mentor();
        $filters = ['q' => 'Analisis Data', 'industry' => 'Teknologi', 'experience' => '5', 'availability' => '1'];
        $pageTwo = route('mentoring.index', $filters + ['page' => 2]);

        $this->actingAs($student)->get(route('mentoring.index', $filters))->assertOk()
            ->assertSee('Reset filter')->assertSee($pageTwo)->assertDontSee($legacy->alumni->name)
            ->assertViewHas('mentors', fn ($mentors) => $mentors->total() === 10 && $mentors->count() === 9);
        $this->get($pageTwo)->assertOk()
            ->assertViewHas('mentors', fn ($mentors) => $mentors->total() === 10 && $mentors->count() === 1);
        $this->get(route('mentoring.index', ['availability' => '0']))->assertOk()
            ->assertSee($unavailable->alumni->name)->assertDontSee($legacy->alumni->name)
            ->assertViewHas('mentors', fn ($mentors) => $mentors->total() === 1);
        $this->get(route('mentoring.index'))->assertOk()
            ->assertSee($legacy->alumni->name)->assertViewHas('mentors', fn ($mentors) => $mentors->total() === 15);
    }

    public function test_registered_alumni_manages_filter_data_from_own_mentor_profile(): void
    {
        $email = 'mentor-filter@example.test';
        $this->post(route('register.store'), [
            'role' => 'alumni',
            'name' => 'Mentor Filter Uji',
            'email' => $email,
            'password' => 'MentorFilter123!',
            'password_confirmation' => 'MentorFilter123!',
            'graduation_year' => 2022,
        ])->assertRedirect(route('login', ['role' => 'alumni']));

        $alumni = User::where('email', $email)->sole();
        $student = User::factory()->mahasiswa()->create();
        $hub = route('mentoring.index');
        $profile = route('mentor-profile.update');
        $this->actingAs($student)->get($hub)->assertOk()->assertDontSee($alumni->name);
        $this->put($profile, ['expertise' => 'Analisis Data'])->assertForbidden();

        $details = ['expertise' => 'Analisis Data', 'industry' => 'Teknologi', 'experience_years' => 3, 'is_available' => '0'];
        $this->actingAs($alumni)->put($profile, $details)->assertRedirect($hub);
        $this->assertDatabaseHas('mentor_profiles', [
            'alumni_id' => $alumni->id, 'industry' => 'Teknologi', 'experience_years' => 3, 'is_available' => false,
        ]);
        $this->put($profile, ['experience_years' => -1, 'is_available' => 'unknown'] + $details)
            ->assertSessionHasErrors(['experience_years', 'is_available']);

        $this->actingAs($student)->get(route('mentoring.index', [
            'industry' => 'Teknologi', 'experience' => '3', 'availability' => '0',
        ]))->assertOk()->assertSee($alumni->name)->assertSee(route('mentoring.create', $alumni->mentorProfile));

        $this->actingAs($alumni)->put($profile, [
            'expertise' => 'Analisis Data', 'industry' => '', 'experience_years' => '', 'is_available' => '',
        ])->assertRedirect($hub);
        $this->assertDatabaseHas('mentor_profiles', [
            'alumni_id' => $alumni->id, 'industry' => null, 'experience_years' => null, 'is_available' => null,
        ]);
    }

    public function test_stored_cv_is_reopened_and_selected_when_validation_fails(): void
    {
        $student = User::factory()->mahasiswa()->create();
        $document = $this->existingDocument($student);
        $mentor = $this->mentor();
        $form = route('mentoring.create', $mentor);

        $this->actingAs($student)->from($form)->post(route('mentoring.store', $mentor), $this->application([
            'cv_id' => $document->id,
            'topic' => '',
        ]))->assertRedirect($form)->assertSessionHasErrors('topic')->assertSessionHasInput('cv_id', $document->id);

        $response = $this->withCookie(config('session.cookie'), session()->getId())->get($form)->assertOk();
        $html = new \DOMDocument;
        $html->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $options = new \DOMXPath($html);
        $this->assertSame(1, $options->query('//details[@id="stored-cv-options" and @open]')->length);
        $this->assertSame(1, $options->query('//select[@id="cv_id"]/option[@selected and @value="'.$document->id.'"]')->length);
        $this->assertDatabaseCount('mentoring_requests', 0);
    }

    public function test_booking_requires_a_student_account(): void
    {
        $mentor = $this->mentor();
        $this->get(route('mentoring.index'))->assertRedirect(route('login'));
        $this->get(route('mentoring.create', $mentor))->assertRedirect(route('login'));
        $this->post(route('mentoring.store', $mentor), $this->application())->assertRedirect(route('login'));
        $this->actingAs($mentor->alumni)->get(route('mentoring.create', $mentor))->assertForbidden();
        $this->post(route('mentoring.store', $mentor), $this->application())->assertForbidden();
    }

    public function test_student_can_submit_an_existing_document(): void
    {
        Storage::fake('local');
        $student = User::factory()->mahasiswa()->create();
        $mentor = $this->mentor();
        $document = $this->existingDocument($student);

        $response = $this->actingAs($student)->post(route('mentoring.store', $mentor), $this->application([
            'cv_id' => $document->id,
        ]));

        $submission = MentoringRequest::sole();
        $form = route('mentoring.create', $mentor);
        $details = route('mentoring.show', $submission);
        $response->assertRedirect($form)->assertSessionHas('status', 'Pengajuan mentoring terkirim.');
        $this->get($form)->assertOk()->assertViewIs('mentoring.create')
            ->assertSee('Pengajuan mentoring terkirim.')->assertSee('Lihat Detail Pengajuan')->assertSee($details);
        $this->get($form)->assertOk()->assertDontSee('Pengajuan mentoring terkirim.');
        $this->get($details)->assertOk()->assertSee($document->file_name);
        $this->assertSame($document->id, $submission->cv_id);
        $this->assertDatabaseCount('mentoring_requests', 1);
        $this->assertDatabaseCount('notifications', 1);
        $this->assertDatabaseCount('talent_documents', 1);
        Storage::disk('local')->assertDirectoryEmpty(TalentDocument::MENTORING_DIRECTORY);
    }

    public function test_student_can_submit_without_a_cv(): void
    {
        $student = User::factory()->mahasiswa()->create();
        $mentor = $this->mentor();

        $this->actingAs($student)->get(route('mentoring.create', $mentor))->assertOk()
            ->assertDontSee('Gunakan CV yang sudah tersimpan');
        $this->post(route('mentoring.store', $mentor), $this->application())
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('mentoring_requests', [
            'mahasiswa_id' => $student->id, 'cv_id' => null, 'additional_message' => null, 'status' => 'pending',
        ]);
        $this->assertDatabaseCount('talent_profiles', 0);
    }

    public function test_experience_and_additional_message_are_saved_and_visible_to_the_assigned_mentor(): void
    {
        $student = User::factory()->mahasiswa()->create();
        $mentor = $this->mentor();
        $otherMentor = $this->mentor();
        $data = $this->application([
            'experience' => "Semester enam.\nSedang menyiapkan portofolio riset UX.",
            'additional_message' => 'Mohon beri masukan untuk studi kasus kedua.',
        ]);

        $this->actingAs($student)->post(route('mentoring.store', $mentor), $data)
            ->assertRedirect(route('mentoring.create', $mentor))
            ->assertSessionHasNoErrors();

        $submission = MentoringRequest::sole();
        $this->assertDatabaseHas('mentoring_requests', [
            'id' => $submission->id,
            'goal' => $data['goal'],
            'topic' => $data['topic'],
            'experience' => $data['experience'],
            'additional_message' => $data['additional_message'],
            'proposed_schedule' => $submission->proposed_schedule->toDateTimeString(),
            'response_message' => null,
        ]);
        $this->assertSame($data['proposed_schedule'], $submission->proposed_schedule->format('Y-m-d\TH:i'));

        $details = route('mentoring.show', $submission);
        $this->actingAs($mentor->alumni)->get($details)->assertOk()->assertSeeInOrder([
            $data['topic'], $data['goal'], 'Pengalaman & Persiapan', $data['experience'], 'Jadwal usulan',
            'Pesan Tambahan', $data['additional_message'],
        ]);
        $notification = route('notifications.show', $mentor->alumni->inbox()->sole());
        $this->get($notification)->assertOk()->assertSeeInOrder([
            $student->name, 'Permintaan Mentoring', $data['topic'], $data['goal'], $data['experience'],
            $data['additional_message'], 'Terima Permintaan', 'Tolak',
        ]);
        $this->actingAs($otherMentor->alumni)->get($details)->assertForbidden();
        $this->get($notification)->assertNotFound();
    }

    public function test_form_restores_experience_and_message_when_schedule_validation_fails(): void
    {
        $student = User::factory()->mahasiswa()->create();
        $mentor = $this->mentor();
        $form = route('mentoring.create', $mentor);
        $data = $this->application([
            'proposed_schedule' => now()->subDay()->format('Y-m-d\TH:i'),
            'additional_message' => 'Apakah saya perlu membawa contoh proyek?',
        ]);

        $this->actingAs($student)->from($form)->post(route('mentoring.store', $mentor), $data)
            ->assertRedirect($form)
            ->assertSessionHasErrors('proposed_schedule')
            ->assertSessionHasInput('experience', $data['experience'])
            ->assertSessionHasInput('additional_message', $data['additional_message']);

        $this->get($form)->assertOk()->assertSee($data['experience'])->assertSee($data['additional_message'])
            ->assertSee('value="'.$data['proposed_schedule'].'"', false);
        $this->assertDatabaseCount('mentoring_requests', 0);
    }

    public function test_experience_is_required_and_additional_message_has_a_length_limit(): void
    {
        $student = User::factory()->mahasiswa()->create();
        $mentor = $this->mentor();
        $form = route('mentoring.create', $mentor);

        $this->actingAs($student)->from($form)->post(route('mentoring.store', $mentor), $this->application([
            'experience' => '',
            'additional_message' => str_repeat('a', 3001),
        ]))->assertRedirect($form)->assertSessionHasErrors(['experience', 'additional_message']);

        $this->assertDatabaseCount('mentoring_requests', 0);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_form_can_render_validation_errors_for_non_text_fields(): void
    {
        $student = User::factory()->mahasiswa()->create();
        $mentor = $this->mentor();
        $form = route('mentoring.create', $mentor);

        $this->actingAs($student)->from($form)->post(route('mentoring.store', $mentor), $this->application([
            'experience' => ['invalid-experience'],
            'additional_message' => ['invalid-message'],
        ]))->assertRedirect($form)->assertSessionHasErrors(['experience', 'additional_message']);

        $this->get($form)->assertOk()->assertDontSee('invalid-experience')->assertDontSee('invalid-message');
        $this->assertDatabaseCount('mentoring_requests', 0);
    }

    #[TestWith(['pdf'])]
    #[TestWith(['doc'])]
    #[TestWith(['docx'])]
    public function test_accepted_formats_are_stored_as_the_students_cv(string $extension): void
    {
        $storage = Storage::fake('local');
        $student = User::factory()->mahasiswa()->create();
        $mentor = $this->mentor();
        $file = $this->cv($extension);

        $response = $this->actingAs($student)->post(route('mentoring.store', $mentor), $this->application([
            'attachment' => $file,
        ]));

        $submission = MentoringRequest::sole();
        $document = TalentDocument::sole();
        $details = route('mentoring.show', $submission);
        $response->assertRedirect(route('mentoring.create', $mentor))
            ->assertSessionHas('status', 'Pengajuan mentoring terkirim.')
            ->assertSessionHas('submitted_mentoring_request_id', $submission->id);
        $this->assertSame($student->id, $document->talentProfile->user_id);
        $this->assertFalse($document->talentProfile->is_visible);
        $this->assertSame('cv', $document->type);
        $this->assertSame("sample-cv.{$extension}", $document->file_name);
        $this->assertStringStartsWith(TalentDocument::MENTORING_DIRECTORY.'/', $document->file_path);
        $this->assertNotSame($document->file_name, basename($document->file_path));
        $storage->assertExists($document->file_path);
        $this->assertSame($file->getContent(), $storage->get($document->file_path));
        $this->assertDatabaseHas('mentoring_requests', [
            'id' => $submission->id, 'mahasiswa_id' => $student->id, 'mentor_id' => $mentor->id,
            'cv_id' => $document->id, 'status' => 'pending',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $mentor->alumni_id, 'type' => 'mentoring', 'link' => $details, 'is_read' => false,
        ]);
        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_new_cv_takes_precedence_and_is_hidden_on_a_visible_talent_profile(): void
    {
        $storage = Storage::fake('local');
        $student = User::factory()->mahasiswa()->create();
        $mentor = $this->mentor();
        $outsider = User::factory()->alumni()->create();
        $existing = $this->existingDocument($student);
        $profile = $existing->talentProfile;
        $profile->update(['is_visible' => true]);
        $storage->put($existing->file_path, $this->cv('pdf')->getContent());

        $this->actingAs($student)->post(route('mentoring.store', $mentor), $this->application([
            'cv_id' => $existing->id,
            'attachment' => $this->cv('pdf'),
        ]))->assertSessionHasNoErrors();

        $submission = MentoringRequest::sole();
        $document = $submission->cv;
        $download = route('talent.documents.download', $document);
        $this->assertNotSame($existing->id, $document->id);
        $this->assertSame($profile->id, $document->talent_profile_id);
        $this->assertTrue($profile->fresh()->is_visible);
        $this->assertDatabaseCount('notifications', 1);
        $this->assertDatabaseCount('talent_documents', 2);

        $this->get($download)->assertDownload($document->file_name);
        $this->actingAs($mentor->alumni)->get($download)->assertDownload($document->file_name);
        $this->actingAs($outsider)->get(route('talent.show', $profile))->assertOk()
            ->assertSee($existing->file_name)->assertDontSee($document->file_name)->assertDontSee($download);
        $this->get($download)->assertForbidden();
        $this->get(route('talent.documents.download', $existing))->assertDownload($existing->file_name);
    }

    public function test_a_foreign_document_cannot_be_submitted_even_with_a_new_upload(): void
    {
        $storage = Storage::fake('local');
        $student = User::factory()->mahasiswa()->create();
        $mentor = $this->mentor();
        $foreign = $this->existingDocument(User::factory()->mahasiswa()->create());
        $submissionUrl = route('mentoring.store', $mentor);

        $this->actingAs($student)->post($submissionUrl, $this->application(['cv_id' => $foreign->id]))
            ->assertSessionHasErrors(['cv_id' => 'Pilih dokumen milik Anda sendiri.']);
        $this->post($submissionUrl, $this->application(['cv_id' => $foreign->id, 'attachment' => $this->cv('pdf')]))
            ->assertSessionHasErrors('cv_id');
        $this->assertDatabaseCount('mentoring_requests', 0);
        $this->assertDatabaseCount('talent_documents', 1);
        $storage->assertDirectoryEmpty(TalentDocument::MENTORING_DIRECTORY);
    }

    #[TestWith(['format', 'CV harus berformat PDF, DOC, atau DOCX.'])]
    #[TestWith(['size', 'Ukuran CV maksimal 10 MB.'])]
    public function test_invalid_attachments_are_rejected(string $case, string $message): void
    {
        $storage = Storage::fake('local');
        $student = User::factory()->mahasiswa()->create();
        $mentor = $this->mentor();
        $invalidContent = tmpfile();
        fwrite($invalidContent, 'This is plain text.');
        $file = $case === 'format'
            ? new UploadedFile(stream_get_meta_data($invalidContent)['uri'], 'fake.pdf', 'application/pdf', null, true)
            : UploadedFile::fake()->create('large.pdf', 10241, 'application/pdf');

        $this->actingAs($student)->from(route('mentoring.create', $mentor))
            ->post(route('mentoring.store', $mentor), $this->application(['attachment' => $file]))
            ->assertRedirect(route('mentoring.create', $mentor))
            ->assertSessionHasErrors(['attachment' => $message]);
        $this->assertDatabaseCount('mentoring_requests', 0);
        $this->assertDatabaseCount('talent_documents', 0);
        $storage->assertDirectoryEmpty(TalentDocument::MENTORING_DIRECTORY);
    }

    public function test_mentoring_request_requires_topic_goal_and_a_future_schedule(): void
    {
        $student = User::factory()->mahasiswa()->create();
        $mentor = $this->mentor();

        $this->actingAs($student)->post(route('mentoring.store', $mentor), ['proposed_schedule' => now()->subDay()->toDateTimeString()])
            ->assertSessionHasErrors(['topic', 'goal', 'experience', 'proposed_schedule']);
        $this->assertDatabaseCount('mentoring_requests', 0);
    }

    public function test_notification_failure_rolls_back_submission_and_removes_the_file(): void
    {
        $storage = Storage::fake('local');
        $student = User::factory()->mahasiswa()->create();
        $mentor = $this->mentor();
        DB::unprepared("CREATE TRIGGER reject_mentoring_notification BEFORE INSERT ON notifications
            BEGIN SELECT RAISE(ABORT, 'simulated write failure'); END");

        $this->actingAs($student)->post(route('mentoring.store', $mentor), $this->application([
            'attachment' => $this->cv('pdf'),
        ]))->assertServerError();

        $this->assertDatabaseCount('talent_profiles', 0);
        $this->assertDatabaseCount('talent_documents', 0);
        $this->assertDatabaseCount('mentoring_requests', 0);
        $this->assertDatabaseCount('notifications', 0);
        $storage->assertDirectoryEmpty(TalentDocument::MENTORING_DIRECTORY);
    }

    public function test_failed_file_write_removes_the_partial_upload_and_does_not_submit(): void
    {
        $storage = Storage::fake('local');
        $disk = Mockery::mock($storage);
        $disk->shouldReceive('putFileAs')->once()->andReturnUsing(function (string $directory, UploadedFile $file, string $name) use ($storage): bool {
            $storage->put($directory.'/'.$name, 'partial write');

            return false;
        });
        Storage::set('local', $disk);
        $student = User::factory()->mahasiswa()->create();
        $mentor = $this->mentor();

        $this->actingAs($student)->post(route('mentoring.store', $mentor), $this->application([
            'attachment' => $this->cv('pdf'),
        ]))->assertSessionHasErrors(['attachment' => 'CV gagal disimpan. Silakan coba lagi.']);

        $this->assertDatabaseCount('talent_profiles', 0);
        $this->assertDatabaseCount('talent_documents', 0);
        $this->assertDatabaseCount('mentoring_requests', 0);
        $this->assertDatabaseCount('notifications', 0);
        $storage->assertDirectoryEmpty(TalentDocument::MENTORING_DIRECTORY);
    }

    #[TestWith(['accepted', 'diterima', 'rejected', false])]
    #[TestWith(['rejected', 'ditolak', 'accepted', false])]
    #[TestWith(['accepted', 'diterima', 'rejected', true])]
    #[TestWith(['rejected', 'ditolak', 'accepted', true])]
    public function test_only_the_assigned_mentor_can_respond_and_only_once(string $decision, string $label, string $repeat, bool $fromNotification): void
    {
        $student = User::factory()->mahasiswa()->create();
        $mentor = $this->mentor();
        $outsider = $this->mentor();
        $this->actingAs($student)->post(route('mentoring.store', $mentor), $this->application())->assertSessionHasNoErrors();
        $submission = MentoringRequest::sole();
        $details = route('mentoring.show', $submission);
        $respond = route('mentoring.respond', $submission);
        $received = $mentor->alumni->inbox()->sole();
        $receivedUrl = route('notifications.show', $received);
        $origin = $fromNotification ? $receivedUrl : $details;
        $alumniInbox = route('notifications.alumni');
        $studentInbox = route('notifications.mahasiswa');

        $this->get($details)->assertOk()->assertDontSee('Terima Permintaan');
        $this->patch($respond, ['status' => $decision])->assertForbidden();
        $this->actingAs($outsider->alumni)->get($details)->assertForbidden();
        $this->patch($respond, ['status' => $decision])->assertForbidden();
        $this->get($receivedUrl)->assertNotFound();

        $this->actingAs($mentor->alumni)->get(route('notifications.index'))->assertRedirect($alumniInbox);
        $this->get($alumniInbox)->assertOk()->assertSee('Permintaan mentoring baru')->assertSee($receivedUrl);
        $this->get($studentInbox)->assertForbidden();
        $this->get($receivedUrl)->assertOk()->assertSee($details)->assertSee('Buka')
            ->assertSee('action="'.$respond.'"', false)->assertSee('name="_method" value="PATCH"', false)
            ->assertSee('Terima Permintaan')->assertSee('Tolak');
        $this->assertTrue($received->fresh()->is_read);
        $this->get($details)->assertOk()->assertSee('Terima Permintaan')->assertSee('Tolak');
        $this->from($origin)->patch($respond, ['status' => 'pending'])->assertSessionHasErrors('status');
        $this->from($origin)->patch($respond, ['status' => $decision, 'response_message' => 'Tanggapan pertama'])
            ->assertRedirect($origin)->assertSessionHas('status', 'Tanggapan terkirim ke mahasiswa.');
        $this->get($origin)->assertOk()->assertSee(ucfirst($label))->assertSee('Tanggapan terkirim ke mahasiswa.');
        $this->get($receivedUrl)->assertOk()->assertSee(ucfirst($label))->assertSee($details)
            ->assertDontSee('action="'.$respond.'"', false);
        $this->get($details)->assertOk()->assertDontSee('Terima Permintaan');
        $this->from($origin)->patch($respond, ['status' => $repeat, 'response_message' => 'Tanggapan kedua'])
            ->assertRedirect($origin)
            ->assertSessionHasErrors(['status' => 'Pengajuan ini sudah pernah ditanggapi.']);
        $this->withCookie(config('session.cookie'), session()->getId())->get($receivedUrl)
            ->assertOk()->assertSee('Pengajuan ini sudah pernah ditanggapi.');

        $submission->refresh();
        $this->assertSame($decision, $submission->status);
        $this->assertSame('Tanggapan pertama', $submission->response_message);
        $this->assertNotNull($submission->responded_at);
        $result = $student->inbox()->sole();
        $this->assertSame("Pengajuan mentoring {$label}", $result->title);
        $this->assertSame($details, $result->link);
        $resultUrl = route('notifications.show', $result);
        $this->actingAs($student)->get(route('notifications.index'))->assertRedirect($studentInbox);
        $this->get($studentInbox)->assertOk()->assertSee($result->title)->assertSee($resultUrl);
        $this->get($alumniInbox)->assertForbidden();
        $this->get($resultUrl)->assertOk()->assertSee($details)->assertDontSee('Terima Permintaan');
    }

    #[TestWith(['other-type'])]
    #[TestWith(['wrong-route'])]
    #[TestWith(['external-origin'])]
    #[TestWith(['different-mentor'])]
    public function test_only_notifications_linked_to_the_recipients_mentoring_request_offer_decisions(string $case): void
    {
        $student = User::factory()->mahasiswa()->create();
        $mentor = $this->mentor();
        $recipient = $case === 'different-mentor' ? $this->mentor() : $mentor;
        $this->actingAs($student)->post(route('mentoring.store', $mentor), $this->application())->assertSessionHasNoErrors();
        $submission = MentoringRequest::sole();

        $type = $case === 'other-type' ? 'connection' : 'mentoring';
        $link = match ($case) {
            'wrong-route' => route('alumni.show', $mentor->alumni),
            'external-origin' => 'https://example.test'.route('mentoring.show', $submission, absolute: false),
            default => route('mentoring.show', $submission),
        };
        $notification = UserNotification::send($recipient->alumni, $type, 'Pemberitahuan', 'Pesan untuk penerima.', $link);

        $this->actingAs($recipient->alumni)->get(route('notifications.show', $notification))
            ->assertOk()->assertSee('Pesan untuk penerima.')->assertSee('Buka')->assertSee($link)
            ->assertDontSee('Terima Permintaan')->assertDontSee('name="status" value="rejected"', false);
        $this->assertTrue($notification->fresh()->is_read);
        $this->assertSame('pending', $submission->fresh()->status);
    }

    public function test_talent_detail_route_loads_profile_and_documents_only_for_allowed_viewers(): void
    {
        $student = User::factory()->mahasiswa()->create();
        $alumni = User::factory()->alumni()->create();
        $document = $this->existingDocument($student);
        $profile = $document->talentProfile;
        $profile->update(['headline' => 'UI Designer', 'is_visible' => false]);
        $detail = route('talent.show', $profile);

        $this->assertSame(TalentController::class.'@showTalent', Route::getRoutes()->getByName('talent.show')->getActionName());
        $this->get($detail)->assertRedirect(route('login'));
        $this->actingAs($alumni)->get($detail)->assertNotFound();
        $this->get(route('talent.show', 999999))->assertNotFound();

        $this->actingAs($student)->get($detail)->assertOk()->assertSee($document->file_name);

        $profile->update(['is_visible' => true]);
        $this->actingAs($alumni)->get($detail)->assertOk()
            ->assertViewIs('talent.show')
            ->assertViewHas('talent', fn (TalentProfile $talent) => $talent->is($profile)
                && $talent->relationLoaded('documents') && $talent->user->relationLoaded('mahasiswaProfile'))
            ->assertSee($student->name)->assertSee('UI Designer')->assertSee($document->file_name);
    }

    public function test_talent_visibility_and_standard_document_management_still_work(): void
    {
        $storage = Storage::fake('local');
        $student = User::factory()->mahasiswa()->create();
        $other = User::factory()->alumni()->create();
        $profile = $student->talentProfile()->create(['headline' => 'UI Designer', 'is_visible' => false]);
        $portfolio = $this->cv('pdf');

        $this->actingAs($student)->post(route('talent.documents.store'), ['type' => 'portofolio', 'file' => $portfolio])
            ->assertSessionHas('status');
        $document = $profile->documents()->sole();
        $storage->assertExists($document->file_path);
        $this->get(route('talent.edit'))->assertOk()->assertSee($document->file_name);
        $this->get(route('talent.show', $profile))->assertOk()->assertSee($document->file_name);

        $this->actingAs($other)->get(route('talent.show', $profile))->assertNotFound();
        $this->get(route('talent.documents.download', $document))->assertForbidden();

        $this->actingAs($student)->put(route('talent.update'), [
            'name' => $student->name, 'headline' => 'UI Designer', 'is_visible' => 1,
        ])->assertRedirect(route('talent.index'));
        $this->actingAs($other)->get(route('talent.index'))->assertOk()->assertSee($student->name);
        $this->get(route('talent.show', $profile))->assertOk()->assertSee('UI Designer')->assertSee($document->file_name);

        $this->actingAs($student)->delete(route('talent.documents.destroy', $document))->assertSessionHas('status');
        $this->assertModelMissing($document);
        $storage->assertMissing($document->file_path);
    }

    public function test_student_can_change_own_talent_visibility_from_the_pool(): void
    {
        $student = User::factory()->mahasiswa()->create();
        $alumni = User::factory()->alumni()->create();
        $profile = $student->talentProfile()->create(['is_visible' => false]);
        $index = route('talent.index');
        $detail = route('talent.show', $profile);
        $status = route('talent.status');

        $this->actingAs($alumni)->patch($status)->assertForbidden();
        $this->get($detail)->assertNotFound();

        $this->actingAs($student)->get($index)->assertOk()->assertSee($status);
        $this->from($index)->patch($status)->assertRedirect($index)
            ->assertSessionHas('status', 'Profil talent sekarang tampil di Talent Pool.');
        $this->assertTrue($profile->refresh()->is_visible);
        $this->actingAs($alumni)->get($detail)->assertOk();

        $this->actingAs($student)->from($index)->patch($status)->assertRedirect($index)
            ->assertSessionHas('status', 'Profil talent disembunyikan dari Talent Pool.');
        $this->assertFalse($profile->refresh()->is_visible);
        $this->get($detail)->assertOk();
        $this->actingAs($alumni)->get($detail)->assertNotFound();
    }

    private function mentor(string $expertise = 'Analisis Data'): MentorProfile
    {
        return User::factory()->alumni()->create()->mentorProfile()->create(['expertise' => $expertise]);
    }

    private function existingDocument(User $student): TalentDocument
    {
        return $student->talentProfile()->create()->documents()->create([
            'type' => 'cv', 'file_name' => 'cv-existing.pdf', 'file_path' => 'talent-documents/cv-existing.pdf',
        ]);
    }

    private function cv(string $extension): UploadedFile
    {
        $name = "sample-cv.{$extension}";

        return new UploadedFile(__DIR__.'/../Fixtures/'.$name, $name, null, null, true);
    }

    /** @param array<string, mixed> $overrides */
    private function application(array $overrides = []): array
    {
        return $overrides + [
            'topic' => 'Persiapan portofolio',
            'goal' => 'Mendapat masukan untuk karier pertama.',
            'experience' => 'Sedang mengerjakan proyek akhir dan menyiapkan CV.',
            'proposed_schedule' => now()->addWeek()->format('Y-m-d\TH:i'),
        ];
    }
}
