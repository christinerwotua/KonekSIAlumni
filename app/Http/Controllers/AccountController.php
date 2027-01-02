<?php

namespace App\Http\Controllers;

use App\Models\AlumniProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AccountController extends Controller
{
    private const MIN_GRADUATION_YEAR = 1960;

    public function openAccountSetting(Request $request): View
    {
        $user = $request->user()->load([
            'alumniProfile',
            'mahasiswaProfile',
            'mentorProfile',
            'talentProfile.documents',
        ]);

        $graduationYears = [];

        if ($user->isAlumni()) {
            $years = range(
                $this->maxGraduationYear(),
                self::MIN_GRADUATION_YEAR
            );

            $graduationYears = array_combine($years, $years);
        }

        return view('account.edit', [
            'user' => $user,
            'graduationYears' => $graduationYears,
            'industries' => array_combine(
                AlumniProfile::INDUSTRIES,
                AlumniProfile::INDUSTRIES
            ),
        ]);
    }

    public function updateDataAkun(Request $request): RedirectResponse
    {
        $user = $request->user();

        // ==========================================
        // 1. VALIDASI DATA AKUN
        // ==========================================

        $rules = [
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'email' => [
                'required',
                'email',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'photo' => [
                'nullable',
                'image',
                'max:2048',
            ],
        ];

        // Validasi khusus alumni
        if ($user->isAlumni()) {
            $rules += [
                'graduation_year' => [
                    'nullable',
                    'integer',
                    'between:' . self::MIN_GRADUATION_YEAR . ',' . $this->maxGraduationYear(),
                ],
                'major' => [
                    'nullable',
                    'string',
                    'max:255',
                ],
                'company' => [
                    'nullable',
                    'string',
                    'max:255',
                ],
                'job_title' => [
                    'nullable',
                    'string',
                    'max:255',
                ],
                'location' => [
                    'nullable',
                    'string',
                    'max:255',
                ],
                'linkedin_url' => [
                    'nullable',
                    'url:http,https',
                    'max:255',
                ],
                'industry' => [
                    'nullable',
                    'string',
                    Rule::in(AlumniProfile::INDUSTRIES),
                ],
                'bio' => [
                    'nullable',
                    'string',
                    'max:3000',
                ],
            ];
        } else {
            // Validasi khusus mahasiswa
            $rules += [
                'nim' => [
                    'required',
                    'string',
                    'max:20',
                    Rule::unique('mahasiswa_profiles', 'nim')
                        ->ignore($user->id, 'user_id'),
                ],
                'study_program' => [
                    'required',
                    'string',
                    'max:255',
                ],
            ];
        }

        // UC 5.3 | Task 3 - Mengelola Account Settings Mahasiswa
        // 4.1. Validasi data perubahan akun

        $data = $request->validate($rules, [], [
            'name' => 'nama lengkap',
            'photo' => 'foto profil',
            'graduation_year' => 'tahun lulus',
            'major' => 'jurusan',
            'location' => 'lokasi',
            'linkedin_url' => 'link LinkedIn',
            'industry' => 'industri',
            'company' => 'perusahaan',
            'job_title' => 'jabatan',
            'study_program' => 'program studi',
            'nim' => 'NIM',
        ]);

        // ==========================================
        // 2. MENYIMPAN FOTO PROFIL
        // ==========================================

        if ($request->hasFile('photo')) {
            if ($user->profile_photo) {
                Storage::disk('local')->delete($user->profile_photo);
            }

            $user->profile_photo = $request
                ->file('photo')
                ->store('profile-photos', 'local');
        }

        // ==========================================
        // 3. MENYIMPAN PERUBAHAN DATA AKUN
        // ==========================================

        if ($user->isAlumni()) {
            // ---------- Account Settings Alumni ----------
            // Christine Rotua Deborah Hutabarat
            // UC 5.23 - Mengelola Account Settings Alumni
            // SD 5.23.2

            // Memanggil method pada model User
            $user->updateDataAkun($data);

            // Mengelola preferensi mentoring alumni
            if (
                $user->mentorProfile &&
                $request->boolean('mentorship_present')
            ) {
                $available = $request->boolean('mentor_available');

                if (
                    $available !==
                    (bool) $user->mentorProfile->is_available
                ) {
                    $user->mentorProfile->update([
                        'is_available' => $available,
                    ]);
                }
            }
        } else {
            // ---------- Account Settings Mahasiswa ----------
            // Muhammad Ziyaad Syafiq
            // Task 3 - Mengelola Account Settings Mahasiswa

            // Memanggil method pada model User
            // untuk memperbarui data akun mahasiswa
            $user->updateDataMahasiswa($data);
        }

        // ==========================================
        // 4. KONFIRMASI PERUBAHAN BERHASIL
        // ==========================================

        return redirect()
            ->route('dashboard')
            ->with(
                'status',
                'Perubahan akun berhasil disimpan.'
            );
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => [
                'required',
                'current_password',
            ],
            'password' => [
                'required',
                'confirmed',
                Password::min(8),
            ],
        ], [], [
            'current_password' => 'password saat ini',
            'password' => 'password baru',
        ]);

        $request->user()->update([
            'password' => $data['password'],
        ]);

        return back()->with(
            'status',
            'Password berhasil diganti.'
        );
    }

    // Christine Rotua Deborah Hutabarat
    // UC 5.25 - Logout
    // SD 5.25.2

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing');
    }

    private function maxGraduationYear(): int
    {
        return (int) date('Y') + 1;
    }
}
