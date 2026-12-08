@php $alumnus = $mentor->alumni; @endphp

{{-- TASK 18 | SD 5.18.2 | 1.1.1.1.1.1.1.1 — Tampilkan formulir pengajuan mentoring. --}}
<x-layouts.app title="Pengajuan Mentoring">
    <x-back-link :href="route('mentoring.index')">Kembali ke Mentoring</x-back-link>
    <h1 class="text-3xl font-semibold text-ink md:text-[32px]">Formulir Pengajuan Mentoring</h1>
    <p class="mt-2 max-w-[760px]">Lengkapi formulir di bawah ini. Informasi ini membantu mentor memahami kebutuhan dan ekspektasi Anda.</p>

    {{-- TASK 19 | SD 5.19.2 | 4.1.3.1 — Layout menampilkan konfirmasi di formulir. Detail adalah tautan opsional. --}}
    @if ($submittedRequestId = session('submitted_mentoring_request_id'))
        <x-button :href="route('mentoring.show', $submittedRequestId)" variant="outline" class="mt-4 py-2.5! text-sm">Lihat Detail Pengajuan</x-button>
    @endif

    <div class="mt-8 grid gap-6 lg:grid-cols-[1fr_363px]">
        <form method="POST" action="{{ route('mentoring.store', $mentor) }}" enctype="multipart/form-data" class="min-w-0 space-y-6">
            @csrf
            {{-- TASK 19 | SD 5.19.2 | 1 dan 1.1 — setDataPengajuan(dataForm) menampung tujuan, topik, pengalaman, dan persiapan. --}}
            <section class="rounded-lg border border-line bg-white p-6">
                <h2 class="border-b border-[#E1E3E4] pb-3 text-2xl font-semibold text-ink">1. Tujuan Mentoring</h2>
                <div class="mt-5 space-y-5">
                    <x-textarea name="goal" label="Apa tujuan utama anda mengikuti sesi mentoring ini? *" rows="4"
                        placeholder="Jelaskan secara singkat apa yang ingin Anda capai..." maxlength="3000" required />
                    <x-textarea name="topic" label="Topik spesifik yang ingin dibahas *" rows="2"
                        placeholder="Contoh: Persiapan karir di bidang Data Science, Review CV, dll." maxlength="255" required />
                </div>
            </section>

            <section class="rounded-lg border border-line bg-white p-6">
                <h2 class="border-b border-[#E1E3E4] pb-3 text-2xl font-semibold text-ink">2. Pengalaman &amp; Persiapan</h2>
                <div class="mt-5 space-y-5">
                    {{-- TASK 19 | SD 5.19.2 | 1 dan 1.1 — Latar belakang atau pengalaman diisi pada bagian Pengalaman & Persiapan. --}}
                    <x-textarea name="experience" label="Ceritakan singkat tentang latar belakang atau pengalaman anda saat ini *"
                        placeholder="Pendidikan, pekerjaan saat ini, atau proyek yang sedang dikerjakan..." maxlength="3000" required />
                    @if ($documents->isNotEmpty())
                        <x-select name="cv_id" label="Lampirkan CV / Portofolio (opsional)" placeholder="Tanpa lampiran"
                            :options="$documents->mapWithKeys(fn ($d) => [$d->id => $d->typeLabel() . ' - ' . $d->file_name])->all()" />
                    @else
                        <p class="text-sm">Belum ada dokumen tersimpan. <a href="{{ route('talent.edit') }}" class="font-semibold text-primary-dark hover:underline">Buka Profil Talent</a></p>
                    @endif

                    <div>
                        <label for="attachment" class="block text-sm font-semibold text-ink">Unggah CV / Portfolio (Opsional)</label>
                        <div @class([
                            'relative mt-2 flex flex-col items-center gap-1 rounded-lg border border-dashed px-4 py-8 text-center text-sm hover:bg-surface focus-within:ring-2 focus-within:ring-primary/40',
                            'border-red-500' => $errors->has('attachment'),
                            'border-line' => ! $errors->has('attachment'),
                        ])>
                            {{-- TASK 19 | SD 5.19.2 | OPT | 2 — Mahasiswa memilih file lampiran. --}}
                            <input id="attachment" name="attachment" type="file" accept=".pdf,.doc,.docx"
                                class="absolute inset-0 size-full cursor-pointer opacity-0"
                                aria-describedby="attachment-format attachment-priority{{ $errors->has('attachment') ? ' attachment-error' : '' }}"
                                @if ($errors->has('attachment')) aria-invalid="true" @endif
                                onchange="document.getElementById('attachment-filename').textContent = this.files[0]?.name ?? ''">
                            <img src="{{ asset('icons/mentoring-upload.svg') }}" alt="">
                            <p class="mt-2"><span class="font-semibold text-primary-dark">Pilih file</span> atau tarik dan lepas di sini</p>
                            <p id="attachment-format">PDF, DOC, atau DOCX · maks. 10 MB</p>
                            <p id="attachment-filename" class="max-w-full font-medium wrap-anywhere text-ink" aria-live="polite"></p>
                        </div>
                        <p id="attachment-priority" class="mt-2 text-xs text-muted">Jika Anda memilih keduanya, pengajuan akan memakai file baru.</p>
                        {{-- TASK 19 | SD 5.19.2 | 4.1.2.1 — Tampilkan kesalahan lampiran. Komponen input menampilkan kesalahan isian lain. --}}
                        @error('attachment')
                            <p id="attachment-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </section>

            <section class="rounded-lg border border-line bg-white p-6">
                <h2 class="border-b border-[#E1E3E4] pb-3 text-2xl font-semibold text-ink">3. Ketersediaan Waktu</h2>
                <div class="mt-5 space-y-5">
                    {{-- TASK 19 | SD 5.19.2 | 3 dan 3.1 — Pilih jadwal dan isi pesan tambahan. Input merepresentasikan setJadwalDanPesan(jadwal, pesan). --}}
                    <x-input name="proposed_schedule" type="datetime-local" label="Pilih Jadwal yang Diharapkan *" :min="now()->format('Y-m-d\TH:i')" required />
                    <x-textarea name="additional_message" label="Pesan Tambahan (Opsional)" rows="3"
                        placeholder="Ada hal lain yang ingin Anda sampaikan?" maxlength="3000" />
                </div>
            </section>

            <div class="flex justify-end gap-3">
                <x-button :href="route('mentoring.index')" variant="outline" class="py-2.5! text-sm">Batal</x-button>
                {{-- TASK 19 | SD 5.19.2 | 4 dan 4.1 — Kirim Pengajuan mengirim formulir beserta lampiran opsional. --}}
                <x-button type="submit" variant="dark" class="py-2.5! text-sm">Kirim Pengajuan</x-button>
            </div>
        </form>

        <aside class="h-fit rounded-lg border border-line bg-white p-6 shadow-sm">
            <p class="text-sm font-semibold tracking-wide">INFORMASI MENTOR</p>
            <div class="mt-4 flex items-center gap-4">
                <x-avatar :user="$alumnus" size="size-16" text="text-lg" />
                <div>
                    <p class="text-xl font-semibold text-ink">{{ $alumnus->name }}</p>
                    <p class="text-sm">{{ $alumnus->headline() ?: 'Alumni' }}</p>
                </div>
            </div>
            <div class="mt-4 space-y-4 border-t border-[#E1E3E4] pt-4">
                <div>
                    <p class="text-xs font-medium">Bidang Keahlian</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($mentor->expertiseList() as $skill)
                            <x-chip variant="blue">{{ $skill }}</x-chip>
                        @endforeach
                    </div>
                </div>
                @if ($year = $alumnus->alumniProfile?->graduation_year)
                    <div>
                        <p class="text-xs font-medium">Alumni</p>
                        <p class="text-sm text-ink">Angkatan lulus {{ $year }}</p>
                    </div>
                @endif
            </div>
        </aside>
    </div>
</x-layouts.app>
