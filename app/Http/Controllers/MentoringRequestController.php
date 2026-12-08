<?php

namespace App\Http\Controllers;

use App\Models\MentoringRequest;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MentoringRequestController extends Controller
{
    /**
     * TASK 20 — Detail Pengajuan sebagai jalur tambahan
     * SD 5.20.2 · RD 5.20.1 · Named route mentoring.show
     *
     * Menampilkan detail dan lampiran kepada mahasiswa pengaju atau mentor terkait.
     * Tombol Buka memberi akses tambahan tanpa menjadi syarat untuk mengambil keputusan.
     */
    public function show(Request $request, MentoringRequest $mentoringRequest): View
    {
        $mentoringRequest->load(['mentor.alumni.alumniProfile', 'mahasiswa.mahasiswaProfile', 'cv']);
        $user = $request->user();

        abort_unless(
            $mentoringRequest->mahasiswa_id == $user->id || $mentoringRequest->mentor->alumni_id == $user->id,
            403
        );

        return view('mentoring.show', [
            'req' => $mentoringRequest,
            'isMentor' => $mentoringRequest->mentor->alumni_id == $user->id,
        ]);
    }
}
