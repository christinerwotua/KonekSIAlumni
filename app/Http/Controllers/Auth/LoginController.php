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
        // Christine Rotua Deborah Hutabarat
        // UC 5.22 - Login Alumni
        // SD 5.22.2

        // 4.1. Validasi email dan password
        $data = $request->validate([
            'role' => ['required', Rule::in([
                User::ROLE_MAHASISWA,
                User::ROLE_ALUMNI,
            ])],
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = $data['email'];

        if ($data['role'] === User::ROLE_ALUMNI) {
            // 4.1.1. findByEmail() - Mencari akun melalui model User
            $account = User::findByEmail($email);

            $email = $account?->email ?? $email;
        }

        // Verifikasi email dan password menggunakan autentikasi Laravel
        if (! Auth::attempt([
            'email' => $email,
            'password' => $data['password'],
        ], $request->boolean('remember'))) {
            return back()
                ->withErrors([
                    'email' => 'Email atau password salah.',
                ])
                ->onlyInput('email', 'role');
        }

        // Memastikan role akun sesuai dengan portal login yang dipilih
        if ($request->user()->role !== $data['role']) {
            $actual = $request->user()->role;

            Auth::logout();

            return back()
                ->withErrors([
                    'email' => "Akun ini terdaftar sebagai {$actual}. Pilih tab " . ucfirst($actual) . '.',
                ])
                ->onlyInput('email', 'role');
        }

        // 4.2. Login berhasil
        $request->session()->regenerate();

        // 4.3. Tampilkan halaman beranda
        return redirect()->intended(route('dashboard'));
    }
}
