<?php

namespace App\Http\Controllers;

use App\Models\Connection;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Adiiba Putri Hanifah 5026241009
// UC 5.7 - Melihat Detail Profil Alumni
class ProfilController extends Controller
{
    //3. getAlumniProfile() - Menerima request dari Route untuk melihat detail profil alumni
    public function getAlumniProfile(Request $request, User $user): View
    {
        //3.1. Mengambil Data Profil Alumni (validasi objek User hasil Route Model Binding ber-role alumni)
        abort_unless($user->isAlumni(), 404);

        //3.1. Mengambil Data Profil Alumni & //4. Mengembalikan Data Profil Alumni (memuat relasi alumniProfile, mentorProfile, dan 5 jobReferrals terbaru)
        $user->load(['alumniProfile', 'mentorProfile', 'jobReferrals' => fn ($q) => $q->latest()->take(5)]);

        //5. Memeriksa Status Koneksi & //5.1. Mengembalikan Status Koneksi (query model Connection jika user login adalah mahasiswa)
        $connection = $request->user()->isMahasiswa()
            ? Connection::where('mahasiswa_id', $request->user()->id)->where('alumni_id', $user->id)->first()
            : null;

        //5.1.1. Menampilkan Profil dan Status Koneksi (mengirim $alumnus, $connection, dan $backUrl ke view alumni.show)
        return view('alumni.show', [
            'alumnus' => $user,
            'connection' => $connection,
            'backUrl' => $request->query('back'),
        ]);
    }
}
