<?php

namespace App\Http\Controllers;

use App\Models\Connection;
use App\Models\JobReferral;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

// Muhammad Hanif Syahnandra 5026241176
// UC 5.11 - Melihat Job Referral, UC 5.12 - Melihat Detail Job Referral,
// UC 5.14 - Menambah Job Referral & UC 5.15 - Mengisi Detail Job Referral
class JobReferralController extends Controller
{
    // UC 5.11
    //1.1. index() - Menerima request dari Route saat pengguna memilih menu Job Referral
    public function index(Request $request): View
    {
        // ?q[]=x (bukan teks) dianggap kosong, bukan error.
        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $status = $request->query('status');
        $sort = in_array($request->query('sort'), ['oldest', 'deadline'], true) ? $request->query('sort') : 'latest';

        // Filter lokasi, pencarian nama pemberi referral, dan "Load More" hanya ada di tampilan alumni.
        $isAlumni = $request->user()->isAlumni();
        $locations = $isAlumni ? JobReferral::query()->distinct()->orderBy('location')->pluck('location')->all() : [];
        $location = in_array($request->query('location'), $locations, true) ? $request->query('location') : '';
        $perPage = $isAlumni && is_string($request->query('show')) ? min(max((int) $request->query('show'), 9), 1000) : 9;

        //1.1.1.1. Memuat Daftar (pencarian, filter status, dan urutan dari query string)
        //1.1.1.1.1. Membuka Daftar Referral & //1.1.1.1.2. Membuka Daftar Lowongan (satu query model JobReferral, karena data Lowongan Kerja tersimpan di tabel job_referrals)
        $jobs = JobReferral::query()
            ->with('alumni.alumniProfile')
            ->withCount('applications')
            ->when($search !== '', function ($query) use ($search, $isAlumni) {
                $query->where(function ($q) use ($search, $isAlumni) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('company', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%")
                        ->when($isAlumni, fn ($q) => $q->orWhereHas('alumni', fn ($a) => $a->where('name', 'like', "%{$search}%")));
                });
            })
            ->when(in_array($status, ['open', 'closed'], true), fn ($q) => $q->where('status', $status))
            ->when($location !== '', fn ($q) => $q->where('location', $location))
            ->when($request->boolean('mine') && $isAlumni, fn ($q) => $q->where('alumni_id', $request->user()->id))
            ->when($sort === 'oldest', fn ($q) => $q->oldest('created_at')->orderBy('id'))
            // Batas lamaran terdekat dulu; lowongan tanpa batas waktu di akhir.
            ->when($sort === 'deadline', fn ($q) => $q->orderByRaw('application_deadline IS NULL')->orderBy('application_deadline')->orderByDesc('id'))
            ->when($sort === 'latest', fn ($q) => $q->latest('created_at')->orderByDesc('id'))
            ->paginate($perPage)
            ->withQueryString();

        //1.1.1. Membuka Halaman & //1.1.1.1.3. Menampilkan Hasil (mengirim $jobs dan $sort ke view jobs.index, atau jobs.index-alumni untuk alumni)
        //1.1.1.1.3.1. Menampilkan Daftar Job Referral kepada pengguna
        if ($isAlumni) {
            return view('jobs.index-alumni', ['jobs' => $jobs, 'sort' => $sort, 'locations' => $locations, 'location' => $location]);
        }

        return view('jobs.index', ['jobs' => $jobs, 'sort' => $sort]);
    }

    // UC 5.14 & UC 5.15
    //UC 5.14 | 1.1. create() - Menerima request dari Route saat alumni memilih Tambah Job Referral (role diverifikasi middleware role:alumni)
    public function create(): View
    {
        //UC 5.14 | 1.1.1. Membuka Form Tambah Job Referral
        //UC 5.15 | 1.1. Mengisi Posisi dan Perusahaan & //1.1.1. Membuka Form Persyaratan (kedua form berada dalam satu halaman view jobs.create)
        return view('jobs.create', ['types' => JobReferral::TYPES, 'benefitOptions' => JobReferral::BENEFITS]);
    }

    // UC 5.15
    //2.1. preview() - Menerima isian syarat dan deskripsi dari Form Persyaratan Lowongan
    public function preview(Request $request): View|RedirectResponse
    {
        // Tombol "Kembali Edit" di halaman pratinjau: kembali ke form dengan isian lama.
        if ($request->boolean('edit')) {
            return redirect()->route('jobs.create')->withInput($request->except(['_token', 'edit']));
        }

        //3.1. Memvalidasi Detail Lowongan & //3.1.1. Memvalidasi Detail Data Lowongan (dijalankan sebelum pratinjau tampil, lewat validateJob())
        $data = $this->validateJob($request);

        //3.1.2. Menyiapkan Referral (objek JobReferral di memori, belum disimpan ke database)
        //3.1.3. Menyimpan Detail Lowongan (dibawa sebagai isian tersembunyi di pratinjau; penyimpanan ke database dilakukan store() pada UC 5.14)
        //2.1.1. Menampilkan Pratinjau, //3.1.4. Menampilkan Hasil & //3.1.4.1. Menampilkan Detail Siap Disimpan (view jobs.preview)
        return view('jobs.preview', ['job' => new JobReferral($data), 'data' => $data]);
    }

