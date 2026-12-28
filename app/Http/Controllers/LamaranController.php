<?php

namespace App\Http\Controllers;

use App\Models\JobApplication;
use App\Models\JobReferral;
use App\Models\UserNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

// Muhammad Hanif Syahnandra 5026241176
// UC 5.13 - Apply Job Referral
class LamaranController extends Controller
{
    //1.1. create() - Menerima request dari Route saat mahasiswa memilih Apply
    public function create(Request $request, JobReferral $job): View|RedirectResponse
    {
        if ($redirect = $this->guard($request, $job)) {
            return $redirect;
        }

        $documents = $request->user()->talentProfile?->documents()->latest()->get() ?? collect();

        //1.1.1. Membuka Form Apply (mengirim $job dan daftar dokumen mahasiswa ke view jobs.apply)
        return view('jobs.apply', ['job' => $job, 'documents' => $documents]);
    }

    //2.1. review() - Menerima isian form apply dan dokumen yang dipilih mahasiswa
    public function review(Request $request, JobReferral $job): View|RedirectResponse
    {
        if ($redirect = $this->guard($request, $job)) {
            return $redirect;
        }

        // Tombol "Kembali Edit" di halaman ringkasan: kembali ke form dengan isian lama.
        if ($request->boolean('edit')) {
            return redirect()->route('applications.create', $job)->withInput($request->except(['_token', 'edit']));
        }

        $data = $this->validateApplication($request);
        $cv = $request->user()->talentProfile->documents()->findOrFail($data['cv_id']);

        //2.1.1. Menampilkan Ringkasan (view jobs.apply-review, belum menyimpan lamaran)
        return view('jobs.apply-review', ['job' => $job, 'data' => $data, 'cv' => $cv]);
    }

    //Dipicu oleh 3. Klik Kirim: apply() - Menerima request dari Route untuk memproses dan menyimpan lamaran (aktivitas 2.1.2 - 2.1.8.1)
    public function apply(Request $request, JobReferral $job): RedirectResponse
    {
        //2.1.2. Memeriksa Referral & //2.1.5. Melihat Lamaran (lowongan masih buka dan belum pernah dilamar, lewat guard())
        if ($redirect = $this->guard($request, $job)) {
            return $redirect;
        }

        //2.1.3. Mengambil CV & //2.1.4. Mengambil Portofolio (cv_id harus milik mahasiswa yang login, portofolio berupa tautan opsional)
        try {
            $data = $this->validateApplication($request);
        } catch (ValidationException $e) {
            // Jika gagal, kembali ke form (bukan ke URL ringkasan yang hanya bisa POST).
            throw $e->redirectTo(route('applications.create', $job));
        }

        //2.1.6. Menyusun Lamaran & //2.1.7. Menyimpan Lamaran (model JobApplication lewat relasi JobReferral::applications(), status awal pending)
        $job->applications()->create($data + [
            'mahasiswa_id' => $request->user()->id,
            'status' => 'pending',
        ]);

        UserNotification::send($job->alumni, 'job_referral', 'Ada pelamar baru',
            "{$request->user()->name} melamar lowongan {$job->title}.", route('jobs.show', $job));

        //2.1.8. Menampilkan Status & //2.1.8.1. Menampilkan Status Pengajuan (redirect ke detail lowongan dengan flash status)
        return redirect()->route('jobs.show', $job)->with('status', 'Lamaran terkirim. Pantau statusnya di halaman ini.');
    }

    /** Alumni pemilik lowongan menerima / menolak lamaran. */
    public function update(Request $request, JobApplication $application): RedirectResponse
    {
        $application->load('jobReferral');
        abort_unless($application->jobReferral->alumni_id == $request->user()->id, 403);

        $data = $request->validate(['status' => ['required', Rule::in(['pending', 'accepted', 'rejected'])]]);
        $application->update($data);

        UserNotification::send($application->mahasiswa, 'job_referral',
            'Status lamaran: ' . JobApplication::STATUS_LABELS[$data['status']],
            "Lamaran Anda untuk {$application->jobReferral->title} di {$application->jobReferral->company} " .
            strtolower(JobApplication::STATUS_LABELS[$data['status']]) . '.',
            route('jobs.show', $application->jobReferral));

        return back()->with('status', 'Status lamaran diperbarui.');
    }

    //2.1.2. Memeriksa Referral & //2.1.5. Melihat Lamaran
    /** Lowongan harus masih buka dan belum pernah dilamar oleh mahasiswa ini. */
    private function guard(Request $request, JobReferral $job): ?RedirectResponse
    {
        if (! $job->isOpen()) {
            return redirect()->route('jobs.show', $job)->with('status', 'Lowongan ini sudah ditutup.');
        }

        if ($job->applications()->where('mahasiswa_id', $request->user()->id)->exists()) {
            return redirect()->route('jobs.show', $job)->with('status', 'Anda sudah melamar lowongan ini.');
        }

        return null;
    }

    //2.1.3. Mengambil CV & //2.1.4. Mengambil Portofolio
    /** Validasi isian lamaran, dipakai review() dan apply(). */
    private function validateApplication(Request $request): array
    {
        $myDocumentIds = $request->user()->talentProfile?->documents()->pluck('id')->all() ?? [];

        return $request->validate([
            'cv_id' => ['required', Rule::in($myDocumentIds)],
            // Hanya http/https, supaya tidak bisa diisi javascript: dsb. yang nanti dirender sebagai tautan.
            'portfolio_url' => ['nullable', 'url:http,https', 'max:255'],
            'message' => ['required', 'string', 'max:3000'],
        ], ['cv_id.required' => 'Pilih CV yang akan dikirim. Unggah dulu di Profil Talent jika belum ada.'],
            ['cv_id' => 'CV', 'portfolio_url' => 'link portofolio', 'message' => 'alasan melamar']);
    }
}
