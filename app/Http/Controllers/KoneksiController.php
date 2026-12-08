<?php

namespace App\Http\Controllers;

use App\Models\Connection;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// Adiiba Putri Hanifah 5026241009
// UC 5.8 - Mengelola Koneksi
class KoneksiController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $connections = $user->isAlumni()
            ? $user->receivedConnections()->with('mahasiswa.mahasiswaProfile')->latest()->get()
            : $user->sentConnections()->with('alumni.alumniProfile')->latest()->get();

        return view('connections.index', ['connections' => $connections]);
    }

    /** Mahasiswa mengirim permintaan koneksi ke alumni. */
    //1.1.1. sendConnectionRequest() - Menerima permintaan koneksi dari Route
    public function sendConnectionRequest(Request $request, User $alumni): RedirectResponse
    {
        //2. Memeriksa Akun Alumni & //2.1. Mengembalikan Data Alumni (Route Model Binding User $alumni + cek isAlumni())
        abort_unless($alumni->isAlumni(), 404);

        //1.1.1.1. Memeriksa Akun Mahasiswa & //1.1.1.1.1. Mengembalikan Data Mahasiswa (role diverifikasi middleware role:mahasiswa, data via $request->user())
        //3. Menyimpan Permintaan Koneksi ke model Connection (cek apakah sudah ada sebelumnya)
        $connection = Connection::firstOrNew([
            'mahasiswa_id' => $request->user()->id,
            'alumni_id' => $alumni->id,
        ]);

        if ($connection->exists && $connection->status !== 'rejected') {
            return back()->with('status', 'Permintaan koneksi sudah pernah dikirim.');
        }

        //3. Menyimpan Permintaan Koneksi dengan status pending & //3.1. Mengembalikan Status Penyimpanan
        $connection->status = 'pending';
        $connection->save();

        //4. Membuat Notifikasi Koneksi & //4.1. Mengembalikan Status Notifikasi (model UserNotification)
        UserNotification::send($alumni, 'connection', 'Permintaan koneksi baru',
            "{$request->user()->name} ingin terhubung dengan Anda.", route('connections.index'));

        //4.1.1. Menampilkan Hasil Permintaan Koneksi (redirect kembali ke Halaman Detail Profil Alumni dengan flash status)
        return back()->with('status', 'Permintaan koneksi terkirim.');
    }

    /** Alumni menerima atau menolak permintaan koneksi. */
    public function update(Request $request, Connection $connection): RedirectResponse
    {
        abort_unless($connection->alumni_id == $request->user()->id, 403);

        $data = $request->validate(['status' => ['required', Rule::in(['accepted', 'rejected'])]]);
        $connection->update($data);

        UserNotification::send($connection->mahasiswa, 'connection',
            $data['status'] === 'accepted' ? 'Koneksi diterima' : 'Koneksi ditolak',
            "{$request->user()->name} " . ($data['status'] === 'accepted' ? 'menerima' : 'menolak') . ' permintaan koneksi Anda.',
            route('alumni.show', $request->user()));

        return back()->with('status', $data['status'] === 'accepted' ? 'Koneksi diterima.' : 'Koneksi ditolak.');
    }

    /** Mahasiswa membatalkan permintaan / alumni menghapus koneksi. */
    public function destroy(Request $request, Connection $connection): RedirectResponse
    {
        abort_unless(in_array($request->user()->id, [$connection->mahasiswa_id, $connection->alumni_id]), 403);

        $connection->delete();

        return back()->with('status', 'Koneksi dihapus.');
    }
}
