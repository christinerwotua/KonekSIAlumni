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

        $talents = TalentProfile::query()
            ->with(['user.mahasiswaProfile'])
            // Hanya tampilkan profil yang visibilitasnya aktif, dan kecualikan profil mahasiswa sendiri dari daftar.
            ->where('is_visible', true)
            ->when($user->isMahasiswa(), fn ($q) => $q->where('user_id', '!=', $user->id))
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

    public function show(Request $request, TalentProfile $talent): View
    {
        // Profil yang belum diaktifkan hanya bisa dilihat pemiliknya.
        abort_unless($talent->is_visible || $talent->user_id == $request->user()->id, 404);

        $talent->load(['user.mahasiswaProfile', 'documents']);

        return view('talent.show', ['talent' => $talent]);
    }
}
