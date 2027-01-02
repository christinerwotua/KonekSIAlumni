<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegistrationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DirektoriController;
use App\Http\Controllers\LamaranController;
use App\Http\Controllers\JobReferralController;
use App\Http\Controllers\KoneksiController;
use App\Http\Controllers\MentoringController;
use App\Http\Controllers\MentoringRequestController;
use App\Http\Controllers\MentorProfileController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\PhotoController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\TalentController;
use App\Http\Controllers\TalentDocumentController;
use App\Http\Controllers\TalentPoolController;
use App\Models\Connection;
use App\Models\User;
use Illuminate\Support\Facades\Route;

// ---------- Publik ----------
Route::view('/', 'landing')->name('landing');
Route::view('/offline', 'offline')->name('offline');

// ---------- Tamu (belum login) ----------
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
    Route::get('/register', [RegistrationController::class, 'displayFormRegistrasi'])->name('register');
    Route::post('/register', [RegistrationController::class, 'updateDataAkun'])->name('register.store');
});

// ---------- Sudah login ----------
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AccountController::class, 'logout'])->name('logout');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/foto/{user}', [PhotoController::class, 'show'])->name('photos.show');

    // Direktori Alumni & Koneksi
    Route::get('/direktori', [DirektoriController::class, 'getAlumniDirectory'])->name('alumni.index');
    Route::get('/direktori/{user}', [ProfilController::class, 'getAlumniProfile'])->name('alumni.show');
    Route::get('/koneksi', [KoneksiController::class, 'index'])->name('connections.index');
    Route::post('/koneksi/{alumni}', [KoneksiController::class, 'sendConnectionRequest'])->middleware('role:mahasiswa')->name('connections.store');
    Route::patch('/koneksi/{connection}', [KoneksiController::class, 'update'])->middleware('role:alumni')->name('connections.update');
    Route::delete('/koneksi/{connection}', [KoneksiController::class, 'destroy'])->name('connections.destroy');

    // Talent Pool
    Route::get('/talent-pool', [TalentPoolController::class, 'index'])->name('talent.index');
    Route::middleware('role:mahasiswa')->group(function () {
        Route::get('/talent-pool/profil-saya', [TalentController::class, 'edit'])->name('talent.edit');
        Route::put('/talent-pool/profil-saya', [TalentController::class, 'update'])->name('talent.update');
        Route::patch('/talent-pool/status', [TalentPoolController::class, 'ubahStatus'])->name('talent.status');
        Route::post('/talent-pool/dokumen', [TalentDocumentController::class, 'store'])->name('talent.documents.store');
        Route::delete('/talent-pool/dokumen/{document}', [TalentDocumentController::class, 'destroy'])->name('talent.documents.destroy');
    });
    Route::get('/talent-pool/dokumen/{document}', [TalentDocumentController::class, 'download'])->name('talent.documents.download');
    // TASK 17 | SD 5.17.2 | 1.1.1 — showTalent(id) dengan binding profil talent.
    Route::get('/talent-pool/{talent}', [TalentController::class, 'showTalent'])->name('talent.show');

    // Job Referral
    Route::get('/job-referral', [JobReferralController::class, 'index'])->name('jobs.index');
    Route::middleware('role:alumni')->group(function () {
        Route::get('/job-referral/tambah', [JobReferralController::class, 'create'])->name('jobs.create');
        Route::post('/job-referral/pratinjau', [JobReferralController::class, 'preview'])->name('jobs.preview');
        Route::post('/job-referral', [JobReferralController::class, 'store'])->name('jobs.store');
        Route::patch('/job-referral/{job}/status', [JobReferralController::class, 'toggleStatus'])->name('jobs.status');
        Route::patch('/lamaran/{application}', [LamaranController::class, 'update'])->name('applications.update');
    });
    Route::middleware('role:mahasiswa')->group(function () {
        Route::get('/job-referral/{job}/apply', [LamaranController::class, 'create'])->name('applications.create');
        Route::post('/job-referral/{job}/apply/ringkasan', [LamaranController::class, 'review'])->name('applications.review');
        Route::post('/job-referral/{job}/apply', [LamaranController::class, 'apply'])->name('applications.store');
    });
    Route::get('/job-referral/{job}', [JobReferralController::class, 'show'])->name('jobs.show');
    Route::get('/pemberi-referral/{user}', [JobReferralController::class, 'ambilDataAlumni'])->name('jobs.pemberi');

    // Mentoring
    // TASK 16 | SD 5.16.2 | 1.1.1 — index() membuka Mentoring Hub.
    Route::get('/mentoring', [MentoringController::class, 'index'])->name('mentoring.index');
    Route::middleware('role:alumni')->group(function () {
        Route::get('/mentoring/profil-mentor', [MentorProfileController::class, 'edit'])->name('mentor-profile.edit');
        Route::put('/mentoring/profil-mentor', [MentorProfileController::class, 'update'])->name('mentor-profile.update');
        // TASK 20 | SD 5.20.2 | 1.1.1 — kelolaPengajuan(request, id) memproses keputusan.
        Route::patch('/mentoring/pengajuan/{mentoringRequest}', [MentoringController::class, 'kelolaPengajuan'])->name('mentoring.respond');
    });
    Route::middleware('role:mahasiswa')->group(function () {
        // TASK 18 | SD 5.18.2 | 1.1.1 — formPengajuan(id) membuka formulir mentor terpilih.
        Route::get('/mentoring/ajukan/{mentor}', [MentoringController::class, 'formPengajuan'])->name('mentoring.create');
        // TASK 19 | SD 5.19.2 | 4.1.1 — ajukan(request, id) memproses pengiriman formulir.
        Route::post('/mentoring/ajukan/{mentor}', [MentoringController::class, 'ajukan'])->name('mentoring.store');
    });
    // TASK 20 | SD 5.20.2 | Implementasi — Akses tambahan ke Detail Pengajuan lewat tombol Buka.
    Route::get('/mentoring/pengajuan/{mentoringRequest}', [MentoringRequestController::class, 'show'])->name('mentoring.show');

    // Notifikasi
    // UC 5.9 & UC 5.10 | 2.1. Membuka Halaman Notifikasi (route /notifikasi dipakai ikon lonceng navbar dan mengarahkan mahasiswa ke notifications.mahasiswa, alumni ke notifications.alumni)
    Route::get('/notifikasi', fn () => redirect()->route(
        auth()->user()->isAlumni() ? 'notifications.alumni' : 'notifications.mahasiswa'
    ))->name('notifications.index');
    // Route statis harus didefinisikan sebelum /notifikasi/{notification}
    // UC 5.9 | 2.1.1. Meminta Daftar Notifikasi -> 2.1.1.1. getStudentNotifications() (verifikasi role:mahasiswa)
    Route::get('/notifikasi/mahasiswa', [NotifikasiController::class, 'getStudentNotifications'])->middleware('role:mahasiswa')->name('notifications.mahasiswa');
    // UC 5.10 | 2.1.1. Meminta Daftar Notifikasi -> 2.1.1.1. getAlumniNotifications() (verifikasi role:alumni)
    Route::get('/notifikasi/alumni', [NotifikasiController::class, 'getAlumniNotifications'])->middleware('role:alumni')->name('notifications.alumni');
    Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'readAll'])->name('notifications.read-all');
    Route::get('/notifikasi/{notification}', [NotifikasiController::class, 'show'])->name('notifications.show');

    // Account Settings
    Route::get('/akun', [AccountController::class, 'openAccountSetting'])->name('account.edit');
    Route::put('/akun', [AccountController::class, 'updateDataAkun'])->name('account.update');
    Route::put('/akun/password', [AccountController::class, 'updatePassword'])->name('account.password');
});
