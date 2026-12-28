@php
    // Nilai query yang bukan teks (mis. ?status[]=x) dianggap kosong.
    $status = is_string(request('status')) ? request('status') : null;
    $search = is_string(request('q')) ? request('q') : '';
    $auto = 'onchange="this.form.requestSubmit()"';
    $statusOptions = ['' => 'Semua status', 'open' => 'Dibuka', 'closed' => 'Ditutup'];
    $sortOptions = ['latest' => 'Terbaru', 'oldest' => 'Terlama', 'deadline' => 'Batas lamaran terdekat'];
    $menuButton = 'flex cursor-pointer list-none items-center gap-2 rounded-lg border border-line bg-white px-4 py-2.5 text-sm font-semibold text-ink hover:bg-surface [&::-webkit-details-marker]:hidden';
    $menuPanel = 'absolute right-0 z-20 mt-2 w-56 space-y-1 rounded-xl border border-line bg-white p-2 shadow-lg';
@endphp

<x-layouts.app title="Job Referral">
    <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h1 class="text-3xl font-bold text-primary-dark md:text-[40px] md:leading-tight">Job Referral</h1>
            <p class="mt-2 text-base md:text-lg">Explore career opportunities recommended by alumni.</p>
        </div>

        {{-- Pencarian, Filter (status), dan Sort dalam satu form GET --}}
        <form method="GET" action="{{ route('jobs.index') }}" class="flex flex-wrap items-center gap-3">
            @if (request('mine'))<input type="hidden" name="mine" value="1">@endif

            <div class="relative w-full sm:w-64">
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-5 -translate-y-1/2 text-gray-500" />
                <input type="search" name="q" value="{{ $search }}" placeholder="Search jobs..." aria-label="Cari lowongan"
                    class="w-full rounded-lg border border-line bg-white py-2.5 pr-3 pl-10 text-sm text-ink placeholder:text-gray-500 focus:border-primary-dark focus:ring-2 focus:ring-primary/20 focus:outline-none">
            </div>

            <details class="relative">
                <summary class="{{ $menuButton }}"><x-icon name="adjustments" class="size-5" /> Filter @if (in_array($status, ['open', 'closed'], true))<span class="size-2 rounded-full bg-primary-dark"></span>@endif</summary>
                <div class="{{ $menuPanel }}">
                    @foreach ($statusOptions as $value => $label)
                        <label class="flex cursor-pointer items-center gap-2 rounded-lg px-3 py-2 text-sm hover:bg-surface">
                            <input type="radio" name="status" value="{{ $value }}" @checked((string) $status === (string) $value || ($value === '' && ! in_array($status, ['open', 'closed'], true)))
                                class="size-4 text-primary-dark focus:ring-primary/30" {!! $auto !!}> {{ $label }}
                        </label>
                    @endforeach
                </div>
            </details>

            <details class="relative">
                <summary class="{{ $menuButton }}"><x-icon name="sort" class="size-5" /> Sort</summary>
                <div class="{{ $menuPanel }}">
                    @foreach ($sortOptions as $value => $label)
                        <label class="flex cursor-pointer items-center gap-2 rounded-lg px-3 py-2 text-sm hover:bg-surface">
                            <input type="radio" name="sort" value="{{ $value }}" @checked($sort === $value)
                                class="size-4 text-primary-dark focus:ring-primary/30" {!! $auto !!}> {{ $label }}
                        </label>
                    @endforeach
                </div>
            </details>

            <noscript><x-button type="submit" variant="dark" class="py-2.5! text-sm">Cari</x-button></noscript>

            @if (auth()->user()->isAlumni())
                <x-button :href="route('jobs.index', ['mine' => 1])" variant="ghost" class="py-2.5! text-sm">Lowongan Saya</x-button>
                <x-button :href="route('jobs.create')" variant="dark" class="py-2.5! text-sm"><x-icon name="plus" class="size-4" /> Post Referral</x-button>
            @endif
        </form>
    </div>

    @if (request('mine'))
        <p class="mt-4 text-sm">Menampilkan lowongan yang Anda posting. <a href="{{ route('jobs.index') }}" class="font-semibold text-primary-dark hover:underline">Lihat semua</a></p>
    @endif

    @if ($jobs->isEmpty())
        <x-empty-state class="mt-8" icon="briefcase" title="Lowongan tidak ditemukan" message="Coba kata kunci lain atau cek lagi nanti." />
    @else
        <div class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($jobs as $job)
                <article class="flex flex-col rounded-2xl border border-line bg-white p-6">
                    <div class="flex items-start justify-between">
                        <span class="flex size-10 items-center justify-center rounded-lg bg-[#E5EEFF] text-lg font-bold text-primary-dark">{{ mb_strtoupper(mb_substr($job->company, 0, 1)) }}</span>
                        @if (! $job->isOpen())
                            <x-chip class="bg-line-soft!">Closed</x-chip>
                        @elseif ($job->isNew())
                            <x-chip variant="cyan">New</x-chip>
                        @endif
                    </div>
                    <h3 class="mt-4 text-xl font-semibold text-[#121C28]">{{ $job->title }}</h3>
                    <p class="mt-1 text-sm">{{ $job->company }} &bull; {{ $job->location }}</p>
                    <div class="mt-4 mb-6 flex flex-wrap gap-2">
                        @if ($job->job_type)
                            <span class="rounded-full bg-[#E5EEFF] px-3 py-1 text-xs font-medium">{{ $job->job_type }}</span>
                        @endif
                        <span class="rounded-full bg-[#E5EEFF] px-3 py-1 text-xs font-medium">Referral: {{ $job->alumni->name }}</span>
                        @if ($job->application_deadline)
                            <span class="rounded-full bg-[#E5EEFF] px-3 py-1 text-xs font-medium">s.d. {{ $job->application_deadline->translatedFormat('d M Y') }}</span>
                        @endif
                    </div>
                    <div class="mt-auto flex items-center justify-between border-t border-line pt-4">
                        <span class="text-xs font-medium">
                            Posted {{ $job->created_at?->diffForHumans() }}
                            @if (auth()->id() == $job->alumni_id) &bull; {{ $job->applications_count }} pelamar @endif
                        </span>
                        <a href="{{ route('jobs.show', $job) }}" @class(['text-sm font-semibold hover:underline', 'text-primary-dark' => $job->isOpen(), 'text-muted' => ! $job->isOpen()])>Lihat Detail</a>
                    </div>
                </article>
            @endforeach
        </div>
        <div class="mt-8">{{ $jobs->links('partials.pagination') }}</div>
    @endif
</x-layouts.app>
