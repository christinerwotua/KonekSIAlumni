<x-layouts.app title="Pratinjau Job Referral">
    <x-back-link :href="route('jobs.index')">Kembali ke Job Referral</x-back-link>
    <h1 class="text-3xl font-semibold text-primary-dark md:text-[32px]">Pratinjau Job Referral</h1>
    <p class="mt-1">Periksa kembali detail lowongan sebelum dipublikasikan.</p>

    <div class="mt-8 space-y-6">
        <section class="rounded-lg border border-[#E1E3E4] bg-white p-6">
            <h2 class="border-b border-[#E1E3E4] pb-3 text-2xl font-semibold text-ink">{{ $job->title }}</h2>
            <dl class="mt-5 grid gap-4 text-sm md:grid-cols-3">
                <div><dt class="font-semibold text-ink">Perusahaan</dt><dd class="mt-1">{{ $job->company }}</dd></div>
                <div><dt class="font-semibold text-ink">Lokasi Kerja</dt><dd class="mt-1">{{ $job->location }}</dd></div>
                <div><dt class="font-semibold text-ink">Batas Waktu Lamaran</dt><dd class="mt-1">{{ $job->application_deadline?->format('d M Y') }}</dd></div>
            </dl>
        </section>

        <section class="rounded-lg border border-[#E1E3E4] bg-white p-6">
            <h2 class="border-b border-[#E1E3E4] pb-3 text-2xl font-semibold text-ink">Deskripsi Pekerjaan</h2>
            <p class="mt-4 whitespace-pre-line">{{ $job->description }}</p>
        </section>

        <section class="rounded-lg border border-[#E1E3E4] bg-white p-6">
            <h2 class="border-b border-[#E1E3E4] pb-3 text-2xl font-semibold text-ink">Kualifikasi / Persyaratan</h2>
            <ul class="mt-4 list-disc space-y-2 pl-5">
                @foreach ($job->requirementList() as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>
        </section>
    </div>

    <form method="POST" action="{{ route('jobs.store') }}" class="mt-6 flex justify-end gap-3 border-t border-[#E1E3E4] pt-6">
        @csrf
        @foreach ($data as $field => $value)
            <textarea name="{{ $field }}" hidden>{{ $value }}</textarea>
        @endforeach
        <x-button type="submit" variant="outline" class="py-2.5! text-sm" formaction="{{ route('jobs.preview') }}" name="edit" value="1">Kembali Edit</x-button>
        <x-button type="submit" variant="dark" class="py-2.5! text-sm">Publish Lowongan</x-button>
    </form>
</x-layouts.app>
