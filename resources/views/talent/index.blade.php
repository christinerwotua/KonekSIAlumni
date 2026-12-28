<x-layouts.app title="Talent Pool">
    @if (auth()->user()->isMahasiswa())
        {{-- Versi mahasiswa: profil sendiri di atas --}}
        <h1 class="text-3xl font-semibold text-ink md:text-[32px]">Profil Talent Anda</h1>
        <section class="mt-6 flex flex-col gap-6 rounded-xl border border-line bg-surface p-6 shadow-sm md:flex-row md:items-center md:justify-between md:p-8">
            <div class="flex items-center gap-5">
                <x-avatar :user="auth()->user()" size="size-20" text="text-2xl" />
                <div>
                    <p class="text-2xl font-semibold text-ink">{{ auth()->user()->name }}</p>
                    <p>{{ auth()->user()->mahasiswaProfile?->study_program }} &bull; NIM {{ auth()->user()->mahasiswaProfile?->nim }}</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @if ($myProfile?->headline)
                            <span class="rounded-full bg-[#BFE9FD] px-3 py-1 text-xs font-medium text-[#214C5C]">{{ $myProfile->headline }}</span>
                        @endif
                        @foreach (array_slice($myProfile?->skillList() ?? [], 0, 4) as $skill)
                            <x-chip variant="gray" class="bg-surface-2!">{{ $skill }}</x-chip>
                        @endforeach
                        @if ($myProfile)
                            <x-chip :variant="$myProfile->is_visible ? 'success' : 'warning'">{{ $myProfile->is_visible ? 'Tampil di Talent Pool' : 'Draf (belum tampil)' }}</x-chip>
                        @else
                            <x-chip variant="warning">Belum dibuat</x-chip>
                        @endif
                    </div>
                </div>
            </div>
            <div class="flex gap-3">
                @if ($myProfile)
                    <x-button :href="route('talent.show', $myProfile)" variant="ghost" class="py-2.5! text-sm">Lihat</x-button>
                @endif
                @if ($myProfile)
                    <form method="POST" action="{{ route('talent.status') }}">
                        @csrf
                        @method('PATCH')
                        <x-button type="submit" variant="ghost" class="py-2.5! text-sm">{{ $myProfile->is_visible ? 'Sembunyikan' : 'Tampilkan' }}</x-button>
                    </form>
                @endif
                <x-button :href="route('talent.edit')" variant="outline" class="py-2.5! text-sm"><x-icon name="pencil" class="size-4" /> Edit Profil</x-button>
            </div>
        </section>

        <div class="mt-12 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <h2 class="text-2xl font-semibold text-ink md:text-[32px]">Talent Lainnya</h2>
        </div>
    @else
        <x-page-header title="Talent Pool" subtitle="Temukan mahasiswa berbakat sesuai keahlian yang Anda butuhkan." />
    @endif

    @php $auto = 'onchange="this.form.requestSubmit()"'; @endphp

    <div class="mt-6 grid gap-8 lg:grid-cols-[256px_1fr]">
        {{-- Filter: satu form GET; kotak pencarian ikut lewat atribut form="talent-filters" --}}
        <aside class="h-fit rounded-xl border border-line bg-white p-6">
            <form id="talent-filters" method="GET" action="{{ route('talent.index') }}" class="space-y-6">
                <input type="hidden" name="view" value="{{ $layout }}">

                <fieldset>
                    <legend class="mb-3 text-sm font-semibold tracking-wide text-ink uppercase">Filter by Batch</legend>
                    <div class="space-y-2">
                        @forelse ($batches as $year)
                            <label class="flex items-center gap-2 text-sm">
                                <input type="checkbox" name="batch[]" value="{{ $year }}" @checked(in_array($year, $selectedBatches, true))
                                    class="size-4 rounded border-line text-primary-dark focus:ring-primary/30" {!! $auto !!}>
                                Class of {{ $year }}
                            </label>
                        @empty
                            <p class="text-sm">Belum ada data angkatan.</p>
                        @endforelse
                    </div>
                </fieldset>

                <fieldset>
                    <legend class="mb-3 text-sm font-semibold tracking-wide text-ink uppercase">Expertise</legend>
                    <div class="space-y-2">
                        @foreach ($expertiseOptions as $option)
                            <label class="flex items-center gap-2 text-sm">
                                <input type="checkbox" name="expertise[]" value="{{ $option }}" @checked(in_array($option, $selectedExpertise, true))
                                    class="size-4 rounded border-line text-primary-dark focus:ring-primary/30" {!! $auto !!}>
                                {{ $option }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <noscript><x-button type="submit" class="w-full py-2.5! text-sm">Terapkan</x-button></noscript>

                <a href="{{ route('talent.index', ['view' => $layout]) }}" class="block rounded-lg border border-primary-dark py-2.5 text-center text-sm font-semibold text-primary-dark hover:bg-primary-dark/5">Reset All Filters</a>
            </form>
        </aside>

        <div class="min-w-0">
            <div class="flex items-center justify-between gap-4">
                <div class="relative w-full md:max-w-md">
                    <x-icon name="search" class="absolute top-1/2 left-4 size-5 -translate-y-1/2 text-gray-500" />
                    <input type="search" name="q" form="talent-filters" value="{{ request('q') }}" placeholder="Search by name, role or skill..." aria-label="Cari talent"
                        class="w-full rounded-xl border border-line bg-[#F3F4F5] py-3.5 pr-4 pl-12 text-ink placeholder:text-gray-500 focus:border-primary-dark focus:ring-2 focus:ring-primary/20 focus:outline-none">
                </div>

                <div class="flex shrink-0 gap-1 rounded-lg bg-[#F3F4F5] p-1" role="group" aria-label="Tampilan">
                    @foreach (['grid' => 'Grid', 'list' => 'List'] as $mode => $label)
                        <a href="{{ request()->fullUrlWithQuery(['view' => $mode, 'page' => null]) }}" aria-label="Tampilan {{ $label }}" aria-pressed="{{ $layout === $mode ? 'true' : 'false' }}"
                            @class(['rounded-md p-2', 'bg-white text-primary-dark shadow-sm' => $layout === $mode, 'text-muted hover:text-primary-dark' => $layout !== $mode])>
                            <x-icon :name="$mode" class="size-5" />
                        </a>
                    @endforeach
                </div>
            </div>

            @if ($talents->isEmpty())
                <x-empty-state class="mt-8" icon="academic" title="Belum ada talent yang tampil"
                    message="Profil muncul di sini setelah mahasiswa mengaktifkan opsi tampil di Talent Pool, atau coba ubah filter." />
            @else
                <div @class(['mt-8 grid gap-6', 'sm:grid-cols-2 xl:grid-cols-3' => $layout === 'grid'])>
                    @foreach ($talents as $talent)
                        @include('talent.partials-card', ['talent' => $talent, 'layout' => $layout])
                    @endforeach
                </div>
                <div class="mt-8">{{ $talents->links('partials.pagination') }}</div>
            @endif
        </div>
    </div>
</x-layouts.app>
