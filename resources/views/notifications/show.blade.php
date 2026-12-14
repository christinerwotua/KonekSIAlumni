@php
    // Waktu disimpan UTC; tampilkan dalam WIB agar label "WIB" benar. Hari ini/kemarin ditulis singkat.
    $at = $notification->created_at?->copy()->timezone('Asia/Jakarta');
    $when = $at
        ? ($at->isToday() ? 'Hari ini' : ($at->isYesterday() ? 'Kemarin' : $at->translatedFormat('d M Y'))).', '.$at->format('H:i').' WIB'
        : '';
@endphp

<x-layouts.app title="Detail Notifikasi">
    <x-back-link :href="route('notifications.index')">Kembali ke Daftar Notifikasi</x-back-link>

    <article @class(['max-w-[768px] rounded-lg border border-[#E1E3E4] bg-white p-6 md:p-8', 'mx-auto' => ! $mentoringRequest])>
        <header @class(['flex flex-col gap-3 border-b border-[#E1E3E4] pb-5 sm:flex-row sm:justify-between', 'sm:items-start' => $mentoringRequest, 'sm:items-center' => ! $mentoringRequest])>
            @if ($mentoringRequest)
                <div class="flex items-center gap-4">
                    <x-avatar :user="$mentoringRequest->mahasiswa" size="size-16" text="text-lg" />
                    <div>
                        <h1 class="text-2xl font-semibold text-ink">{{ $mentoringRequest->mahasiswa->name }}</h1>
                        <p class="text-sm">Mahasiswa {{ $mentoringRequest->mahasiswa->mahasiswaProfile?->study_program }}</p>
                    </div>
                </div>
            @else
                <h1 class="text-2xl font-semibold text-ink">{{ $notification->title }}</h1>
            @endif
            <div @class(['flex', 'flex-col items-start gap-2 sm:items-end' => $mentoringRequest, 'items-center gap-3' => ! $mentoringRequest])>
                <span class="rounded-full bg-[#007EA3] px-3 py-1 text-xs font-medium text-white">
                    {{ $mentoringRequest ? 'Permintaan Mentoring' : (['job_referral' => 'Job Referral', 'mentoring' => 'Mentoring', 'connection' => 'Koneksi'][$notification->type] ?? 'Info') }}
                </span>
                <span class="text-sm text-[#6E797F]">{{ $when }}</span>
                @if ($mentoringRequest?->status === 'pending')
                    <x-status-chip status="pending" />
                @endif
            </div>
        </header>
        @if ($mentoringRequest)
            {{-- TASK 20 | SD 5.20.2 | Implementasi — Mentor membaca isi pengajuan sebelum memberikan keputusan. --}}
            @include('mentoring.request-fields', ['mentoringRequest' => $mentoringRequest])

            @if ($mentoringRequest->status === 'pending')
                {{-- TASK 20 | SD 5.20.2 | 1 dan 1.1 — Terima Permintaan atau Tolak langsung dari Detail Notifikasi. --}}
                @include('mentoring.response-form', ['mentoringRequest' => $mentoringRequest])
            @else
                {{-- TASK 20 | SD 5.20.2 | 1.1.3.1 — Tampilkan konfirmasi keputusan di Detail Notifikasi. --}}
                <div class="mt-6 flex items-center gap-2">
                    <span class="font-medium text-ink">Status pengajuan</span>
                    <x-status-chip :status="$mentoringRequest->status" />
                </div>
            @endif
            {{-- TASK 20 | SD 5.20.2 | 1.1.2.1 — Tampilkan alasan proses gagal saat pengajuan sudah ditanggapi. --}}
            @error('status')
                <p class="mt-4 text-sm text-red-600" role="alert">{{ $message }}</p>
            @enderror
        @else
            <p class="mt-6 text-ink">{{ $notification->message }}</p>
        @endif

        @if ($notification->link)
            {{-- TASK 20 | SD 5.20.2 | Implementasi — Buka tetap tersedia untuk melihat Detail Pengajuan. --}}
            @if ($mentoringRequest)
                <a href="{{ $notification->link }}" class="mt-6 inline-flex items-center gap-2 text-sm font-semibold text-primary-dark hover:underline">
                    Buka Detail Pengajuan <x-icon name="arrow-right" class="size-4" />
                </a>
            @else
                <div class="mt-8 border-t border-[#E1E3E4] pt-6">
                    <x-button :href="$notification->link" variant="dark" class="py-2.5! text-sm">Buka <x-icon name="arrow-right" class="size-4" /></x-button>
                </div>
            @endif
        @endif
    </article>
</x-layouts.app>
