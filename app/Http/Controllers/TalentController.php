<?php

namespace App\Http\Controllers;

use App\Models\TalentDocument;
use App\Models\TalentProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TalentController extends Controller
{
    public function edit(Request $request): View
    {
        $profile = $request->user()->talentProfile()->firstOrCreate([], ['is_visible' => false]);
        $profile->load('documents');

        return view('talent.edit', [
            'profile' => $profile,
            'user' => $request->user()->load('mahasiswaProfile'),
            'documentTypes' => TalentDocument::TYPES,
            'expertiseOptions' => array_combine(TalentProfile::EXPERTISE, TalentProfile::EXPERTISE),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'headline' => ['nullable', 'string', 'max:255'],
            'expertise' => ['nullable', 'string', Rule::in(TalentProfile::EXPERTISE)],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9][0-9\s\-().]{5,}$/'],
            // Hanya http/https: nilainya dirender sebagai tautan di profil yang dilihat alumni.
            'linkedin_url' => ['nullable', 'url:http,https', 'max:255'],
            'skills' => ['nullable', 'string', 'max:1000'],
            'bio' => ['nullable', 'string', 'max:3000'],
            'experience' => ['nullable', 'string', 'max:3000'],
        ], [], ['headline' => 'peran saat ini', 'expertise' => 'bidang keahlian', 'phone' => 'nomor telepon', 'linkedin_url' => 'link LinkedIn', 'skills' => 'keahlian', 'bio' => 'ringkasan profesional', 'experience' => 'pengalaman']);

        $user = $request->user();
        $user->update(['name' => $data['name']]);

        $user->talentProfile()->updateOrCreate([], [
            'headline' => $data['headline'] ?? null,
            'expertise' => $data['expertise'] ?? null,
            'phone' => $data['phone'] ?? null,
            'linkedin_url' => $data['linkedin_url'] ?? null,
            'skills' => $data['skills'] ?? null,
            'bio' => $data['bio'] ?? null,
            'experience' => $data['experience'] ?? null,
            // Checkbox yang tidak dicentang tidak dikirim browser, sehingga boolean() memastikan nilainya tersimpan false (0).
            'is_visible' => $request->boolean('is_visible'),
            'open_to_hire' => $request->boolean('open_to_hire'),
        ]);

        return redirect()->route('talent.index')->with('status', 'Profil talent berhasil disimpan.');
    }

    /**
     * TASK 17 — Melihat Detail Profil Talent
     * SD 5.17.2 · RD 5.17.1
     * Aktor Alumni · Named route talent.show
     *
     * Menampilkan profil talent dan dokumen yang diizinkan. Pemilik dapat melihat profil tersembunyi.
     */
    public function showTalent(Request $request, TalentProfile $talent): View
    {
        // [SD 5.17.2 | Implementasi] Profil tersembunyi hanya dapat dibuka oleh pemilik.
        abort_unless($talent->is_visible || $talent->user_id == $request->user()->id, 404);

        // [SD 5.17.2 | 1.1.1.1 dan 1.1.1.1.1] Route model binding menggantikan find(id), lalu relasi profil dan dokumen dimuat.
        $talent->load(['user.mahasiswaProfile', 'documents']);

        // [SD 5.17.2 | 1.1.1.1.1.1 dan 1.1.1.1.1.1.1] dataProfilTalent diteruskan ke view detail.
        return view('talent.show', ['talent' => $talent]);
    }
}
