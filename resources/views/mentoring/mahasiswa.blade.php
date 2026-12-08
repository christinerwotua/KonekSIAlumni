{{-- TASK 16 | SD 5.16.2 | 1.1.1.1.1.1.1.1 — Tampilkan Mentoring Hub. --}}
<x-layouts.app title="Mentoring">
    <section class="grid gap-8 rounded-2xl border border-line bg-white p-6 md:grid-cols-[minmax(0,2fr)_minmax(0,1fr)] md:items-center md:p-10">
        <div>
            <h1 class="text-3xl font-bold text-primary-dark lg:text-[36px] lg:leading-tight">Elevate Your Career with Mentorship</h1>
            <p class="mt-4 max-w-[68ch] text-base leading-relaxed md:text-lg">Connect with experienced alumni who can guide you through your professional journey. Whether you're seeking advice, skill development, or industry insights, our mentoring hub is your dedicated resource.</p>
            <a href="#pengajuan-saya" class="mt-6 inline-flex rounded-lg border border-primary-dark px-5 py-2.5 text-sm font-semibold text-primary-dark hover:bg-primary-dark/5">Lihat pengajuan saya ({{ $myRequests->count() }})</a>
        </div>
        <div class="hidden h-56 items-center justify-center rounded-xl bg-linear-to-br from-[#E5EEFF] to-[#BEE9FF] md:flex">
            <x-icon name="chat" class="size-24 text-primary-dark/60" />
        </div>
    </section>

    <form method="GET" action="{{ route('mentoring.index') }}" class="mt-8 flex flex-wrap items-center gap-3 rounded-2xl border border-line bg-white p-4 md:p-6">
        <div class="relative min-w-0 flex-[1_1_17rem]">
            <x-icon name="search" class="absolute top-1/2 left-4 size-5 -translate-y-1/2 text-gray-500" />
            <input type="search" name="q" value="{{ $search }}" aria-label="Cari mentor" placeholder="Cari keahlian, industri, perusahaan, atau nama…"
                class="w-full rounded-lg border border-line bg-[#F8F9FF] py-3 pr-4 pl-12 text-sm text-ink placeholder:text-gray-500 focus:border-primary-dark focus:ring-2 focus:ring-primary/20 focus:outline-none">
        </div>
        <div class="flex max-w-full flex-wrap gap-2" role="group" aria-label="Filter mentor">
            <select name="industry" aria-label="Industry" class="min-h-10 max-w-full rounded-lg border border-line bg-surface px-3 text-sm font-semibold text-ink">
                <option value="">Industry</option>
                @foreach ($industries as $option)
                    <option value="{{ $option }}" @selected($industry === $option)>{{ $option }}</option>
                @endforeach
            </select>
            <select name="experience" aria-label="Experience" class="min-h-10 max-w-full rounded-lg border border-line bg-surface px-3 text-sm font-semibold text-ink">
                <option value="">Experience</option>
                @foreach ($experienceOptions as $years)
                    <option value="{{ $years }}" @selected($experience === $years)>{{ $years }}+ tahun</option>
                @endforeach
            </select>
            <select name="availability" aria-label="Availability" class="min-h-10 max-w-full rounded-lg border border-line bg-surface px-3 text-sm font-semibold text-ink">
                <option value="">Availability</option>
                <option value="1" @selected($availability === '1')>Tersedia</option>
                <option value="0" @selected($availability === '0')>Tidak tersedia</option>
            </select>
        </div>
        @if ($jobs->isNotEmpty())
            <select name="job" aria-label="Pekerjaan mentor" class="min-w-0 max-w-full rounded-lg border border-line bg-surface px-3 py-3 text-sm text-ink">
                <option value="">Semua pekerjaan</option>
                @foreach ($jobs as $title)
                    <option value="{{ $title }}" @selected($job === $title)>{{ $title }}</option>
                @endforeach
            </select>
        @endif
        <x-button type="submit" variant="outline" class="px-4! py-3! text-sm!">Cari</x-button>
        @if ($hasFilters)
            <a href="{{ route('mentoring.index') }}" class="inline-flex min-h-11 items-center px-2 text-sm font-semibold text-primary-dark hover:underline">Reset filter</a>
        @endif
    </form>

    @if ($mentors->isEmpty())
        @if ($hasFilters)
            <x-empty-state class="mt-8" icon="search" title="Mentor tidak ditemukan" message="Coba kata kunci lain atau reset filter untuk melihat semua mentor." />
        @else
            <x-empty-state class="mt-8" icon="chat" title="Belum ada mentor" message="Mentor akan muncul setelah alumni mengisi profil mentor." />
        @endif
    @else
        <div id="mentor-results" class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($mentors as $mentor)
                <article class="flex flex-col rounded-2xl border border-line bg-white p-5 shadow-sm">
                    <div class="flex items-center gap-3">
                        <x-avatar :user="$mentor->alumni" size="size-14" text="text-lg" class="bg-[#E5EEFF]! text-primary-dark!" />
                        <div class="min-w-0">
                            <h3 class="truncate text-xl font-semibold text-[#121C28]">{{ $mentor->alumni->name }}</h3>
                            <p class="truncate text-sm">{{ $mentor->alumni->headline() ?: 'Alumni' }}</p>
                            @if ($year = $mentor->alumni->alumniProfile?->graduation_year)
                                <p class="text-xs font-medium text-primary-dark">Class of '{{ substr($year, -2) }}</p>
                            @endif
                        </div>
                    </div>
                    @if ($mentor->description)
                        <p class="mt-4 line-clamp-3 text-sm">{{ $mentor->description }}</p>
                    @endif
                    <div class="mt-4 mb-6 flex flex-wrap gap-2">
                        @foreach (array_slice($mentor->expertiseList(), 0, 4) as $skill)
                            <span class="rounded-full bg-[#E5EEFF] px-3 py-1 text-xs font-medium">{{ $skill }}</span>
                        @endforeach
                    </div>
                    <div class="mt-auto flex gap-2">
                        <a href="{{ route('alumni.show', ['user' => $mentor->alumni, 'back' => route('mentoring.index')]) }}" class="rounded-lg border border-line px-3 py-2 text-sm font-semibold text-ink hover:bg-surface">Profil</a>
                        {{-- TASK 18 | SD 5.18.2 | 1 dan 1.1 — Book Session membuka formulir untuk mentor terpilih. --}}
                        <a href="{{ route('mentoring.create', $mentor) }}" class="flex-1 rounded-lg border border-primary-dark bg-[#E8F5FB] py-2 text-center text-sm font-semibold text-primary-dark hover:bg-primary-dark/10">Book Session</a>
                    </div>
                </article>
            @endforeach
        </div>
        <nav class="mt-8 flex flex-wrap items-center justify-center gap-4" aria-label="Halaman mentor">
            @if ($mentors->previousPageUrl())
                <a href="{{ $mentors->previousPageUrl() }}" class="text-sm font-semibold text-primary-dark hover:underline">Halaman sebelumnya</a>
            @endif
            @if ($mentors->hasMorePages())
                <x-button id="mentor-load-more" :href="$mentors->nextPageUrl()" variant="ghost" class="py-2.5! text-sm!">Load More Mentors</x-button>
            @endif
        </nav>
        <p id="mentor-results-status" class="mt-2 text-center text-sm" role="status"></p>
    @endif

    <section id="pengajuan-saya" class="mt-12 scroll-mt-24">
        <h2 class="text-2xl font-semibold text-ink">Pengajuan Saya</h2>
        @if ($myRequests->isEmpty())
            <p class="mt-3">Belum ada pengajuan mentoring.</p>
        @else
            <div class="mt-4 divide-y divide-line overflow-hidden rounded-xl border border-line bg-white">
                @foreach ($myRequests as $req)
                    <a href="{{ route('mentoring.show', $req) }}" class="flex items-center justify-between gap-4 p-4 hover:bg-surface">
                        <div class="min-w-0">
                            <p class="truncate font-semibold text-ink">{{ $req->topic }}</p>
                            <p class="text-sm">dengan {{ $req->mentor->alumni->name }} &bull; {{ $req->proposed_schedule?->translatedFormat('d M Y, H:i') }}</p>
                        </div>
                        <x-status-chip :status="$req->status" />
                    </a>
                @endforeach
            </div>
        @endif
    </section>
</x-layouts.app>
