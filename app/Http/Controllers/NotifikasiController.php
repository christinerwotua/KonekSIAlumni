<?php

namespace App\Http\Controllers;

use App\Models\MentoringRequest;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Adiiba Putri Hanifah 5026241009
// UC 5.9 - Melihat Notifikasi Mahasiswa & UC 5.10 - Melihat Notifikasi Alumni
class NotifikasiController extends Controller
{
    // UC 5.9 - Melihat Notifikasi Mahasiswa
    // 2.1.1.1. getStudentNotifications() - Meminta dan mengambil daftar notifikasi mahasiswa
    public function getStudentNotifications(Request $request): View
    {
        // 2.1.1.1.1. Memeriksa Akun Mahasiswa (diverifikasi melalui middleware auth dan role:mahasiswa)
        // 2.1.1.1.1.1. Mengembalikan Data Mahasiswa ($request->user() mengembalikan instance User mahasiswa yang sedang login)
        // 2.1.1.1.1.1.1. Mengambil Daftar Notifikasi Mahasiswa (relasi User::inbox() ke model UserNotification terfilter user_id login)
        // 2.1.1.1.1.1.1.1. Mengembalikan Daftar Notifikasi Mahasiswa (paginate 10 notifikasi terbaru)
        // 2.1.1.1.1.1.1.1.1. Menyajikan Daftar Notifikasi (mengirim $notifications ke view notifications.index)
        return view('notifications.index', [
            'notifications' => $request->user()->inbox()->paginate(10),
        ]);
    }

    // UC 5.10 - Melihat Notifikasi Alumni
    // 2.1.1.1. getAlumniNotifications() - Meminta dan mengambil daftar notifikasi alumni
    public function getAlumniNotifications(Request $request): View
    {
        // 2.1.1.1.1. Memeriksa Akun Alumni (diverifikasi melalui middleware auth dan role:alumni)
        // 2.1.1.1.1.1. Mengembalikan Data Alumni ($request->user() mengembalikan instance User alumni yang sedang login)
        // 2.1.1.1.1.1.1. Mengambil Daftar Notifikasi Alumni (relasi User::inbox() ke model UserNotification terfilter user_id alumni login)
        // 2.1.1.1.1.1.1.1. Mengembalikan Daftar Notifikasi Alumni (paginate 10 notifikasi terbaru)
        // 2.1.1.1.1.1.1.1.1. Menyajikan Daftar Notifikasi (mengirim $notifications ke view notifications.index)
        return view('notifications.index', [
            'notifications' => $request->user()->inbox()->paginate(10),
        ]);
    }

    public function show(Request $request, UserNotification $notification): View
    {
        $user = $request->user();
        abort_unless($notification->user_id == $user->id, 404);

        if (! $notification->is_read) {
            $notification->update(['is_read' => true]);
        }

        return view('notifications.show', [
            'notification' => $notification,
            'mentoringRequest' => $this->mentoringRequestFor($user, $notification),
        ]);
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->inbox()->where('is_read', false)->update(['is_read' => true]);

        return back()->with('status', 'Semua notifikasi ditandai sudah dibaca.');
    }

    private function mentoringRequestFor(User $user, UserNotification $notification): ?MentoringRequest
    {
        $link = $notification->link;
        if (! $user->isAlumni() || $notification->type !== 'mentoring' || $link === null) {
            return null;
        }

        $path = parse_url($link, PHP_URL_PATH);
        $id = is_string($path) ? basename($path) : '';
        if (! ctype_digit($id)) {
            return null;
        }

        // [SD 5.20.2 | Implementasi] Cocokkan tautan kanonis, lalu cari pengajuan dalam relasi mentor penerima.
        $relative = route('mentoring.show', $id, absolute: false);
        if (! in_array($link, [$relative, route('mentoring.show', $id), rtrim((string) config('app.url'), '/').$relative], true)) {
            return null;
        }

        return $user->mentorProfile?->requests()->with(['mahasiswa.mahasiswaProfile', 'cv'])->find($id);
    }
}
