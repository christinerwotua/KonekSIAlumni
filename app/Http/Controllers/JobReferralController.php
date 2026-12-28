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

class JobReferralController extends Controller
{
    /** SD Melihat Job Referral */
    public function index(Request $request): View
    {
        // ?q[]=x (bukan teks) dianggap kosong, bukan error.
        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $status = $request->query('status');
        $sort = in_array($request->query('sort'), ['oldest', 'deadline'], true) ? $request->query('sort') : 'latest';

        $jobs = JobReferral::query()
            ->with('alumni.alumniProfile')
            ->withCount('applications')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('company', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%");
                });
            })
            ->when(in_array($status, ['open', 'closed'], true), fn ($q) => $q->where('status', $status))
            ->when($request->boolean('mine') && $request->user()->isAlumni(), fn ($q) => $q->where('alumni_id', $request->user()->id))
            ->when($sort === 'oldest', fn ($q) => $q->oldest('created_at')->orderBy('id'))
            // Batas lamaran terdekat dulu; lowongan tanpa batas waktu di akhir.
            ->when($sort === 'deadline', fn ($q) => $q->orderByRaw('application_deadline IS NULL')->orderBy('application_deadline')->orderByDesc('id'))
            ->when($sort === 'latest', fn ($q) => $q->latest('created_at')->orderByDesc('id'))
            ->paginate(9)
            ->withQueryString();

        return view('jobs.index', ['jobs' => $jobs, 'sort' => $sort]);
    }

    /** SD Menambah Job Referral: buka form tambah. */
    public function create(): View
    {
        return view('jobs.create', ['types' => JobReferral::TYPES, 'benefitOptions' => JobReferral::BENEFITS]);
    }

    /** SD Mengisi Detail Job Referral: validasi isian form, lalu tampilkan pratinjau. */
    public function preview(Request $request): View|RedirectResponse
    {
        // Tombol "Kembali Edit" di halaman pratinjau: kembali ke form dengan isian lama.
        if ($request->boolean('edit')) {
            return redirect()->route('jobs.create')->withInput($request->except(['_token', 'edit']));
        }

        $data = $this->validateJob($request);

        return view('jobs.preview', ['job' => new JobReferral($data), 'data' => $data]);
    }

    /** SD Menambah Job Referral: simpan lowongan setelah dipratinjau. */
    public function store(Request $request): RedirectResponse
    {
        try {
            $data = $this->validateJob($request);
        } catch (ValidationException $e) {
            // Jika gagal, kembali ke form (bukan ke URL pratinjau yang hanya bisa POST).
            throw $e->redirectTo(route('jobs.create'));
        }

        $job = $request->user()->jobReferrals()->create($data + ['status' => 'open']);

        return redirect()->route('jobs.show', $job)->with('status', 'Lowongan berhasil dipublikasikan.');
    }

    /** SD Melihat Detail Job Referral */
    public function show(Request $request, JobReferral $job): View
    {
        $job->load('alumni.alumniProfile');
        $user = $request->user();
        $isOwner = $job->alumni_id == $user->id;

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
