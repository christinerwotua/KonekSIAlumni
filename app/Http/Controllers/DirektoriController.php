<?php

namespace App\Http\Controllers;

use App\Models\AlumniProfile;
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
        $major = trim((string) $request->query('major'));
        $location = trim((string) $request->query('location'));
        // Hanya nilai industri yang dikenal; ?industry=x buatan sendiri diabaikan.
        $industries = array_values(array_intersect(
            array_filter((array) $request->query('industry'), 'is_string'),
            AlumniProfile::INDUSTRIES,
        ));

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
            ->when($major !== '', fn ($query) => $query->whereHas('alumniProfile', fn ($p) => $p->where('major', $major)))
            ->when($location !== '', fn ($query) => $query->whereHas('alumniProfile', fn ($p) => $p->where('location', 'like', "%{$location}%")))
            ->when($industries !== [], fn ($query) => $query->whereHas('alumniProfile', fn ($p) => $p->whereIn('industry', $industries)))
            ->orderBy('name')
            ->paginate(9)
            ->withQueryString();

        //2.1. Membaca Data Alumni tambahan untuk opsi filter angkatan (model AlumniProfile)
        $batches = AlumniProfile::whereNotNull('graduation_year')
            ->distinct()->orderByDesc('graduation_year')->pluck('graduation_year');

        $majors = AlumniProfile::whereNotNull('major')->where('major', '<>', '')
            ->distinct()->orderBy('major')->pluck('major');

        //2.1.1.1. Menampilkan Daftar Alumni (mengirim data $alumni, $batches, $total ke view alumni.index)
        return view('alumni.index', [
            'alumni' => $alumni,
            'batches' => $batches,
            'majors' => $majors,
            'industryOptions' => AlumniProfile::INDUSTRIES,
            'selectedIndustries' => $industries,
            'total' => User::where('role', User::ROLE_ALUMNI)->count(),
        ]);
    }
}
