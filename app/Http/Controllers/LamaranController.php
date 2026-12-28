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

class LamaranController extends Controller
{
    /** SD Apply Job Referral: buka form apply. */
    public function create(Request $request, JobReferral $job): View|RedirectResponse
    {
        if ($redirect = $this->guard($request, $job)) {
            return $redirect;
        }

        $documents = $request->user()->talentProfile?->documents()->latest()->get() ?? collect();

        return view('jobs.apply', ['job' => $job, 'documents' => $documents]);
    }

    /** SD Apply Job Referral: validasi isian, lalu tampilkan ringkasan pengajuan. */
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

        return view('jobs.apply-review', ['job' => $job, 'data' => $data, 'cv' => $cv]);
    }

    /** SD Apply Job Referral: kirim lamaran setelah ringkasan dikonfirmasi. */
    public function store(Request $request, JobReferral $job): RedirectResponse
    {
        if ($redirect = $this->guard($request, $job)) {
            return $redirect;
        }

        try {
            $data = $this->validateApplication($request);
        } catch (ValidationException $e) {
            // Jika gagal, kembali ke form (bukan ke URL ringkasan yang hanya bisa POST).
            throw $e->redirectTo(route('applications.create', $job));
        }

        $job->applications()->create($data + [
            'mahasiswa_id' => $request->user()->id,
            'status' => 'pending',
        ]);

        UserNotification::send($job->alumni, 'job_referral', 'Ada pelamar baru',
            "{$request->user()->name} melamar lowongan {$job->title}.", route('jobs.show', $job));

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

    /** Validasi isian lamaran, dipakai review() dan store(). */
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
