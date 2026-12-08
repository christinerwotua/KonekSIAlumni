<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Adiiba Putri Hanifah 5026241009
// UC 5.6 - Melihat Direktori Alumni
class DirektoriController extends Controller
{
    //2. getAlumniDirectory() - Menerima request dari Route untuk mengambil direktori alumni
    public function getAlumniDirectory(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $batch = $request->query('batch');

        //2.1. Membaca Data Alumni & //2.1.1. Mengembalikan Daftar Alumni (query model User role alumni beserta relasi alumniProfile & mentorProfile)
        $alumni = User::query()
            ->where('role', User::ROLE_ALUMNI)
            ->with(['alumniProfile', 'mentorProfile'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhereHas('alumniProfile', fn ($p) => $p
                            ->where('company', 'like', "%{$search}%")
                            ->orWhere('job_title', 'like', "%{$search}%"));
                });
            })
            ->when($batch, fn ($query) => $query->whereHas('alumniProfile', fn ($p) => $p->where('graduation_year', $batch)))
            ->orderBy('name')
            ->paginate(9)
            ->withQueryString();

        //2.1. Membaca Data Alumni tambahan untuk opsi filter angkatan (model AlumniProfile)
        $batches = \App\Models\AlumniProfile::whereNotNull('graduation_year')
            ->distinct()->orderByDesc('graduation_year')->pluck('graduation_year');

        //2.1.1.1. Menampilkan Daftar Alumni (mengirim data $alumni, $batches, $total ke view alumni.index)
        return view('alumni.index', [
            'alumni' => $alumni,
            'batches' => $batches,
            'total' => User::where('role', User::ROLE_ALUMNI)->count(),
        ]);
    }
}
