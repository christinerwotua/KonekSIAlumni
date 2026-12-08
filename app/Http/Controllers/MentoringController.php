<?php

namespace App\Http\Controllers;

use App\Models\AlumniProfile;
use App\Models\MentoringRequest;
use App\Models\MentorProfile;
use App\Models\TalentDocument;
use App\Models\UserNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class MentoringController extends Controller
{
    /**
     * TASK 16 — Mengakses Mentoring Hub
     * SD 5.16.2 · RD 5.16.1
     * Aktor Mahasiswa · Named route mentoring.index
     *
     * Menampilkan daftar mentor pada Mentoring Hub mahasiswa.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        if ($user->isAlumni()) {
            $mentorProfile = $user->mentorProfile;

            return view('mentoring.alumni', [
                'mentorProfile' => $mentorProfile,
                'requests' => $mentorProfile
                    ? $mentorProfile->requests()->with('mahasiswa.mahasiswaProfile')->latest()->get()
                    : collect(),
            ]);
        }

        $search = $request->query('q');
        $search = is_string($search) ? trim($search) : '';
        $job = $request->query('job');
        $jobs = AlumniProfile::query()
            ->whereHas('user.mentorProfile')
            ->whereNotNull('job_title')
            ->where('job_title', '<>', '')
            ->distinct()
            ->orderBy('job_title')
            ->pluck('job_title');
        $job = $jobs->containsStrict($job) ? $job : null;
        $mentorProfiles = MentorProfile::query()->whereHas('alumni', fn ($alumni) => $alumni->where('role', 'alumni'));
        $industries = (clone $mentorProfiles)
            ->whereNotNull('industry')
            ->where('industry', '<>', '')
            ->distinct()
            ->orderBy('industry')
            ->pluck('industry');
        $industry = $request->query('industry');
        $industry = $industries->containsStrict($industry) ? $industry : null;

        $experienceOptions = ['1', '3', '5', '10'];
        $experience = $request->query('experience');
        $experience = in_array($experience, $experienceOptions, true) ? $experience : null;
        $availability = $request->query('availability');
        $availability = in_array($availability, ['1', '0'], true) ? $availability : null;

        // [SD 5.16.2 | 1.1.1.1] all() direalisasikan dengan query mentor, pencarian, dan paginasi.
        $mentors = $mentorProfiles
            ->with('alumni.alumniProfile')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('expertise', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('industry', 'like', "%{$search}%")
                        ->orWhereHas('alumni', fn ($a) => $a->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('alumni.alumniProfile', fn ($profile) => $profile
                            ->where('company', 'like', "%{$search}%")
                            ->orWhere('job_title', 'like', "%{$search}%"));
                });
            })
            ->when($job !== null, fn ($query) => $query
                ->whereHas('alumni.alumniProfile', fn ($profile) => $profile->where('job_title', $job)))
            ->when($industry !== null, fn ($query) => $query->where('industry', $industry))
            ->when($experience !== null, fn ($query) => $query->where('experience_years', '>=', (int) $experience))
            ->when($availability !== null, fn ($query) => $query->where('is_available', $availability === '1'))
            ->latest()
            ->orderByDesc('id')
            ->paginate(9)
            ->withQueryString();

        // [SD 5.16.2 | 1.1.1.1.1 dan 1.1.1.1.1.1] Hasil query diteruskan sebagai daftarMentor.
        // [SD 5.16.2 | 1.1.1.1.1.1.1] loadView(daftarMentor) membuka Hub.
        return view('mentoring.mahasiswa', [
            'mentors' => $mentors,
            'search' => $search,
            'job' => $job,
            'jobs' => $jobs,
            'industries' => $industries,
            'industry' => $industry,
            'experienceOptions' => $experienceOptions,
            'experience' => $experience,
            'availability' => $availability,
            'hasFilters' => $search !== '' || $job !== null || $industry !== null || $experience !== null || $availability !== null,
            'myRequests' => MentoringRequest::with('mentor.alumni')
                ->where('mahasiswa_id', $user->id)->latest()->get(),
        ]);
    }

    /**
     * TASK 18 — Mengajukan Mentoring
     * SD 5.18.2 · RD 5.18.1
     * Aktor Mahasiswa · Named route mentoring.create
     *
     * Menampilkan formulir sesuai mentor yang dipilih lewat Book Session.
     */
    public function formPengajuan(Request $request, MentorProfile $mentor): View
    {
        // [SD 5.18.2 | 1.1.1.1 dan 1.1.1.1.1] Route model binding menggantikan find(id) dan menyediakan dataMentor.
        $mentor->load('alumni.alumniProfile');

        // [SD 5.18.2 | 1.1.1.1.1.1 dan 1.1.1.1.1.1.1] dataMentor diteruskan ke view formulir.
        return view('mentoring.create', [
            'mentor' => $mentor,
            'documents' => $request->user()->talentProfile?->documents()->latest()->get() ?? collect(),
        ]);
    }

    /**
     * TASK 19 — Mengisi Form Pengajuan Mentoring
     * SD 5.19.2 · RD 5.19.1
     * Aktor Mahasiswa · Named route mentoring.store
     *
     * Memvalidasi pengajuan, menghubungkan CV opsional, dan memberi notifikasi kepada mentor.
     */
    public function ajukan(Request $request, MentorProfile $mentor): RedirectResponse
    {
        $student = $request->user();
        $myDocumentIds = $student->talentProfile?->documents()->pluck('id')->all() ?? [];

        // [SD 5.19.2 | ALT | 4.1.1.1 dan 4.1.2] Laravel mengembalikan pesanKesalahan ke formulir saat validasi gagal.
        $data = $request->validate([
            'goal' => ['required', 'string', 'max:3000'],
            'topic' => ['required', 'string', 'max:255'],
            'experience' => ['required', 'string', 'max:3000'],
            // [SD 5.19.2 | 3 dan 3.1] Validasi jadwal dan pesan yang dikirim melalui setJadwalDanPesan(jadwal, pesan).
            'proposed_schedule' => ['required', 'date', 'after:now'],
            'additional_message' => ['nullable', 'string', 'max:3000'],
            'cv_id' => ['nullable', Rule::in($myDocumentIds)],
            'attachment' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
        ], [
            'cv_id.in' => 'Pilih dokumen milik Anda sendiri.',
            'attachment.uploaded' => 'CV gagal diunggah. Periksa ukuran file, lalu coba lagi.',
            'attachment.file' => 'Lampiran CV harus berupa file.',
            'attachment.mimes' => 'CV harus berformat PDF, DOC, atau DOCX.',
            'attachment.max' => 'Ukuran CV maksimal 10 MB.',
        ], [
            'goal' => 'tujuan mentoring',
            'topic' => 'topik',
            'experience' => 'latar belakang atau pengalaman',
            'proposed_schedule' => 'jadwal',
            'additional_message' => 'pesan tambahan',
            'cv_id' => 'CV',
        ]);

        // [SD 5.19.2 | Implementasi] Tanpa file baru, cv_id tetap memakai pilihan dokumen yang sudah divalidasi.
        $attachment = $data['attachment'] ?? null;
        unset($data['attachment']);
        $path = $attachment?->hashName(TalentDocument::MENTORING_DIRECTORY);

        try {
            // [SD 5.19.2 | Implementasi] Simpan file baru ke disk privat sebelum membuat Dokumen Talent.
            if ($attachment && $attachment->store(TalentDocument::MENTORING_DIRECTORY, 'local') === false) {
                throw ValidationException::withMessages(['attachment' => 'CV gagal disimpan. Silakan coba lagi.']);
            }

            $mentoringRequest = DB::transaction(function () use ($student, $mentor, $data, $attachment, $path): MentoringRequest {
                if ($attachment) {
                    // [SD 5.19.2 | OPT | 4.1.1.2 dan 4.1.1.2.1] create(dataDokumen) mengembalikan ID CV yang tersimpan.
                    $profile = $student->talentProfile()->firstOrCreate([], ['is_visible' => false]);
                    $data['cv_id'] = $profile->documents()->create([
                        'type' => 'cv',
                        'file_name' => Str::limit($attachment->getClientOriginalName(), 255, ''),
                        'file_path' => $path,
                    ])->id;
                }

                // [SD 5.19.2 | 4.1.1.3 dan 4.1.1.3.1] create(dataPengajuan) menyimpan isian tervalidasi dan mengembalikan pengajuan.
                $mentoringRequest = $mentor->requests()->create($data + [
                    'mahasiswa_id' => $student->id,
                    'status' => 'pending',
                ]);

                // [SD 5.19.2 | 4.1.1.4 dan 4.1.1.4.1] UserNotification::send menyimpan notifikasiPermintaan.
                UserNotification::send($mentor->alumni, 'mentoring', 'Permintaan mentoring baru',
                    "{$student->name} mengajukan mentoring: {$data['topic']}.",
                    route('mentoring.show', $mentoringRequest));

                return $mentoringRequest;
            });
        } catch (Throwable $exception) {
            // [SD 5.19.2 | Implementasi] Setelah transaksi gagal, hapus file yang tidak ikut di-rollback oleh database.
            if ($path !== null) {
                Storage::disk('local')->delete($path);
            }

            throw $exception;
        }

        // [SD 5.19.2 | 4.1.1.5 dan 4.1.3] statusPengiriman kembali ke Formulir Pengajuan melalui GET.
        return redirect()->route('mentoring.create', $mentor)->with([
            'status' => 'Pengajuan mentoring terkirim.',
            'submitted_mentoring_request_id' => $mentoringRequest->getKey(),
        ]);
    }

    /**
     * TASK 20 — Menanggapi Permintaan Mentoring
     * SD 5.20.2 · RD 5.20.1
     * Aktor Alumni mentor terkait · Named route mentoring.respond
     *
     * Menyimpan satu keputusan per pengajuan dan memberi notifikasi hasil kepada mahasiswa.
     */
    public function kelolaPengajuan(Request $request, MentoringRequest $mentoringRequest): RedirectResponse
    {
        // [SD 5.20.2 | 1.1.1.1 dan 1.1.1.1.1] Route model binding menggantikan find(id) dan menyediakan dataPengajuan.
        $mentoringRequest->load('mentor');

        // [SD 5.20.2 | ALT | 1.1.1.2] Pengajuan di luar wewenang mentor ditolak dengan 403.
        abort_unless(
            (int) $mentoringRequest->mentor->alumni_id === (int) $request->user()->id,
            403
        );

        // [SD 5.20.2 | ALT | 1.1.1.2 dan 1.1.2] Pengajuan yang sudah ditanggapi mengembalikan pesanKesalahan ke halaman asal.
        if ($mentoringRequest->status !== 'pending') {
            return back()->withErrors([
                'status' => 'Pengajuan ini sudah pernah ditanggapi.',
            ]);
        }

        // [SD 5.20.2 | Implementasi] Validasi keputusan dan pesan sebelum menyimpan tanggapan.
        $data = $request->validate([
            'status' => ['required', Rule::in(['accepted', 'rejected'])],
            'response_message' => ['nullable', 'string', 'max:3000'],
        ], [], [
            'response_message' => 'tanggapan',
        ]);

        // [SD 5.20.2 | ALT | 1.1.1.3 dan 1.1.1.4] Terima atau tolak hanya jika status masih pending saat update.
        $updated = MentoringRequest::query()
            ->whereKey($mentoringRequest->getKey())
            ->where('status', 'pending')
            ->update($data + [
                'responded_at' => now(),
            ]);

        // [SD 5.20.2 | 1.1.1.3.1 dan 1.1.1.4.1] Satu baris terbarui menandakan statusDiperbarui.
        if ($updated !== 1) {
            return back()->withErrors([
                'status' => 'Pengajuan ini sudah pernah ditanggapi.',
            ]);
        }

        // [SD 5.20.2 | 1.1.1.5 dan 1.1.1.5.1] UserNotification::send menyimpan notifikasiHasil untuk mahasiswa.
        UserNotification::send(
            $mentoringRequest->mahasiswa,
            'mentoring',
            'Pengajuan mentoring '.($data['status'] === 'accepted' ? 'diterima' : 'ditolak'),
            "{$request->user()->name} ".
                ($data['status'] === 'accepted' ? 'menerima' : 'menolak').
                " pengajuan mentoring \"{$mentoringRequest->topic}\".",
            route('mentoring.show', $mentoringRequest)
        );

        // [SD 5.20.2 | 1.1.1.6 dan 1.1.3] Konfirmasi keputusan kembali ke Detail Notifikasi atau halaman asal.
        return back()->with('status', 'Tanggapan terkirim ke mahasiswa.');
    }
}
