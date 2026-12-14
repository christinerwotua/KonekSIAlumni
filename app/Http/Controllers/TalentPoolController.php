<?php

namespace App\Http\Controllers;

use App\Models\TalentProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TalentPoolController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $search = trim((string) $request->query('q'));
        $layout = $request->query('view') === 'list' ? 'list' : 'grid';

        // Daftar dasar: hanya profil yang visibilitasnya aktif, tanpa profil mahasiswa sendiri.
        $visible = fn () => TalentProfile::query()
            ->where('is_visible', true)
            ->when($user->isMahasiswa(), fn ($q) => $q->where('user_id', '!=', $user->id));

        // Pilihan angkatan dibaca dari NIM talent yang tampil; hanya nilai yang ada yang jadi opsi.
        $batches = $visible()->with('user.mahasiswaProfile')->get()
            ->map(fn ($t) => $t->user->mahasiswaProfile?->batchYear())
            ->filter()->unique()->sortDesc()->values();

        $selectedBatches = array_values(array_intersect(
            array_map('intval', array_filter((array) $request->query('batch'), 'is_scalar')),
            $batches->all(),
        ));
        $selectedExpertise = array_values(array_intersect(
            array_filter((array) $request->query('expertise'), 'is_string'),
            TalentProfile::EXPERTISE,
        ));

        $talents = $visible()
            ->with(['user.mahasiswaProfile'])
            ->when($selectedBatches !== [], function ($q) use ($selectedBatches) {
                $yy = array_map(fn ($year) => sprintf('%02d', $year % 100), $selectedBatches);
                $q->whereHas('user.mahasiswaProfile', fn ($p) => $p
                    ->whereRaw('SUBSTR(nim, 5, 2) IN ('.implode(',', array_fill(0, count($yy), '?')).')', $yy));
            })
            ->when($selectedExpertise !== [], fn ($q) => $q->whereIn('expertise', $selectedExpertise))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('headline', 'like', "%{$search}%")
                        ->orWhere('skills', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest('updated_at')
            ->paginate(9)
            ->withQueryString();

        return view('talent.index', [
            'talents' => $talents,
            'layout' => $layout,
            'batches' => $batches,
            'selectedBatches' => $selectedBatches,
            'expertiseOptions' => TalentProfile::EXPERTISE,
            'selectedExpertise' => $selectedExpertise,
            'myProfile' => $user->isMahasiswa() ? $user->talentProfile : null,
        ]);
    }

    /** SD Mengelola Talent Pool: mahasiswa mengubah status tampil/tidak di Talent Pool. */
    public function ubahStatus(Request $request): RedirectResponse
    {
        $profile = $request->user()->talentProfile()->firstOrCreate([], ['is_visible' => false]);
        $profile->update(['is_visible' => ! $profile->is_visible]);

        return back()->with('status', $profile->is_visible
            ? 'Profil talent sekarang tampil di Talent Pool.'
            : 'Profil talent disembunyikan dari Talent Pool.');
    }
}
