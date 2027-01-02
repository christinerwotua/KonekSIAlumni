{{-- Job Referral versi alumni (Figma 20:2863). Versi mahasiswa ada di jobs/index. --}}
@php
    // Nilai query yang bukan teks (mis. ?status[]=x) dianggap kosong.
    $status = in_array(request('status'), ['open', 'closed'], true) ? request('status') : '';
    $search = is_string(request('q')) ? request('q') : '';
    $mine = request()->boolean('mine');
    $auto = 'onchange="this.form.requestSubmit()"';
    $statusOptions = ['' => 'Semua status', 'open' => 'Dibuka', 'closed' => 'Ditutup'];
    $sortOptions = ['latest' => 'Terbaru', 'oldest' => 'Terlama', 'deadline' => 'Batas lamaran terdekat'];
    $menuButton = 'flex h-[58px] cursor-pointer list-none items-center justify-center gap-2 rounded-xl border border-line bg-surface px-4 text-sm font-semibold text-ink hover:bg-surface-2 [&::-webkit-details-marker]:hidden';
    $menuPanel = 'absolute right-0 z-20 mt-2 max-h-80 w-64 max-w-[calc(100vw-2rem)] space-y-1 overflow-y-auto rounded-xl border border-line bg-white p-2 shadow-lg';
    $menuItem = 'flex cursor-pointer items-center gap-2 rounded-lg px-3 py-2 text-sm hover:bg-surface';
    $radio = 'size-4 text-primary-dark focus:ring-primary/30';

    // Kartu besar hanya di tampilan awal; hasil pencarian/filter ditampilkan sebagai daftar biasa.
    $isDefault = $search === '' && $status === '' && $location === '' && ! $mine && $sort === 'latest' && $jobs->onFirstPage();
    $featured = $isDefault ? $jobs->first(fn ($job) => $job->isOpen()) : null;
    $others = $featured ? $jobs->reject(fn ($job) => $job->is($featured))->values() : collect($jobs->items());
    $side = $featured ? $others->take(2) : collect();
    $rows = $others->slice($side->count());

    $classYear = fn ($job) => ($year = $job->alumni->alumniProfile?->graduation_year) ? "'".substr((string) $year, -2) : null;
@endphp