    // UC 5.14
    //2.1. store() - Menerima request dari Route untuk menyimpan Job Referral setelah dipratinjau
    public function store(Request $request): RedirectResponse
    {
        //2.1.1. Memeriksa Pembuat (role diverifikasi middleware role:alumni, data alumni via $request->user())
        //2.1.2. Memvalidasi Data Lowongan
        try {
            $data = $this->validateJob($request);
        } catch (ValidationException $e) {
            // Jika gagal, kembali ke form (bukan ke URL pratinjau yang hanya bisa POST).
            throw $e->redirectTo(route('jobs.create'));
        }

        //2.1.3. Menyimpan Data Lowongan & //2.1.4. Menyimpan Referral (satu baris JobReferral lewat relasi User::jobReferrals(), alumni_id terisi otomatis)
        $job = $request->user()->jobReferrals()->create($data + ['status' => 'open']);

        //2.1.5. Menampilkan Hasil & //2.1.5.1. Menampilkan Konfirmasi Job Referral (redirect ke detail lowongan dengan flash status)
        return redirect()->route('jobs.show', $job)->with('status', 'Lowongan berhasil dipublikasikan.');
    }

    // UC 5.12
    //1.1. show() - Menerima request dari Route saat pengguna memilih salah satu Job Referral
    public function show(Request $request, JobReferral $job): View
    {
        //1.1.1.1. Memuat Detail
        //1.1.1.1.1. Membaca Referral & //1.1.1.1.2. Membaca Detail Lowongan (Route Model Binding JobReferral $job, lalu memuat profil alumni pemberi referral)
        $job->load('alumni.alumniProfile');
        $user = $request->user();
        $isOwner = $job->alumni_id == $user->id;

        //1.1.1. Membuka Detail & //1.1.1.1.3. Menampilkan Detail (mengirim data lowongan ke view jobs.show; daftar pelamar hanya untuk alumni pemilik)
        //1.1.1.1.3.1. Menampilkan Detail Job Referral kepada pengguna
        return view('jobs.show', [
            'job' => $job,
            'isOwner' => $isOwner,
            'applications' => $isOwner
                ? $job->applications()->with(['mahasiswa.mahasiswaProfile', 'mahasiswa.talentProfile', 'cv'])->latest()->get()
                : collect(),
            'myApplication' => $user->isMahasiswa()
                ? $job->applications()->where('mahasiswa_id', $user->id)->first()
                : null,
        ]);
    }

    // Christine Rotua Deborah Hutabarat
    // UC 5.24 - Melihat Profil Pemberi Job Referral
    // SD 5.24.2

    // 3.1. ambilDataAlumni(idAlumni) - Menerima request
    // untuk melihat profil alumni pemberi Job Referral
    public function ambilDataAlumni(Request $request, User $user): View
    {
        abort_unless($user->isAlumni(), 404);

        // 3.1.1. ambilDataAlumni() - Meminta data profil
        // alumni melalui model User
        $user = $user->ambilDataAlumni();

        // 3.1.2. detailProfilAlumni - Menerima data profil alumni

        // Mengambil status koneksi mahasiswa dengan alumni
        $connection = $request->user()->isMahasiswa()
            ? Connection::where('mahasiswa_id', $request->user()->id)->where('alumni_id', $user->id)->first()
            : null;

        // Menampilkan halaman detail profil alumni
        return view('alumni.show', [
            'alumnus' => $user,
            'connection' => $connection,
            'backUrl' => $request->query('back'),
        ]);
    }

    /** Alumni pemilik membuka / menutup lowongan. */
    public function toggleStatus(Request $request, JobReferral $job): RedirectResponse
    {
        abort_unless($job->alumni_id == $request->user()->id, 403);

        $job->update(['status' => $job->status === 'open' ? 'closed' : 'open']);

        return back()->with('status', $job->status === 'open' ? 'Lowongan dibuka kembali.' : 'Lowongan ditutup.');
    }

    // UC 5.14 & UC 5.15
    //UC 5.14 | 2.1.2. Validasi Data Lowongan & //UC 5.15 | 3.1.1. Validasi Detail Data Lowongan
    /** Validasi detail lowongan, dipakai preview() dan store(). */
    private function validateJob(Request $request): array
    {
        return $request->validate([
            'company' => ['required', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:255'],
            'location' => ['required', 'string', 'max:255'],
            'job_type' => ['required', Rule::in(JobReferral::TYPES)],
            'description' => ['required', 'string', 'max:5000'],
            'responsibilities' => ['nullable', 'string', 'max:5000'],
            'requirements' => ['required', 'string', 'max:5000'],
            'benefits' => ['nullable', 'array'],
            'benefits.*' => ['string', Rule::in(JobReferral::BENEFITS)],
            'application_deadline' => ['required', 'date', 'after_or_equal:today'],
        ], [], [
            'company' => 'nama perusahaan',
            'title' => 'posisi',
            'location' => 'lokasi kerja',
            'job_type' => 'tipe pekerjaan',
            'description' => 'deskripsi pekerjaan',
            'responsibilities' => 'tanggung jawab utama',
            'requirements' => 'kualifikasi',
            'application_deadline' => 'batas waktu lamaran',
        ]);
    }
}
