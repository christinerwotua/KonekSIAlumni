<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(Request $request): View
    {
        $role = $request->query('role') === User::ROLE_MAHASISWA
            ? User::ROLE_MAHASISWA
            : User::ROLE_ALUMNI;

        return view('auth.login', ['role' => $role]);
    }

    public function store(Request $request): RedirectResponse
    {
        // ==========================================
        // LOGIN MAHASISWA DAN ALUMNI
        // Task 2 - Login Mahasiswa
        // Task 22 - Login Alumni
        // ==========================================

        // 1. Validasi form login
        $data = $request->validate([
            'role' => [
                'required',
                Rule::in([
                    User::ROLE_MAHASISWA,
                    User::ROLE_ALUMNI,
                ]),
            ],
            'email' => [
                'required',
                'email',
            ],
            'password' => [
                'required',
                'string',
            ],
        ]);

        // 2. Mencari akun berdasarkan email
        // Menggunakan method findByEmail() pada model User
        $account = User::findByEmail($data['email']);

        // 3. Memastikan akun ditemukan dan role sesuai
        if (
            ! $account ||
            $account->role !== $data['role']
        ) {
            return back()
                ->withErrors([
                    'email' => 'Email atau password salah, atau akun tidak sesuai dengan jenis login yang dipilih.',
                ])
                ->onlyInput('email', 'role');
        }

        // 4. Memverifikasi email dan password
        if (! Auth::attempt([
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => $data['role'],
        ], $request->boolean('remember'))) {
            return back()
                ->withErrors([
                    'email' => 'Email atau password salah.',
                ])
                ->onlyInput('email', 'role');
        }

        // 5. Login berhasil
        // Regenerasi session untuk keamanan
        $request->session()->regenerate();

        // 6. Menampilkan halaman beranda
        return redirect()->route('dashboard')
            ->with(
                'status',
                'Login berhasil. Selamat datang kembali di KonekSI!'
            );
    }
}
