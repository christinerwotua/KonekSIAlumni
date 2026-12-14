@php
    $user = $talent->user;
    $isMine = $user->id == auth()->id();
    $documents = $isMine ? $talent->documents : $talent->documents->reject->isMentoringAttachment();
@endphp

{{-- TASK 17 | SD 5.17.2 | 2 — Tampilkan Detail Profil Talent. --}}
<x-layouts.app :title="$user->name">
    <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,2.08fr)]">
        <aside class="h-fit rounded-xl border border-line bg-white p-6 text-center shadow-sm sm:p-8">
            <x-avatar :user="$user" size="size-32" text="text-4xl" class="mx-auto ring-4 ring-[#BEE9FF]" />
            <h1 class="mt-4 text-2xl font-semibold text-ink">{{ $user->name }}</h1>
            @php $batch = $user->mahasiswaProfile?->batchYear(); @endphp
            <p class="mt-1 text-sm">{{ $talent->headline ?: 'Mahasiswa' }}@if ($batch) | Class of '{{ substr((string) $batch, -2) }}@endif</p>
            @if ($talent->open_to_hire)
                <x-chip variant="cyan" class="mt-3">Tersedia untuk Hire</x-chip>
            @endif
            @unless ($talent->is_visible)
                <x-chip variant="warning" class="mt-3">Draf: belum tampil di Talent Pool</x-chip>
            @endunless

            <div class="mt-6 space-y-3">
                @if ($isMine)
                    <x-button :href="route('talent.edit')" variant="dark" class="w-full"><x-icon name="pencil" /> Edit Profil</x-button>
                @else
                    <x-button href="mailto:{{ $user->email }}" variant="outline" class="w-full"><x-icon name="chat" /> Message</x-button>
                @endif
            </div>

            <ul class="mt-6 space-y-3 border-t border-line pt-6 text-left">
                <li class="flex items-center gap-3"><span class="rounded-lg bg-surface-2 p-1.5"><x-icon name="mail" class="size-4" /></span> <span class="truncate">{{ $user->email }}</span></li>
                @if ($talent->phone)
                    <li class="flex items-center gap-3"><span class="rounded-lg bg-surface-2 p-1.5"><x-icon name="phone" class="size-4" /></span> <a href="tel:{{ preg_replace('/[^\d+]/', '', $talent->phone) }}" class="truncate hover:underline">{{ $talent->phone }}</a></li>
                @endif
                @if ($talent->linkedin_url)
                    <li class="flex items-center gap-3"><span class="rounded-lg bg-surface-2 p-1.5"><x-icon name="link" class="size-4" /></span> <a href="{{ $talent->linkedin_url }}" target="_blank" rel="noopener noreferrer" class="truncate underline hover:text-primary-dark">{{ preg_replace('#^https?://(www\.)?#i', '', $talent->linkedin_url) }}</a></li>
                @endif
            </ul>
        </aside>

        <div class="min-w-0 space-y-8">
            <section class="rounded-xl border border-line bg-white p-6 shadow-sm md:p-8">
                <h2 class="flex items-center gap-2 text-2xl font-semibold text-ink"><x-icon name="document" class="size-5 shrink-0 text-primary-dark" /> Professional Summary</h2>
                <p class="mt-4 leading-relaxed whitespace-pre-line">{{ $talent->bio ?: 'Belum ada ringkasan.' }}</p>
            </section>

            <section class="rounded-xl border border-line bg-white p-6 shadow-sm md:p-8">
                <h2 class="flex items-center gap-2 text-2xl font-semibold text-ink"><x-icon name="check-circle" class="size-5 shrink-0 text-primary-dark" /> Skills &amp; Specialties</h2>
                <div class="mt-5 flex flex-wrap gap-2">
                    @forelse ($talent->skillList() as $i => $skill)
                        <span @class([
                            'inline-flex items-center gap-1.5 rounded-full px-4 py-2 text-sm',
                            'bg-[#007EA3] text-white' => $i < 3,
                            'bg-[#8EE3FF] text-[#00667C]' => $i >= 3,
                        ])>@if ($i < 3)<x-icon name="star" class="size-4" />@endif{{ $skill }}</span>
                    @empty
                        <p>Belum ada keahlian.</p>
                    @endforelse
                </div>
            </section>

            <section class="rounded-xl border border-line bg-white p-6 shadow-sm md:p-8">
                <h2 class="flex items-center gap-2 text-2xl font-semibold text-ink"><x-icon name="briefcase" class="size-5 shrink-0 text-primary-dark" /> Experience History</h2>
                @forelse ($talent->experienceEntries() as $entry)
                    @if ($loop->first)<div class="mt-6 space-y-8 border-l-2 border-line pl-6">@endif
                        <div class="relative">
                            <span @class(['absolute top-2 -left-[31px] size-3 rounded-full', 'bg-primary-dark' => $loop->first, 'bg-[#6E797F]' => ! $loop->first])></span>
                            @if ($entry['title'])<p class="text-lg font-medium text-ink">{{ $entry['title'] }}</p>@endif
                            <p @class(['leading-relaxed whitespace-pre-line', 'mt-1' => $entry['title']])>{{ $entry['body'] }}</p>
                        </div>
                    @if ($loop->last)</div>@endif
                @empty
                    <p class="mt-5">Belum ada pengalaman yang ditulis.</p>
                @endforelse
            </section>

            <section class="rounded-xl border border-line bg-white p-6 shadow-sm md:p-8">
                <h2 class="flex items-center gap-2 text-2xl font-semibold text-ink"><x-icon name="document" class="size-5 shrink-0 text-primary-dark" /> Documents</h2>
                @if ($documents->isEmpty())
                    <p class="mt-4">Belum ada dokumen.</p>
                @else
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        @foreach ($documents as $document)
                            <a href="{{ route('talent.documents.download', $document) }}" title="{{ $document->file_name }}" class="flex min-w-0 items-center gap-3 rounded-lg border border-line p-3 hover:border-primary">
                                <span @class(['shrink-0 rounded p-2', 'bg-[#FFDAD6] text-red-700' => $document->type === 'cv', 'bg-[#E5EEFF] text-primary-dark' => $document->type !== 'cv'])><x-icon name="document" /></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-ink">{{ $document->typeLabel() }}</span>
                                    <span class="block truncate text-sm">{{ $document->metaLabel() }}</span>
                                </span>
                                <x-icon name="download" class="size-4 shrink-0" />
                            </a>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-layouts.app>
