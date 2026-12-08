<?php

namespace App\Http\Controllers;

use App\Models\Connection;
use App\Models\JobReferral;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class JobReferralController extends Controller
{
    /** SD Melihat Job Referral */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $status = $request->query('status');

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
            ->latest()
            ->paginate(9)
            ->withQueryString();

        return view('jobs.index', ['jobs' => $jobs]);
    }

    /** SD Menambah Job Referral: buka form tambah. */
    public function create(): View
    {
        return view('jobs.create');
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
    /** SD Melihat Profil Pemberi Job Referral: data alumni pemberi referral. */
    public function ambilDataAlumni(Request $request, User $user): View
    {
        abort_unless($user->isAlumni(), 404);

        $user->load(['alumniProfile', 'mentorProfile', 'jobReferrals' => fn ($q) => $q->latest()->take(5)]);

        $connection = $request->user()->isMahasiswa()
            ? Connection::where('mahasiswa_id', $request->user()->id)->where('alumni_id', $user->id)->first()
            : null;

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
            'description' => ['required', 'string', 'max:5000'],
            'requirements' => ['required', 'string', 'max:5000'],
            'application_deadline' => ['required', 'date', 'after_or_equal:today'],
        ], [], [
            'company' => 'nama perusahaan',
            'title' => 'posisi',
            'location' => 'lokasi kerja',
            'description' => 'deskripsi pekerjaan',
            'requirements' => 'kualifikasi',
            'application_deadline' => 'batas waktu lamaran',
        ]);
    }
}