<x-layouts.app title="Job Referral">
    <div class="flex flex-col gap-8 lg:gap-12">
        <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <h1 class="text-3xl font-bold tracking-tight text-ink md:text-[40px] md:leading-[48px]">Job Referrals</h1>
                <p class="mt-4 text-base md:text-lg">Connect with alumni and unlock exclusive career opportunities. Referrals are the fastest way to join the world's leading teams.</p>
            </div>
            <x-button :href="route('jobs.create')" variant="dark" class="shrink-0 text-sm shadow-md"><x-icon name="plus" class="size-4" /> Post Referral</x-button>
        </div>

        {{-- Pencarian, Filters (status, urutan, lowongan saya), dan Location dalam satu form GET --}}
        <form method="GET" action="{{ route('jobs.index') }}" class="grid gap-4 lg:grid-cols-12 lg:gap-6">
            <div class="relative lg:col-span-8">
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-gray-500" />
                <input type="search" name="q" value="{{ $search }}" placeholder="Search by job title, company, or referral source..." aria-label="Cari lowongan"
                    class="h-[58px] w-full rounded-xl border border-line bg-white pr-4 pl-12 text-base text-ink shadow-xs placeholder:text-gray-500 focus:border-primary-dark focus:ring-2 focus:ring-primary/20 focus:outline-none">
            </div>

            <div class="grid grid-cols-2 gap-4 lg:col-span-4">
                <details class="relative" name="job-menu">
                    <summary class="{{ $menuButton }}"><x-icon name="adjustments" class="size-5" /> Filters @if ($status !== '' || $mine || $sort !== 'latest')<span class="size-2 rounded-full bg-primary-dark"></span>@endif</summary>
                    <div class="{{ $menuPanel }} max-lg:right-auto max-lg:left-0">
                        <label class="{{ $menuItem }} font-semibold text-ink">
                            <input type="checkbox" name="mine" value="1" @checked($mine) class="{{ $radio }} rounded" {!! $auto !!}> Lowongan Saya
                        </label>
                        <p class="border-t border-line px-3 pt-3 text-xs font-semibold text-ink">Status</p>
                        @foreach ($statusOptions as $value => $label)
                            <label class="{{ $menuItem }}">
                                <input type="radio" name="status" value="{{ $value }}" @checked($status === $value) class="{{ $radio }}" {!! $auto !!}> {{ $label }}
                            </label>
                        @endforeach
                        <p class="border-t border-line px-3 pt-3 text-xs font-semibold text-ink">Urutkan</p>
                        @foreach ($sortOptions as $value => $label)
                            <label class="{{ $menuItem }}">
                                <input type="radio" name="sort" value="{{ $value }}" @checked($sort === $value) class="{{ $radio }}" {!! $auto !!}> {{ $label }}
                            </label>
                        @endforeach
                    </div>
                </details>

                <details class="relative" name="job-menu">
                    <summary class="{{ $menuButton }}"><x-icon name="map-pin" class="size-5 shrink-0" /> <span class="truncate">{{ $location ?: 'Location' }}</span></summary>
                    <div class="{{ $menuPanel }}">
                        @foreach (['', ...$locations] as $option)
                            <label class="{{ $menuItem }}">
                                <input type="radio" name="location" value="{{ $option }}" @checked($location === $option) class="{{ $radio }} shrink-0" {!! $auto !!}> {{ $option ?: 'Semua lokasi' }}
                            </label>
                        @endforeach
                    </div>
                </details>
            </div>
            <noscript><x-button type="submit" variant="dark" class="text-sm">Cari</x-button></noscript>
        </form>

        @if ($jobs->isEmpty())
            <x-empty-state icon="briefcase" title="Lowongan tidak ditemukan" message="Coba kata kunci lain atau cek lagi nanti.">
                @unless ($isDefault)
                    <a href="{{ route('jobs.index') }}" class="text-sm font-semibold text-primary-dark hover:underline">Lihat semua lowongan</a>
                @endunless
            </x-empty-state>
        @endif

        @if ($featured)
            <div class="grid gap-6 lg:grid-cols-12 lg:gap-8">
                <article class="relative flex flex-col gap-6 overflow-hidden rounded-xl border border-line bg-white p-6 md:p-8 lg:col-span-7">
                    {{-- Aksen dekoratif di pojok kanan atas, sesuai Figma --}}
                    <span class="pointer-events-none absolute -top-12 -right-12 size-32 rounded-bl-full bg-[#8EE3FF]/20" aria-hidden="true"></span>

                    <div class="relative flex items-start justify-between gap-4">
                        <div class="flex min-w-0 items-center gap-4">
                            <span class="flex size-16 shrink-0 items-center justify-center rounded-xl bg-surface-2 text-2xl font-bold text-primary-dark">{{ mb_strtoupper(mb_substr($featured->company, 0, 1)) }}</span>
                            <div class="min-w-0">
                                <h2 class="text-xl font-semibold break-words text-ink md:text-2xl">{{ $featured->title }}</h2>
                                <p class="font-semibold text-primary-dark">{{ $featured->company }}</p>
                            </div>
                        </div>
                        <x-chip variant="cyan" class="shrink-0 tracking-wider uppercase">Featured</x-chip>
                    </div>

                    <div class="flex flex-wrap gap-x-4 gap-y-2 text-sm">
                        <span class="flex items-center gap-1"><x-icon name="map-pin" class="size-4" /> {{ $featured->location }}</span>
                        @if ($featured->job_type)
                            <span class="flex items-center gap-1"><x-icon name="briefcase" class="size-4" /> {{ $featured->job_type }}</span>
                        @endif
                        @if ($featured->application_deadline)
                            <span class="flex items-center gap-1"><x-icon name="calendar" class="size-4" /> s.d. {{ $featured->application_deadline->translatedFormat('d M Y') }}</span>
                        @endif
                    </div>

                    <div class="flex items-center gap-3 rounded-lg bg-surface-2 p-4">
                        <x-avatar :user="$featured->alumni" size="size-10" text="text-sm" class="border-2 border-primary-dark" />
                        <div class="min-w-0">
                            <p class="text-xs font-medium">Referral by <span class="font-bold text-ink">{{ $featured->alumni->name }}@if ($classYear($featured)), Class of {{ $classYear($featured) }}@endif</span></p>
                            <p class="mt-0.5 text-sm">Posted {{ $featured->created_at?->diffForHumans() }}</p>
                        </div>
                    </div>

                    <div class="text-sm leading-6">
                        <p class="line-clamp-4 whitespace-pre-line">{{ $featured->description }}</p>
                        @if ($featured->requirementList())
                            <p class="mt-4 font-semibold text-ink">Requirements</p>
                            <ul class="mt-1 list-disc pl-5">
                                @foreach (array_slice($featured->requirementList(), 0, 3) as $item)
                                    <li>{{ $item }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    <x-button :href="route('jobs.show', $featured)" variant="dark" class="mt-auto w-full text-sm">View Details</x-button>
                </article>

                <div class="flex flex-col gap-6 lg:col-span-5">
                    @foreach ($side as $job)
                        <article class="flex flex-col gap-4 rounded-xl border border-line bg-[#F3F4F5] p-6">
                            <div class="flex items-start justify-between gap-4">
                                <h3 class="min-w-0 text-sm font-bold break-words text-ink">{{ $job->title }}</h3>
                                <span class="shrink-0 text-xs font-medium">{{ $job->created_at?->diffForHumans() }}</span>
                            </div>
                            <p class="text-xs font-medium text-primary-dark">{{ $job->company }}@if ($job->job_type) &bull; {{ $job->job_type }}@endif</p>
                            <p class="flex items-center gap-2 text-sm"><x-icon name="check-circle" class="size-4 shrink-0" /> <span class="min-w-0">Referral by <span class="font-semibold">{{ $job->alumni->name }}</span></span></p>
                            <div class="flex items-center justify-between gap-4 pt-2">
                                <span class="flex flex-wrap gap-2">
                                    <span class="rounded-sm bg-line/20 px-2 py-1 text-sm text-ink">{{ $job->location }}</span>
                                    @unless ($job->isOpen())<x-chip>Closed</x-chip>@endunless
                                </span>
                                <a href="{{ route('jobs.show', $job) }}" class="shrink-0 text-sm font-semibold text-primary-dark hover:underline">View Details</a>
                            </div>
                        </article>
                    @endforeach

                    <a href="{{ route('account.edit') }}" class="block rounded-xl bg-[#386172] p-6 text-white transition hover:bg-[#386172]/90">
                        <x-icon name="star" class="size-6" />
                        <span class="mt-2 block font-bold">Boost Your Visibility</span>
                        <span class="mt-1 block text-sm text-white/90">Complete your alumni profile so students can get to know the person behind the referral.</span>
                    </a>
                </div>
            </div>
        @endif

        @if ($rows->isNotEmpty())
            <section>
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 class="text-2xl font-semibold text-ink">{{ $mine ? 'Lowongan Saya' : ($isDefault ? 'More Opportunities' : 'Hasil Lowongan') }}</h2>
                    @unless ($isDefault)
                        <a href="{{ route('jobs.index') }}" class="text-sm font-semibold text-primary-dark hover:underline">Lihat semua</a>
                    @endunless
                </div>

                <div class="mt-6 flex flex-col gap-4">
                    @foreach ($rows as $job)
                        <a href="{{ route('jobs.show', $job) }}" id="job-{{ $job->id }}" class="group flex scroll-mt-24 items-center gap-4 rounded-xl border border-line bg-surface p-4 transition hover:border-primary-dark md:gap-6 md:p-6">
                            <span class="flex size-12 shrink-0 items-center justify-center rounded-sm bg-surface-3 text-primary-dark"><x-icon name="briefcase" class="size-5" /></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-bold break-words text-ink">{{ $job->title }}</span>
                                <span class="block text-sm">{{ $job->company }} &bull; {{ $job->location }}@if ($job->job_type) &bull; {{ $job->job_type }}@endif</span>
                                <span class="mt-1 block text-xs md:hidden">Referral by {{ $job->alumni->name }}</span>
                            </span>
                            @unless ($job->isOpen())<x-chip class="shrink-0">Closed</x-chip>@endunless
                            <span class="hidden shrink-0 text-right md:block">
                                <span class="block text-xs font-medium">Referral by</span>
                                <span class="block text-sm font-semibold text-ink">{{ $job->alumni->name }}@if ($classYear($job)), {{ $classYear($job) }}@endif</span>
                            </span>
                            {{-- Jumlah pelamar hanya untuk pemilik lowongan. --}}
                            <span class="hidden w-32 shrink-0 text-right text-sm text-[#6E797F] md:block">{{ auth()->id() == $job->alumni_id ? $job->applications_count.' pelamar' : $job->created_at?->diffForHumans() }}</span>
                            <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-[#E1E3E4] text-ink transition group-hover:bg-primary-dark group-hover:text-white"><x-icon name="chevron-right" class="size-4" /></span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($jobs->hasMorePages())
            <div class="flex justify-center">
                <a href="{{ route('jobs.index', [...request()->except('page', 'show'), 'show' => $jobs->perPage() + 6]) }}#job-{{ $jobs->last()->id }}"
                    class="rounded-full border border-[#6E797F] px-8 py-3 text-sm font-semibold hover:bg-surface-2">Load More Postings</a>
            </div>
        @endif
    </div>
</x-layouts.app>
