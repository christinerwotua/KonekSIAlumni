<?php

namespace App\Http\Controllers;

use App\Models\UserNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Adiiba Putri Hanifah 5026241009
// UC 5.9 - Melihat Notifikasi Mahasiswa & UC 5.10 - Melihat Notifikasi Alumni
class NotifikasiController extends Controller
{
    // UC 5.9
    //2.1.1.1. getStudentNotifications() - Menerima request dari Route untuk mengambil daftar notifikasi mahasiswa
    public function getStudentNotifications(Request $request): View
    {
        //2.1.1.1.1. Memeriksa Akun Mahasiswa & //2.1.1.1.1.1. Mengembalikan Data Mahasiswa (role diverifikasi middleware role:mahasiswa, data via $request->user())
        //2.1.1.1.1.1.1. Mengambil Daftar Notifikasi Mahasiswa & //2.1.1.1.1.1.1.1. Mengembalikan Daftar Notifikasi Mahasiswa (relasi User::inbox() terfilter user_id login, paginate 10)
        //2.1.1.1.1.1.1.1.1. Menyajikan Daftar Notifikasi (view notifications.index)
        return view('notifications.index', [
            'notifications' => $request->user()->inbox()->paginate(10),
        ]);
    }

    // UC 5.10
    //2.1.1.1. getAlumniNotifications() - Menerima request dari Route untuk mengambil daftar notifikasi alumni
    public function getAlumniNotifications(Request $request): View
    {
        //2.1.1.1.1. Memeriksa Akun Alumni & //2.1.1.1.1.1. Mengembalikan Data Alumni (role diverifikasi middleware role:alumni, data via $request->user())
        //2.1.1.1.1.1.1. Mengambil Daftar Notifikasi Alumni & //2.1.1.1.1.1.1.1. Mengembalikan Daftar Notifikasi Alumni (relasi User::inbox() terfilter user_id login, paginate 10)
        //2.1.1.1.1.1.1.1.1. Menyajikan Daftar Notifikasi (view notifications.index)
        return view('notifications.index', [
            'notifications' => $request->user()->inbox()->paginate(10),
        ]);
    }

    public function show(Request $request, UserNotification $notification): View
    {
        abort_unless($notification->user_id == $request->user()->id, 404);

        if (! $notification->is_read) {
            $notification->update(['is_read' => true]);
        }

        return view('notifications.show', ['notification' => $notification]);
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->inbox()->where('is_read', false)->update(['is_read' => true]);

        return back()->with('status', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
