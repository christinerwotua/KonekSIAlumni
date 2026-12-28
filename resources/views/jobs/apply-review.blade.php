<x-layouts.app title="Ringkasan Pengajuan">
    <x-back-link :href="route('jobs.show', $job)">Kembali ke detail lowongan</x-back-link>

    <div class="mx-auto max-w-[672px] rounded-xl border border-line bg-white p-6 shadow-sm md:p-10">
        <h1 class="text-2xl font-semibold text-ink md:text-[32px]">Ringkasan Pengajuan</h1>
        <p class="mt-2">Periksa kembali lamaran Anda sebelum dikirim.</p>

        <dl class="mt-8 space-y-5 text-sm">
            <div>
                <dt class="font-semibold text-ink">Lowongan</dt>
                <dd class="mt-1">{{ $job->title }} di {{ $job->company }}</dd>
            </div>
            <div>
                <dt class="font-semibold text-ink">Dokumen yang dikirim</dt>
                <dd class="mt-1 flex items-center gap-2">
                    <x-icon name="document" class="size-5 text-primary-dark" />
                    {{ $cv->file_name }} ({{ $cv->typeLabel() }})
                </dd>
            </div>
            @if (! empty($data['portfolio_url']))
                <div>
                    <dt class="font-semibold text-ink">Link portofolio</dt>
                    <dd class="mt-1 break-all">{{ $data['portfolio_url'] }}</dd>
                </div>
            @endif
            <div>
                <dt class="font-semibold text-ink">Alasan melamar</dt>
                <dd class="mt-1 whitespace-pre-line">{{ $data['message'] }}</dd>
            </div>
        </dl>

        <form method="POST" action="{{ route('applications.store', $job) }}" class="mt-8 flex justify-end gap-3 border-t border-line pt-6">
            @csrf
            <input type="hidden" name="cv_id" value="{{ $data['cv_id'] }}">
            <input type="hidden" name="portfolio_url" value="{{ $data['portfolio_url'] ?? '' }}">
            <textarea name="message" hidden>{{ $data['message'] }}</textarea>
            <x-button type="submit" variant="ghost" class="py-2.5! text-sm" formaction="{{ route('applications.review', $job) }}" name="edit" value="1">Kembali Edit</x-button>
            <x-button type="submit" variant="dark" class="py-2.5! text-sm">Kirim Lamaran</x-button>
        </form>
    </div>
</x-layouts.app>
