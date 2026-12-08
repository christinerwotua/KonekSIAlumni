@php
    $student = $req->mahasiswa;
    $mentorUser = $req->mentor->alumni;
    $other = $isMentor ? $student : $mentorUser;
@endphp

<x-layouts.app title="Pengajuan Mentoring">
    <x-back-link :href="route('mentoring.index')">Kembali ke Mentoring</x-back-link>

    <article class="mx-auto max-w-[768px] rounded-lg border border-[#E1E3E4] bg-white p-6 md:p-8">
        <header class="flex flex-col gap-4 border-b border-[#E1E3E4] pb-6 sm:flex-row sm:items-start sm:justify-between">
            <div class="flex items-center gap-4">
                <x-avatar :user="$other" size="size-16" text="text-lg" />
                <div>
                    <p class="text-2xl font-semibold text-ink">{{ $other->name }}</p>
                    <p class="text-sm">
                        @if ($isMentor)
                            Mahasiswa {{ $student->mahasiswaProfile?->study_program }} &bull; NIM {{ $student->mahasiswaProfile?->nim }}
                        @else
                            Mentor &bull; {{ $mentorUser->headline() ?: 'Alumni' }}
                        @endif
                    </p>
                </div>
            </div>
            <div class="flex flex-col items-start gap-2 sm:items-end">
                <span class="rounded-full bg-[#007EA3] px-3 py-1 text-xs font-medium text-white">Permintaan Mentoring</span>
                <x-status-chip :status="$req->status" />
                <span class="text-sm text-[#6E797F]">{{ $req->created_at?->translatedFormat('d M Y, H:i') }}</span>
            </div>
        </header>

        @include('mentoring.request-fields', ['mentoringRequest' => $req])

        @if ($req->response_message || $req->responded_at)
            <dl class="mt-5 rounded-lg bg-surface p-4 text-ink">
                <dt class="text-sm font-semibold text-muted">Tanggapan mentor {{ $req->responded_at ? '(' . $req->responded_at->diffForHumans() . ')' : '' }}</dt>
                <dd class="mt-1 whitespace-pre-line">{{ $req->response_message ?: '-' }}</dd>
            </dl>
        @endif

        @if ($isMentor && $req->status === 'pending')
            {{-- TASK 20 | SD 5.20.2 | Implementasi — Form keputusan juga tersedia melalui Detail Pengajuan. --}}
            @include('mentoring.response-form', ['mentoringRequest' => $req])
        @endif
    </article>
</x-layouts.app>
