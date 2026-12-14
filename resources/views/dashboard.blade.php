@php
    // Foto hero: public/images/hero-campus.webp (atau .jpg). Tanpa file itu, hero memakai latar gradasi biru.
    $heroPhoto = collect(['webp', 'jpg'])
        ->map(fn ($ext) => "images/hero-campus.$ext")
        ->first(fn ($path) => file_exists(public_path($path)));
    $heroPhoto = $heroPhoto ? asset($heroPhoto) : null;
@endphp

<x-layouts.app title="Dashboard">
    {{-- Hero --}}
    <section class="relative overflow-hidden rounded-xl bg-primary">
        @if ($heroPhoto)
            <img src="{{ $heroPhoto }}" alt="" class="absolute inset-0 size-full object-cover" aria-hidden="true">
        @else
            <div class="absolute inset-0 opacity-20" style="background-image: radial-gradient(circle at 80% 20%, #fff 0, transparent 40%), radial-gradient(circle at 10% 90%, #fff 0, transparent 35%);"></div>
        @endif
        <div class="absolute inset-0 bg-linear-to-r from-[#2596BE]/95 via-[#2596BE]/80 to-[#2596BE]/35"></div>

        <div class="relative flex min-h-[400px] flex-col justify-center px-6 py-12 md:px-16">
            <h1 class="max-w-[520px] text-4xl leading-tight font-bold text-white md:text-[40px] md:leading-[48px]">Welcome back to the KonekSI Network.</h1>
            <p class="mt-6 max-w-[520px] text-lg leading-7 text-white/95">Connect with fellow alumni, discover talent, and explore exclusive job referrals within our academic community.</p>
            <div class="mt-8 flex flex-wrap gap-4">
                <a href="{{ route('alumni.index') }}" class="inline-flex items-center gap-2 rounded-lg bg-white px-6 py-3 font-semibold text-primary hover:bg-page">
                    <x-icon name="compass" class="size-5" /> Explore Directory
                </a>
                <a href="{{ $user->isMahasiswa() ? route('talent.edit') : route('account.edit') }}" class="inline-flex items-center gap-2 rounded-lg border border-white/90 px-6 py-3 font-semibold text-white hover:bg-white/10">
                    <x-icon name="user-plus" class="size-5" /> Update Profile
                </a>
            </div>
        </div>
    </section>

    @if ($unread)
        <a href="{{ route('notifications.index') }}" class="mt-6 flex items-center justify-between rounded-lg border border-primary/30 bg-primary/5 px-4 py-3 text-sm text-primary-dark hover:bg-primary/10">
            <span class="flex items-center gap-2"><x-icon name="bell" /> Anda punya {{ $unread }} notifikasi baru.</span>
            <x-icon name="arrow-right" class="size-4" />
        </a>
    @endif

    {{-- Quick Access --}}
    <section class="mt-12">
        <h2 class="text-3xl font-semibold text-ink md:text-[32px]">Quick Access</h2>
        <div class="mt-8 grid gap-6 md:grid-cols-3">
            @php
                $quick = [
                    // [SVG dari Figma, kotak latar di luar SVG?, judul, teks, CTA, url].
                    // Alumni Directory & Mentoring: SVG sudah berisi kotak 48x48; Talent Pool: SVG hanya ikon.
                    ['alumni-directory', null, 'Alumni Directory', 'Reconnect with peers and find mentors in your industry across 50+ graduation years.', 'Browse Now', route('alumni.index')],
                    ['talent-pool', 'bg-[#00677D]/10', 'Talent Pool',
                        $user->isAlumni() ? 'Recruiting? Browse vetted alumni portfolios and professional certifications in one place.' : 'Tampilkan profil, keahlian, dan CV-mu supaya mudah ditemukan alumni.',
                        $user->isAlumni() ? 'View Talent' : 'Kelola Profil', route('talent.index')],
                    ['mentoring', null, 'Mentoring', 'Give back or get guidance. Sign up for our quarterly mentorship matching cycle.', 'Join Program', route('mentoring.index')],
                ];
            @endphp
            @foreach ($quick as [$icon, $box, $name, $text, $cta, $url])
                <a href="{{ $url }}" class="group flex flex-col rounded-xl border border-line bg-surface-2 p-8 shadow-xs transition hover:border-primary">
                    @if ($box)
                        <span class="flex size-12 items-center justify-center rounded-lg {{ $box }}"><img src="{{ asset("images/quick-access/{$icon}.svg") }}" alt="" width="24" height="25" class="h-[25px] w-6"></span>
                    @else
                        <img src="{{ asset("images/quick-access/{$icon}.svg") }}" alt="" width="48" height="48" class="size-12">
                    @endif
                    <h3 class="mt-6 text-2xl font-semibold text-ink">{{ $name }}</h3>
                    <p class="mt-2 grow text-base leading-6">{{ $text }}</p>
                    <span class="mt-8 inline-flex items-center gap-1 text-primary group-hover:underline">{{ $cta }} <x-icon name="chevron-right" class="size-4 [&_path]:[stroke-width:3]" /></span>
                </a>
            @endforeach
        </div>
    </section>

    {{-- Job Referral Highlights --}}
    <section class="mt-16">
        <div class="flex items-end justify-between gap-4">
            <div>
                <h2 class="text-3xl font-semibold text-ink md:text-[32px]">Job Referral Highlights</h2>
                <p class="mt-1">Exclusive opportunities referred by fellow KonekSI alumni.</p>
            </div>
            <a href="{{ route('jobs.index') }}" class="hidden shrink-0 items-center gap-2 text-primary hover:underline sm:inline-flex">View All Jobs <x-icon name="arrow-right" class="size-4" /></a>
        </div>

        @if ($jobs->isEmpty())
            <x-empty-state class="mt-6" icon="briefcase" title="Belum ada lowongan dibuka"
                :message="$user->isAlumni() ? 'Jadilah yang pertama membagikan peluang karir.' : 'Cek lagi nanti, alumni akan membagikan lowongan di sini.'">
                @if ($user->isAlumni())
                    <x-button :href="route('jobs.create')"><x-icon name="plus" /> Post Referral</x-button>
                @endif
            </x-empty-state>
        @else
            <div class="mt-8 grid gap-6 md:grid-cols-3">
                @foreach ($jobs as $job)
                    @include('jobs.partials.card', ['job' => $job])
                @endforeach
            </div>
        @endif
    </section>
</x-layouts.app>
