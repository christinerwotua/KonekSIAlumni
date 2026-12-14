{{-- Kartu lowongan Beranda (Job Referral Highlights). Daftar lengkap ada di jobs/index. --}}
@php
    $tags = collect([$job->job_type, $job->location])->filter()->values();
    $year = $job->alumni->alumniProfile?->graduation_year;
    $referrer = \Illuminate\Support\Str::of($job->alumni->name)->before(' ').($year ? " '".substr((string) $year, -2) : '');
@endphp
<article class="flex flex-col rounded-xl border border-line bg-white p-6 shadow-xs">
    <div class="flex items-start justify-between">
        <span class="flex size-12 items-center justify-center rounded-md bg-surface-2 text-primary-dark ring-1 ring-line"><x-icon name="building" class="size-6" /></span>
        @if ($job->status === 'closed')
            <x-status-chip status="closed" />
        @elseif ($job->isNew())
            <span class="rounded-full bg-surface-2 px-3 py-1 text-xs font-bold text-primary">NEW</span>
        @endif
    </div>

    <h3 class="mt-4 text-2xl font-semibold text-ink">{{ $job->title }}</h3>
    <p class="mt-1 text-base text-primary">{{ $job->company }}</p>

    <div class="mt-4 mb-6 flex flex-wrap gap-2">
        @foreach ($tags as $tag)
            <span class="rounded-full bg-surface-2 px-3 py-1 text-xs font-medium text-muted">{{ $tag }}</span>
        @endforeach
    </div>

    <div class="mt-auto flex items-center justify-between gap-3 border-t border-line-soft pt-4">
        <span class="flex min-w-0 items-center gap-2 text-sm">
            <x-avatar :user="$job->alumni" size="size-6" text="text-[10px]" />
            <span class="truncate">Referred by {{ $referrer }}</span>
        </span>
        {{-- Hanya mahasiswa yang bisa melamar; alumni diarahkan ke detail lowongan. --}}
        @if (auth()->user()?->isMahasiswa())
            <x-button :href="route('applications.create', $job)" class="rounded-sm! px-5! py-1.5! text-sm">Apply</x-button>
        @else
            <x-button :href="route('jobs.show', $job)" class="rounded-sm! px-5! py-1.5! text-sm">Lihat</x-button>
        @endif
    </div>
</article>
