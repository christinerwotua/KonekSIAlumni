<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function displayFormRegistrasi(Request $request): View
    {
        $role = $request->query('role') === User::ROLE_MAHASISWA
            ? User::ROLE_MAHASISWA
            : User::ROLE_ALUMNI;

        return view('auth.register', ['role' => $role]);
    }

    public function updateDataAkun(Request $request): RedirectResponse
    {
        $isMahasiswa = $request->input('role') === User::ROLE_MAHASISWA;

        $data = $request->validate([
            'role' => [
                'required',
                Rule::in([
                    User::ROLE_MAHASISWA,
                    User::ROLE_ALUMNI,
                ]),
            ],
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email',
            ],
            'password' => [
                'required',
                'confirmed',
                Password::min(8),
            ],

            // Data khusus mahasiswa
            'nim' => [
                Rule::requiredIf($isMahasiswa),
                'nullable',
                'string',
                'max:20',
                'unique:mahasiswa_profiles,nim',
            ],
            'study_program' => [
                Rule::requiredIf($isMahasiswa),
                'nullable',
                'string',
                'max:255',
            ],

            // Data khusus alumni
            'graduation_year' => [
                Rule::requiredIf(! $isMahasiswa),
                'nullable',
                'integer',
                'between:1960,' . (date('Y') + 1),
            ],
        ], [], [
            'name' => 'nama lengkap',
            'nim' => 'NIM',
            'study_program' => 'program studi',
            'graduation_year' => 'tahun lulus',
        ]);

        // ==========================================
        // REGISTRASI ALUMNI
        // Christine Rotua Deborah Hutabarat
        // UC 5.21 - Registrasi Akun Alumni
        // SD 5.21.2
        // ==========================================

        if (! $isMahasiswa) {
            User::buatAkun($data);

            return redirect()->route('login', [
                'role' => User::ROLE_ALUMNI,
            ])->with(
                'status',
                'Registrasi berhasil. Silakan masuk dengan akun alumni Anda.'
            );
        }

        // ==========================================
        // REGISTRASI MAHASISWA
        // Muhammad Ziyaad Syafiq
        // Task 1 - Daftar Akun Mahasiswa
        // ==========================================

        DB::transaction(function () use ($data) {
            // Menyimpan data akun mahasiswa
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => User::ROLE_MAHASISWA,
            ]);

            // Menyimpan data profil mahasiswa
            $user->mahasiswaProfile()->create([
                'nim' => $data['nim'],
                'study_program' => $data['study_program'],
            ]);
        });

        // Registrasi berhasil.
        // Sesuai CDR, mahasiswa dikembalikan ke halaman beranda
        // dan tidak langsung login ke dashboard.

        return redirect()->route('landing')
            ->with(
                'status',
                'Registrasi berhasil. Silakan login untuk melanjutkan.'
            );
    }
}
