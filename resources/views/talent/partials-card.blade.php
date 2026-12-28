{{-- Kartu talent (dipakai di Talent Pool). $layout: 'grid' (kartu) atau 'list' (baris) --}}
@php
    $skills = $talent->skillList();
    $isList = ($layout ?? 'grid') === 'list';
    $batch = $talent->user->mahasiswaProfile?->batchYear();
@endphp
<article @class([
    'rounded-xl border border-line bg-white p-6',
    'flex flex-col' => ! $isList,
    'flex flex-col gap-4 md:flex-row md:items-center' => $isList,
])>
    @if ($isList)
        <x-avatar :user="$talent->user" size="size-16" text="text-xl" class="shrink-0" />
    @else
        <div class="flex items-start justify-between">
            <x-avatar :user="$talent->user" size="size-16" text="text-xl" />
            @if ($batch)
                <x-chip variant="blue">Class of '{{ substr((string) $batch, -2) }}</x-chip>
            @endif
        </div>
    @endif

    <div @class(['min-w-0', 'mt-4' => ! $isList, 'md:flex-1' => $isList])>
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
            <h3 class="text-xl font-semibold text-ink md:text-2xl">{{ $talent->user->name }}</h3>
            @if ($isList && $batch)
                <x-chip variant="blue">Class of '{{ substr((string) $batch, -2) }}</x-chip>
            @endif
        </div>
        <p class="mt-1 text-sm font-semibold text-primary-dark uppercase">{{ $talent->headline ?: 'Mahasiswa' }}</p>
        <div @class(['mt-4 flex flex-wrap gap-2', 'mb-6' => ! $isList])>
            @foreach (array_slice($skills, 0, 3) as $skill)
                <span class="rounded bg-surface-3 px-2 py-1 text-xs font-medium">{{ $skill }}</span>
            @endforeach
            @if (count($skills) > 3)
                <span class="rounded bg-surface-3 px-2 py-1 text-xs font-medium">+{{ count($skills) - 3 }}</span>
            @endif
        </div>
    </div>

    <div @class(['flex gap-2', 'mt-auto' => ! $isList, 'shrink-0 md:w-72' => $isList])>
        {{-- TASK 17 | SD 5.17.2 | 1 dan 1.1 — View Portfolio meminta detail profil talent terpilih. --}}
        <a href="{{ route('talent.show', $talent) }}" class="flex-1 rounded-lg border border-primary-dark py-2.5 text-center text-sm font-semibold text-primary-dark hover:bg-primary-dark/5">View Portfolio</a>
        <a href="mailto:{{ $talent->user->email }}" class="flex items-center rounded-lg bg-primary-dark px-3 text-white hover:opacity-90" aria-label="Kirim email ke {{ $talent->user->name }}"><x-icon name="mail" /></a>
    </div>
</article>
