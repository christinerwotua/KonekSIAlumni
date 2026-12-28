@php
    $card = 'rounded-xl border border-l-4 border-line border-l-[#8DBBCF] bg-white p-6';
    $cardTitle = 'flex items-center gap-2 text-lg font-semibold text-primary-dark';
    // Setelah validasi gagal, pakai isian terakhir (checkbox yang dilepas tidak ikut terkirim).
    $isVisible = session()->hasOldInput() ? old('is_visible') : $profile->is_visible;
    $openToHire = session()->hasOldInput() ? old('open_to_hire') : $profile->open_to_hire;
@endphp

<x-layouts.app title="Edit Profil Talent">
    <div class="mx-auto max-w-[704px]">
        <div class="flex items-center gap-4">
            <a href="{{ route('talent.index') }}" aria-label="Kembali ke Talent Pool" class="rounded-lg p-2 text-ink hover:bg-surface-2"><x-icon name="arrow-left" /></a>
            <h1 class="text-2xl font-semibold text-ink">Edit Profil Talent</h1>
        </div>

        <form method="POST" action="{{ route('talent.update') }}" id="talent-form" class="mt-6 space-y-6">
            @csrf @method('PUT')

            <section class="{{ $card }}">
                <h2 class="{{ $cardTitle }}"><x-icon name="user" class="size-4" /> Informasi Pribadi</h2>
                <div class="mt-4 space-y-4">
                    <x-input name="name" label="Nama Lengkap" :value="$user->name" required />
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-input name="headline" label="Peran Saat Ini" :value="$profile->headline" placeholder="Contoh: Frontend Developer" />
                        <x-select name="expertise" label="Bidang Keahlian Utama" placeholder="Pilih bidang" :selected="$profile->expertise" :options="$expertiseOptions" />
                        <x-input name="phone" type="tel" label="Nomor Telepon (opsional)" icon="phone" :value="$profile->phone" placeholder="+62 812 3456 7890" hint="Tampil di profil Anda bagi alumni yang melihat Talent Pool." />
                        <x-input name="linkedin_url" type="url" label="LinkedIn (opsional)" icon="link" :value="$profile->linkedin_url" placeholder="https://linkedin.com/in/nama-anda" />
                    </div>
                </div>
            </section>

            <section class="{{ $card }}">
                <h2 class="{{ $cardTitle }}"><x-icon name="check-circle" class="size-4" /> Keahlian &amp; Spesialisasi</h2>
                <div class="mt-4">
                    <x-input name="skills" label="Keahlian (pisahkan dengan koma)" :value="$profile->skills" autocomplete="off"
                        placeholder="Ketik keahlian, mis. Python, UI Design, Data Analysis..." />
                    {{-- Chip mengikuti isi kolom di atas; tombol × menghapus satu keahlian (diisi ulang oleh skrip di bawah). --}}
                    <div id="skill-chips" class="mt-3 flex flex-wrap gap-2" aria-live="polite">
                        @foreach ($profile->skillList() as $skill)
                            <span class="inline-flex items-center gap-1 rounded-full border border-line bg-[#BFE9FD] px-3 py-1 text-xs font-medium text-[#214C5C]">{{ $skill }}</span>
                        @endforeach
                    </div>
                </div>
            </section>

            <section class="{{ $card }}">
                <h2 class="{{ $cardTitle }}"><x-icon name="document" class="size-4" /> Ringkasan Profesional</h2>
                <div class="mt-4">
                    <x-textarea name="bio" label="Deskripsikan profil profesional Anda secara singkat" :value="$profile->bio" rows="4" placeholder="Ceritakan latar belakang, minat, dan keahlian utama Anda" />
                </div>
            </section>

            <section class="{{ $card }}">
                <h2 class="{{ $cardTitle }}"><x-icon name="briefcase" class="size-4" /> Pengalaman</h2>
                <div class="mt-4">
                    <x-textarea name="experience" label="Magang, organisasi, proyek, atau asisten praktikum" :value="$profile->experience" rows="4" placeholder="Contoh: UX Architect Intern, lalu satu baris penjelasan" hint="Pisahkan tiap pengalaman dengan baris kosong. Baris pertama dipakai sebagai judul." />
                </div>
            </section>

            <section class="{{ $card }} divide-y divide-line">
                <div class="flex items-center justify-between gap-4 pb-5">
                    <div>
                        <h2 class="{{ $cardTitle }}"><x-icon name="briefcase" class="size-4" /> Status Pekerjaan</h2>
                        <p class="mt-1 text-sm">Beri tahu perekrut bahwa Anda terbuka untuk peluang baru.</p>
                    </div>
                    <label class="flex shrink-0 cursor-pointer items-center gap-3">
                        <span class="relative inline-flex items-center">
                            <input type="checkbox" name="open_to_hire" value="1" class="peer sr-only" @checked($openToHire)>
                            <span class="h-7 w-14 rounded-full bg-line transition peer-checked:bg-primary-dark peer-focus-visible:ring-2 peer-focus-visible:ring-primary/40"></span>
                            <span class="absolute left-1 size-5 rounded-full bg-white shadow transition peer-checked:translate-x-7"></span>
                        </span>
                        <span class="text-sm font-semibold text-ink">Tersedia untuk Hire</span>
                    </label>
                </div>
                <div class="flex items-center justify-between gap-4 pt-5">
                    <div>
                        <h2 class="text-base font-semibold text-primary-dark">Tampil di Talent Pool</h2>
                        <p class="mt-1 text-sm">Aktifkan supaya alumni dan rekruter bisa menemukan profil Anda.</p>
                    </div>
                    {{-- Toggle visibilitas menentukan apakah profil mahasiswa tampil di daftar Talent Pool akun lain. --}}
                    <label class="relative inline-flex shrink-0 cursor-pointer items-center">
                        <input type="checkbox" name="is_visible" value="1" class="peer sr-only" @checked($isVisible)>
                        <span class="h-7 w-14 rounded-full bg-line transition peer-checked:bg-primary-dark peer-focus-visible:ring-2 peer-focus-visible:ring-primary/40"></span>
                        <span class="absolute left-1 size-5 rounded-full bg-white shadow transition peer-checked:translate-x-7"></span>
                        <span class="sr-only">Tampil di Talent Pool</span>
                    </label>
                </div>
            </section>
        </form>

        {{-- Dokumen pendukung: form unggah & hapus terpisah dari form profil (unggah file langsung terkirim saat dipilih). --}}
        <section class="{{ $card }} mt-6">
            <h2 class="{{ $cardTitle }}"><x-icon name="paperclip" class="size-4" /> Dokumen Pendukung</h2>
            <p class="mt-1 text-sm">CV dipakai saat melamar lowongan dan mengajukan mentoring.</p>

            <div id="doc-drop" class="mt-4 rounded-lg border-2 border-dashed border-line p-6 text-center transition">
                <form method="POST" action="{{ route('talent.documents.store') }}" enctype="multipart/form-data" id="doc-form">
                    @csrf
                    <label class="block cursor-pointer rounded-lg focus-within:ring-2 focus-within:ring-primary/40">
                        <span class="mx-auto flex size-12 items-center justify-center rounded-full bg-surface-2 text-muted"><x-icon name="upload" /></span>
                        <span class="mt-3 block text-sm font-semibold text-ink">Pilih file atau seret &amp; jatuhkan di sini</span>
                        <span class="mt-1 block text-xs">PDF, DOC, DOCX hingga 10MB</span>
                        <input type="file" name="file" id="doc-file" accept=".pdf,.doc,.docx" class="sr-only" aria-label="File dokumen" onchange="this.form.requestSubmit()">
                    </label>
                    <div class="mx-auto mt-4 max-w-xs text-left">
                        <x-select name="type" label="Jenis dokumen" :options="$documentTypes" selected="cv" />
                    </div>
                    @error('file')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                </form>

                <ul class="mx-auto mt-5 max-w-md space-y-2 text-left">
                    @forelse ($profile->documents as $document)
                        <li class="flex items-center gap-3 rounded-lg border border-line bg-surface px-3 py-2">
                            <x-icon name="document" class="size-5 shrink-0 text-primary-dark" />
                            <a href="{{ route('talent.documents.download', $document) }}" class="min-w-0 flex-1 text-sm">
                                <span class="block truncate text-ink">{{ $document->file_name }}</span>
                                <span class="block text-xs">{{ $document->typeLabel() }}</span>
                            </a>
                            <form method="POST" action="{{ route('talent.documents.destroy', $document) }}" onsubmit="return confirm('Hapus dokumen ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="rounded p-1 text-muted hover:text-red-600" aria-label="Hapus dokumen"><x-icon name="trash" class="size-4" /></button>
                            </form>
                        </li>
                    @empty
                        <li class="text-center text-sm">Belum ada dokumen.</li>
                    @endforelse
                </ul>
            </div>
        </section>

        <div class="sticky bottom-0 z-10 mt-8 flex justify-end gap-3 border-t border-line bg-white/95 py-4 backdrop-blur">
            <x-button :href="route('talent.index')" variant="outline" class="py-2.5! text-sm">Batal</x-button>
            <x-button type="submit" form="talent-form" variant="dark" class="py-2.5! text-sm">Simpan Perubahan</x-button>
        </div>
    </div>

    <script>
        (() => {
            // Chip keahlian: selalu diturunkan dari isi kolom, jadi yang dikirim ke server tetap teks berkoma.
            const input = document.getElementById('skills');
            const box = document.getElementById('skill-chips');
            const render = () => {
                const skills = input.value.split(',').map((s) => s.trim()).filter(Boolean);
                box.replaceChildren(...skills.map((skill, i) => {
                    const chip = document.createElement('span');
                    chip.className = 'inline-flex items-center gap-1 rounded-full border border-line bg-[#BFE9FD] px-3 py-1 text-xs font-medium text-[#214C5C]';
                    chip.append(skill);
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'rounded-full px-0.5 text-sm leading-none hover:text-red-600';
                    remove.setAttribute('aria-label', 'Hapus keahlian ' + skill);
                    remove.textContent = '×';
                    remove.addEventListener('click', () => {
                        skills.splice(i, 1);
                        input.value = skills.join(', ');
                        render();
                    });
                    chip.append(remove);
                    return chip;
                }));
            };
            input.addEventListener('input', render);
            render();

            // Seret & jatuhkan file ke kotak dokumen, lalu kirim formulir unggah.
            const drop = document.getElementById('doc-drop');
            const file = document.getElementById('doc-file');
            ['dragenter', 'dragover'].forEach((e) => drop.addEventListener(e, (ev) => { ev.preventDefault(); drop.classList.add('bg-primary/5'); }));
            ['dragleave', 'drop'].forEach((e) => drop.addEventListener(e, (ev) => { ev.preventDefault(); drop.classList.remove('bg-primary/5'); }));
            drop.addEventListener('drop', (ev) => {
                if (ev.dataTransfer.files.length) {
                    file.files = ev.dataTransfer.files;
                    file.form.requestSubmit();
                }
            });
        })();
    </script>
</x-layouts.app>
