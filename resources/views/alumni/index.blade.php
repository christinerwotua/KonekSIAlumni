<x-layouts.app title="Alumni Directory">
    @php
        $selectClass = 'w-full rounded-lg border border-line bg-white px-3 py-2 text-sm text-ink focus:border-primary-dark focus:ring-2 focus:ring-primary/20 focus:outline-none';
        $auto = 'onchange="this.form.requestSubmit()"';
    @endphp

    <div class="grid gap-8 lg:grid-cols-[256px_1fr]">
        {{-- Filter: satu form GET; kotak pencarian ikut lewat atribut form="dir-filters" --}}
        <aside class="h-fit rounded-xl bg-[#F3F4F5] p-6">
            <form id="dir-filters" method="GET" action="{{ route('alumni.index') }}" class="space-y-5">
                <p class="flex items-center gap-2 text-sm font-semibold tracking-wide text-primary-dark"><x-icon name="filter" class="size-4" /> FILTERS</p>

                <div>
                    <label for="batch" class="mb-1.5 block text-sm font-semibold text-ink">Batch</label>
                    <select id="batch" name="batch" class="{{ $selectClass }}" {!! $auto !!}>
                        <option value="">All Batches</option>
                        @foreach ($batches as $year)
                            <option value="{{ $year }}" @selected((string) request('batch') === (string) $year)>Class of {{ $year }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="major" class="mb-1.5 block text-sm font-semibold text-ink">Major</label>
                    <select id="major" name="major" class="{{ $selectClass }}" {!! $auto !!}>
                        <option value="">All Majors</option>
                        @foreach ($majors as $option)
                            <option value="{{ $option }}" @selected(request('major') === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="location" class="mb-1.5 block text-sm font-semibold text-ink">Location</label>
                    <div class="relative">
                        <x-icon name="map-pin" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-gray-500" />
                        <input id="location" type="text" name="location" value="{{ request('location') }}" placeholder="City or Country"
                            class="{{ $selectClass }} pl-9 placeholder:text-gray-500" {!! $auto !!}>
                    </div>
                </div>

                <fieldset>
                    <legend class="mb-2 text-sm font-semibold text-ink">Industry</legend>
                    <div class="space-y-2">
                        @foreach ($industryOptions as $option)
                            <label class="flex items-center gap-2 text-sm">
                                <input type="checkbox" name="industry[]" value="{{ $option }}" @checked(in_array($option, $selectedIndustries, true))
                                    class="size-4 rounded border-line text-primary-dark focus:ring-primary/30" {!! $auto !!}>
                                {{ $option }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <noscript><x-button type="submit" class="w-full py-2.5! text-sm">Terapkan</x-button></noscript>

                <a href="{{ route('alumni.index') }}" class="block rounded-lg bg-[#8EE3FF] py-2.5 text-center text-sm font-semibold text-[#00667C] hover:opacity-90">Reset Filters</a>

                @if (auth()->user()->isMahasiswa())
                    <a href="{{ route('connections.index') }}" class="flex items-center justify-center gap-2 text-sm font-semibold text-primary-dark hover:underline"><x-icon name="users" class="size-4" /> Koneksi Saya</a>
                @else
                    <a href="{{ route('connections.index') }}" class="flex items-center justify-center gap-2 text-sm font-semibold text-primary-dark hover:underline"><x-icon name="user-plus" class="size-4" /> Permintaan Koneksi</a>
                @endif
            </form>
        </aside>

        <div>
            <h1 class="text-3xl font-semibold text-ink md:text-[32px]">Alumni Directory</h1>
            <p class="mt-1">Terhubung dengan {{ number_format($total) }} alumni di jejaring KonekSI.</p>

            <div class="relative mt-6">
                <x-icon name="search" class="absolute top-1/2 left-4 size-5 -translate-y-1/2 text-gray-500" />
                <input type="search" name="q" form="dir-filters" value="{{ request('q') }}" placeholder="Search by name, company, or role..." aria-label="Cari alumni"
                    class="w-full rounded-xl border border-line bg-white py-4 pr-4 pl-12 text-ink placeholder:text-gray-500 focus:border-primary-dark focus:ring-2 focus:ring-primary/20 focus:outline-none">
            </div>

            @if ($alumni->isEmpty())
                <x-empty-state class="mt-8" title="Alumni tidak ditemukan" message="Coba kata kunci atau filter yang lain." />
            @else
                <div class="mt-8 grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($alumni as $alumnus)
                        @php $profile = $alumnus->alumniProfile; @endphp
                        <article class="flex flex-col items-center rounded-xl border border-line bg-white p-6 text-center">
                            <span class="relative rounded-full border-2 border-[#BEE9FF] p-0.5">
                                <x-avatar :user="$alumnus" size="size-[88px]" text="text-2xl" />
                                @if ($alumnus->mentorProfile)
                                    <span class="absolute right-0 bottom-1 flex size-6 items-center justify-center rounded-full border-2 border-white bg-primary-dark text-white" title="Mentor" aria-label="Mentor">
                                        <x-icon name="check" class="size-3.5" />
                                    </span>
                                @endif
                            </span>
                            <h3 class="mt-4 text-xl font-semibold text-ink md:text-2xl">{{ $alumnus->name }}</h3>
                            <div class="mt-2 flex flex-wrap items-center justify-center gap-2">
                                @if ($year = $profile?->graduation_year)
                                    <x-chip variant="blue">Class of '{{ substr($year, -2) }}</x-chip>
                                @endif
                                @if ($profile?->major)
                                    <span class="text-xs">{{ $profile->major }}</span>
                                @endif
                            </div>
                            <p class="mt-3 font-semibold text-ink">{{ $profile?->job_title ?: 'Alumni Sistem Informasi' }}</p>
                            <p class="text-sm">{{ collect([$profile?->company, $profile?->location])->filter()->implode(' • ') ?: '-' }}</p>
                            <a href="{{ route('alumni.show', $alumnus) }}" class="mt-5 w-full rounded-lg border border-primary-dark py-2 text-sm font-semibold text-primary-dark hover:bg-primary-dark/5">View Profile</a>
                        </article>
                    @endforeach
                </div>
                <div class="mt-8">{{ $alumni->links('partials.pagination') }}</div>
            @endif
        </div>
    </div>
</x-layouts.app>
