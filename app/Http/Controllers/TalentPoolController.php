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

        // Mengambil parameter pencarian dan tampilan
        $search = trim((string) $request->query('q'));

        $layout = $request->query('view') === 'list'
            ? 'list'
            : 'grid';

        // ==========================================
        // 1. MENGAMBIL DATA PROFIL TALENT
        // ==========================================

        // Hanya profil yang visibilitasnya aktif
        // Profil mahasiswa sendiri tidak ditampilkan
        $visible = fn () => TalentProfile::query()
            ->where('is_visible', true)
            ->when(
                $user->isMahasiswa(),
                fn ($q) => $q->where('user_id', '!=', $user->id)
            );

        // ==========================================
        // 2. MENGAMBIL PILIHAN FILTER ANGKATAN
        // ==========================================

        $batches = $visible()
            ->with('user.mahasiswaProfile')
            ->get()
            ->map(
                fn ($talent) => $talent->user
                    ?->mahasiswaProfile
                    ?->batchYear()
            )
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        // Validasi pilihan angkatan dari query parameter
        $selectedBatches = array_values(array_intersect(
            array_map(
                'intval',
                array_filter(
                    (array) $request->query('batch'),
                    'is_scalar'
                )
            ),
            $batches->all()
        ));

        // ==========================================
        // 3. MENGAMBIL PILIHAN FILTER KEAHLIAN
        // ==========================================

        $selectedExpertise = array_values(array_intersect(
            array_filter(
                (array) $request->query('expertise'),
                'is_string'
            ),
            TalentProfile::EXPERTISE
        ));

        // ==========================================
        // 4. MENAMPILKAN DAFTAR TALENT
        // ==========================================

        $talents = $visible()
            ->with([
                'user.mahasiswaProfile',
            ])

            // Filter berdasarkan angkatan
            ->when(
                $selectedBatches !== [],
                function ($query) use ($selectedBatches) {
                    $yy = array_map(
                        fn ($year) => sprintf('%02d', $year % 100),
                        $selectedBatches
                    );

                    $placeholders = implode(
                        ',',
                        array_fill(0, count($yy), '?')
                    );

                    $query->whereHas(
                        'user.mahasiswaProfile',
                        fn ($profile) => $profile->whereRaw(
                            "SUBSTR(nim, 5, 2) IN ($placeholders)",
                            $yy
                        )
                    );
                }
            )

            // Filter berdasarkan keahlian
            ->when(
                $selectedExpertise !== [],
                fn ($query) => $query->whereIn(
                    'expertise',
                    $selectedExpertise
                )
            )

            // Pencarian nama, headline, dan skills
            ->when(
                $search !== '',
                function ($query) use ($search) {
                    $query->where(function ($q) use ($search) {
                        $q->where(
                            'headline',
                            'like',
                            "%{$search}%"
                        )
                        ->orWhere(
                            'skills',
                            'like',
                            "%{$search}%"
                        )
                        ->orWhereHas(
                            'user',
                            fn ($userQuery) => $userQuery->where(
                                'name',
                                'like',
                                "%{$search}%"
                            )
                        );
                    });
                }
            )

            ->latest('updated_at')
            ->paginate(9)
            ->withQueryString();

        // ==========================================
        // 5. MENAMPILKAN HALAMAN TALENT POOL
        // ==========================================

        return view('talent.index', [
            'talents' => $talents,
            'layout' => $layout,
            'batches' => $batches,
            'selectedBatches' => $selectedBatches,
            'expertiseOptions' => TalentProfile::EXPERTISE,
            'selectedExpertise' => $selectedExpertise,

            // Mengambil profil talent milik mahasiswa
            'myProfile' => $user->isMahasiswa()
                ? $user->talentProfile
                : null,
        ]);
    }

    // ==========================================
    // MENGUBAH STATUS TALENT POOL
    // ==========================================

    // Muhammad Ziyaad Syafiq
    // UC 5.4 - Mengelola Talent Pool Mahasiswa
    // SD 5.4.2

    public function ubahStatus(Request $request): RedirectResponse
    {
        $user = $request->user();

        // Memastikan hanya mahasiswa yang dapat mengubah status
        abort_unless($user->isMahasiswa(), 403);

        // Mengambil atau membuat profil talent mahasiswa
        $profile = $user->talentProfile()->firstOrCreate(
            [],
            [
                'is_visible' => false,
            ]
        );

        // Mengubah status visibilitas Talent Pool
        $profile->update([
            'is_visible' => ! $profile->is_visible,
        ]);

        // Menampilkan konfirmasi perubahan status
        return redirect()
            ->route('talent.index')
            ->with(
                'status',
                $profile->is_visible
                    ? 'Profil talent sekarang tampil di Talent Pool.'
                    : 'Profil talent disembunyikan dari Talent Pool.'
            );
    }
}
