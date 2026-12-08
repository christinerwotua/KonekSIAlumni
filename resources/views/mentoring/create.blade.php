@php $alumnus = $mentor->alumni; @endphp

{{-- TASK 18 | SD 5.18.2 | 1.1.1.1.1.1.1.1 — Tampilkan formulir pengajuan mentoring. --}}
<x-layouts.app title="Pengajuan Mentoring">
    <x-back-link :href="route('mentoring.index')">Kembali ke Mentoring</x-back-link>
    <h1 class="text-3xl font-semibold text-ink md:text-[32px]">Formulir Pengajuan Mentoring</h1>
    <p class="mt-2 text-base leading-relaxed">Lengkapi formulir di bawah ini untuk mengajukan sesi mentoring. Informasi ini akan membantu mentor memahami kebutuhan dan ekspektasi Anda.</p>

    {{-- TASK 19 | SD 5.19.2 | 4.1.3.1 — Layout menampilkan konfirmasi di formulir. Detail adalah tautan opsional. --}}
    @if ($submittedRequestId = session('submitted_mentoring_request_id'))
        <x-button :href="route('mentoring.show', $submittedRequestId)" variant="outline" class="mt-4 py-2.5! text-sm">Lihat Detail Pengajuan</x-button>
    @endif

    <div class="mt-8 grid gap-6 lg:grid-cols-[minmax(0,2.07fr)_minmax(0,1fr)]">
        <form method="POST" action="{{ route('mentoring.store', $mentor) }}" enctype="multipart/form-data" class="min-w-0 space-y-6">
            @csrf
            {{-- TASK 19 | SD 5.19.2 | 1 dan 1.1 — setDataPengajuan(dataForm) menampung tujuan, topik, pengalaman, dan persiapan. --}}
            <section class="rounded-lg border border-line bg-white p-4 shadow-sm sm:p-6">
                <h2 class="border-b border-[#E1E3E4] pb-3 text-2xl font-semibold text-ink">1. Tujuan Mentoring</h2>
                <div class="mt-5 space-y-5">
                    <x-textarea name="goal" label="Apa tujuan utama anda mengikuti sesi mentoring ini? *" rows="3" class="rounded-sm!"
                        placeholder="Jelaskan secara singkat apa yang ingin Anda capai..." maxlength="3000" required />
                    <x-textarea name="topic" label="Topik spesifik yang ingin dibahas *" rows="2" class="rounded-sm!"
                        placeholder="Contoh: Persiapan karir di bidang Data Science, Review CV, dll." maxlength="255" required />
                </div>
            </section>

            <section class="rounded-lg border border-line bg-white p-4 shadow-sm sm:p-6">
                <h2 class="border-b border-[#E1E3E4] pb-3 text-2xl font-semibold text-ink">2. Pengalaman &amp; Persiapan</h2>
                <div class="mt-5 space-y-5">
                    {{-- TASK 19 | SD 5.19.2 | 1 dan 1.1 — Latar belakang atau pengalaman diisi pada bagian Pengalaman & Persiapan. --}}
                    <x-textarea name="experience" label="Ceritakan singkat tentang latar belakang atau pengalaman anda saat ini *" rows="3" class="rounded-sm!"
                        placeholder="Pendidikan, pekerjaan saat ini, atau proyek yang sedang dikerjakan..." maxlength="3000" required />
                    <div>
                        <label for="attachment" class="block text-sm font-semibold text-ink">Unggah CV / Portfolio (Opsional)</label>
                        <div id="attachment-dropzone" @class([
                            'relative mt-2 flex flex-col items-center gap-1 rounded-sm border border-dashed px-4 py-8 text-center text-sm hover:bg-surface focus-within:ring-2 focus-within:ring-primary/40',
                            'border-red-500' => $errors->has('attachment'),
                            'border-line' => ! $errors->has('attachment'),
                        ])>
                            {{-- TASK 19 | SD 5.19.2 | OPT | 2 — Mahasiswa memilih file lampiran. --}}
                            <input id="attachment" name="attachment" type="file" accept=".pdf,.doc,.docx"
                                class="absolute inset-0 size-full cursor-pointer opacity-0"
                                aria-describedby="attachment-format attachment-filename{{ $errors->has('attachment') ? ' attachment-error' : '' }}"
                                @if ($errors->has('attachment')) aria-invalid="true" @endif>
                            <img src="{{ asset('icons/mentoring-upload.svg') }}" alt="">
                            <p class="mt-2"><span id="attachment-action" class="font-semibold text-primary-dark">Pilih file</span> atau tarik dan lepas di sini</p>
                            <p id="attachment-format">PDF, DOC, atau DOCX · maks. 10 MB</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-x-4">
                            <p id="attachment-filename" class="max-w-full font-medium wrap-anywhere text-ink" aria-live="polite"></p>
                            <button id="attachment-remove" type="button" hidden class="py-2 text-sm font-semibold text-primary-dark underline">Hapus pilihan file</button>
                        </div>
                        {{-- TASK 19 | SD 5.19.2 | 4.1.2.1 — Tampilkan kesalahan lampiran. Komponen input menampilkan kesalahan isian lain. --}}
                        @error('attachment')
                            <p id="attachment-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    @if ($documents->isNotEmpty())
                        @php $selectedCv = old('cv_id'); @endphp
                        <details id="stored-cv-options" class="text-sm" @if (filled($selectedCv) || $errors->has('cv_id')) open @endif>
                            <summary class="w-fit cursor-pointer font-semibold text-primary-dark hover:underline">Gunakan CV yang sudah tersimpan</summary>
                            <div class="mt-3">
                                <label for="cv_id" class="mb-1.5 block font-semibold text-ink">Pilih dokumen tersimpan</label>
                                <select id="cv_id" name="cv_id" aria-describedby="attachment-priority{{ $errors->has('cv_id') ? ' stored-cv-error' : '' }}"
                                    @if ($errors->has('cv_id')) aria-invalid="true" @endif
                                    @class(['w-full rounded-sm border bg-white px-4 py-2.5 text-ink', 'border-red-500' => $errors->has('cv_id'), 'border-line' => ! $errors->has('cv_id')])>
                                    <option value="">Tanpa dokumen tersimpan</option>
                                    @foreach ($documents as $document)
                                        <option value="{{ $document->id }}" @selected(is_scalar($selectedCv) && (string) $selectedCv === (string) $document->id)>{{ $document->typeLabel() }} - {{ $document->file_name }}</option>
                                    @endforeach
                                </select>
                                <p id="attachment-priority" class="mt-2 text-xs">Jika file baru juga dipilih, pengajuan memakai file baru.</p>
                                @error('cv_id')
                                    <p id="stored-cv-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </details>
                    @elseif ($errors->has('cv_id'))
                        <p class="text-sm text-red-600" role="alert">{{ $errors->first('cv_id') }}</p>
                    @endif
                </div>
            </section>

            <section class="rounded-lg border border-line bg-white p-4 shadow-sm sm:p-6">
                <h2 class="border-b border-[#E1E3E4] pb-3 text-2xl font-semibold text-ink">3. Ketersediaan Waktu</h2>
                <div class="mt-5 space-y-5">
                    {{-- TASK 19 | SD 5.19.2 | 3 dan 3.1 — Pilih jadwal dan isi pesan tambahan. Input merepresentasikan setJadwalDanPesan(jadwal, pesan). --}}
                    <x-input name="proposed_schedule" type="datetime-local" label="Pilih Jadwal yang Diharapkan *" :min="now()->format('Y-m-d\TH:i')" class="rounded-sm!" required />
                    <x-textarea name="additional_message" label="Pesan Tambahan (Opsional)" rows="2" class="rounded-sm!"
                        placeholder="Ada hal lain yang ingin Anda sampaikan?" maxlength="3000" />
                </div>
            </section>

            <div class="flex justify-end gap-3">
                <x-button :href="route('mentoring.index')" variant="outline" class="py-2.5! text-sm">Batal</x-button>
                {{-- TASK 19 | SD 5.19.2 | 4 dan 4.1 — Kirim Pengajuan mengirim formulir beserta lampiran opsional. --}}
                <x-button type="submit" variant="dark" class="py-2.5! text-sm">Kirim Pengajuan</x-button>
            </div>
        </form>

        <aside class="h-fit rounded-lg border border-line bg-white p-4 shadow-sm sm:p-6">
            <h2 class="text-sm font-semibold tracking-wider">INFORMASI MENTOR</h2>
            <div class="mt-4 flex items-center gap-4">
                <x-avatar :user="$alumnus" size="size-16" text="text-lg" />
                <div>
                    <p class="text-xl font-bold text-ink">{{ $alumnus->name }}</p>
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
                        <p class="text-sm text-ink">Tahun kelulusan {{ $year }}</p>
                    </div>
                @endif
            </div>
        </aside>
    </div>
</x-layouts.app>
