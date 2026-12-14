{{-- TASK 16 | SD 5.16.2 | 1.1.1.1.1.1.1.1 — Tampilkan Mentoring Hub. --}}
<x-layouts.app title="Mentoring">
    @php
        // Kotak pilihan filter bergaya tombol (ikon filter + teks tebal) sesuai Figma; berubah pilihan langsung mencari.
        $filterSelect = 'min-h-10 max-w-full cursor-pointer appearance-none rounded-lg border border-line bg-surface py-2 pr-4 pl-9 text-sm font-bold text-ink shadow-xs focus:border-primary-dark focus:ring-2 focus:ring-primary/20 focus:outline-none';
    @endphp
    <section class="grid gap-8 rounded-2xl border border-line bg-white p-6 md:grid-cols-[minmax(0,1fr)_368px] md:items-center md:p-12">
        <div>
            <h1 class="text-3xl font-bold text-primary-dark lg:text-[36px] lg:leading-tight">Elevate Your Career with Mentorship</h1>
            <p class="mt-4 max-w-[68ch] text-base leading-relaxed md:text-lg">Connect with experienced alumni who can guide you through your professional journey. Whether you're seeking advice, skill development, or industry insights, our mentoring hub is your dedicated resource.</p>
            {{-- Belum ada halaman panduan; tombol ini membawa ke daftar pengajuan mentoring milik mahasiswa. --}}
            <a href="#pengajuan-saya" class="mt-6 inline-flex rounded-lg border border-primary-dark px-5 py-2.5 text-sm font-bold text-primary-dark hover:bg-primary-dark/5">Lihat pengajuan saya ({{ $myRequests->count() }})</a>
        </div>
        <img src="{{ asset('images/mentoring-student-hero.webp') }}" alt="" width="368" height="207" class="mx-auto hidden h-auto w-[368px] max-w-full md:block">
    </section>

    <form method="GET" action="{{ route('mentoring.index') }}" class="mt-8 flex flex-wrap items-center gap-3 rounded-2xl border border-line bg-white p-4 shadow-xs md:p-6">
        <div class="relative min-w-0 flex-[1_1_20rem]">
            <x-icon name="search" class="absolute top-1/2 left-4 size-5 -translate-y-1/2 text-gray-500" />
            <input type="search" name="q" value="{{ $search }}" aria-label="Cari mentor" placeholder="Search mentors by expertise, industry, or name…"
                class="w-full rounded-lg border border-line bg-[#F8F9FA] py-3.5 pr-4 pl-12 text-sm text-ink placeholder:text-gray-500 focus:border-primary-dark focus:ring-2 focus:ring-primary/20 focus:outline-none">
        </div>
        <div class="flex max-w-full flex-wrap gap-3" role="group" aria-label="Filter mentor">
            <label class="relative">
                <x-icon name="filter" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted" />
                <select name="industry" aria-label="Industry" onchange="this.form.requestSubmit()" class="{{ $filterSelect }}">
                    <option value="">Industry</option>
                    @foreach ($industries as $option)
                        <option value="{{ $option }}" @selected($industry === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </label>
            <label class="relative">
                <x-icon name="filter" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted" />
                <select name="experience" aria-label="Experience" onchange="this.form.requestSubmit()" class="{{ $filterSelect }}">
                    <option value="">Experience</option>
                    @foreach ($experienceOptions as $years)
                        <option value="{{ $years }}" @selected($experience === $years)>{{ $years }}+ tahun</option>
                    @endforeach
                </select>
            </label>
            <label class="relative">
                <x-icon name="filter" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted" />
                <select name="availability" aria-label="Availability" onchange="this.form.requestSubmit()" class="{{ $filterSelect }}">
                    <option value="">Availability</option>
                    <option value="1" @selected($availability === '1')>Tersedia</option>
                    <option value="0" @selected($availability === '0')>Tidak tersedia</option>
                </select>
            </label>
            @if ($jobs->isNotEmpty())
                <label class="relative">
                    <x-icon name="filter" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted" />
                    <select name="job" aria-label="Pekerjaan mentor" onchange="this.form.requestSubmit()" class="{{ $filterSelect }}">
                        <option value="">Pekerjaan</option>
                        @foreach ($jobs as $title)
                            <option value="{{ $title }}" @selected($job === $title)>{{ $title }}</option>
                        @endforeach
                    </select>
                </label>
            @endif
        </div>
        {{-- Tombol cari disembunyikan secara visual (tidak ada di Figma); tetap ada untuk pembaca layar dan tombol Enter. --}}
        <button type="submit" class="sr-only">Cari</button>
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
                <article class="flex flex-col rounded-2xl border border-line bg-white p-6 shadow-xs">
                    {{-- Avatar dan nama membuka profil publik mentor (menggantikan tombol "Profil" terpisah). --}}
                    <a href="{{ route('alumni.show', ['user' => $mentor->alumni, 'back' => route('mentoring.index')]) }}" class="group flex items-center gap-4" aria-label="Profil {{ $mentor->alumni->name }}">
                        <x-avatar :user="$mentor->alumni" size="size-16" text="text-xl" class="bg-[#E5EEFF]! text-primary-dark!" />
                        <div class="min-w-0">
                            <h3 class="truncate text-xl font-semibold text-ink group-hover:underline">{{ $mentor->alumni->name }}</h3>
                            <p class="line-clamp-2 text-base leading-snug">{{ $mentor->alumni->headline() ?: 'Alumni' }}</p>
                            @if ($year = $mentor->alumni->alumniProfile?->graduation_year)
                                <p class="text-xs font-semibold text-primary-dark">Class of '{{ substr($year, -2) }}</p>
                            @endif
                        </div>
                    </a>
                    <div class="mt-5 mb-6 flex flex-wrap gap-2">
                        @foreach (array_slice($mentor->expertiseList(), 0, 4) as $skill)
                            <span class="rounded-full bg-[#E5EEFF] px-3 py-1 text-xs font-medium text-ink">{{ $skill }}</span>
                        @endforeach
                    </div>
                    {{-- TASK 18 | SD 5.18.2 | 1 dan 1.1 — Book Session membuka formulir untuk mentor terpilih. --}}
                    <a href="{{ route('mentoring.create', $mentor) }}" class="mt-auto block rounded-lg border border-primary-dark bg-white py-2.5 text-center text-sm font-bold text-primary-dark hover:bg-primary-dark/5">Book Session</a>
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
