@php
    $card = 'rounded-lg border border-line bg-white p-6';
    $cardTitle = 'flex items-center gap-2 border-b border-line pb-3 text-2xl font-semibold text-ink [&>svg]:text-primary-dark';
    $documents = $user->isMahasiswa() ? ($user->talentProfile?->documents->sortByDesc('created_at') ?? collect()) : collect();
    $mentor = $user->isAlumni() ? $user->mentorProfile : null;
@endphp

<x-layouts.app title="Account Settings">
    <div class="mx-auto max-w-[672px] space-y-6">
        <div>
            <h1 class="text-3xl font-bold text-ink md:text-[40px]">Account Settings</h1>
            <p class="mt-1">Manage your profile information and professional assets.</p>
        </div>

        <form method="POST" id="account-form" action="{{ route('account.update') }}" enctype="multipart/form-data" class="{{ $card }}">
            @csrf @method('PUT')
            <h2 class="{{ $cardTitle }}"><x-icon name="user" /> Basic Information</h2>

            <div class="mt-5 flex items-center gap-4">
                <x-avatar :user="$user" size="size-20" text="text-2xl" />
                <div class="flex-1">
                    <x-input name="photo" type="file" label="Foto profil" accept="image/*" class="file:mr-3 file:rounded file:border-0 file:bg-primary/10 file:px-3 file:py-1 file:text-primary-dark" hint="JPG/PNG, maksimal 2MB." />
                </div>
            </div>

            <div class="mt-5 grid gap-5 md:grid-cols-2">
                <div class="md:col-span-2"><x-input name="name" label="Full Name" :value="$user->name" placeholder="Enter your name" required /></div>
                <div class="md:col-span-2"><x-input name="email" type="email" label="Email" :value="$user->email" required /></div>

                @if ($user->isAlumni())
                    <x-select
                        name="graduation_year"
                        label="Graduation Year"
                        placeholder="Year"
                        :selected="$user->alumniProfile?->graduation_year"
                        :options="$graduationYears"
                    />
                    <x-input name="major" label="Major / Faculty" :value="$user->alumniProfile?->major" placeholder="Enter your Major / Faculty" />
                    <x-input name="company" label="Perusahaan" :value="$user->alumniProfile?->company" placeholder="Tempat bekerja saat ini" />
                    <x-input name="job_title" label="Jabatan" :value="$user->alumniProfile?->job_title" placeholder="Contoh: Data Analyst" />
                    <x-select name="industry" label="Industri" placeholder="Pilih industri" :selected="$user->alumniProfile?->industry" :options="$industries" />
                    <x-input name="location" label="Lokasi" :value="$user->alumniProfile?->location" placeholder="Kota, Negara (contoh: Surabaya, ID)" />
                    <div class="md:col-span-2"><x-input name="linkedin_url" type="url" label="LinkedIn (opsional)" icon="link" :value="$user->alumniProfile?->linkedin_url" placeholder="https://linkedin.com/in/nama-anda" /></div>
                    <div class="md:col-span-2"><x-textarea name="bio" label="Tentang saya" rows="4" :value="$user->alumniProfile?->bio" placeholder="Ceritakan pengalaman dan minat Anda" /></div>
                @else
                    <x-input name="nim" label="NIM" :value="$user->mahasiswaProfile?->nim" required />
                    <x-input name="study_program" label="Program Studi" :value="$user->mahasiswaProfile?->study_program" required />
                @endif
            </div>

            <div class="mt-6 flex justify-end">
                <x-button type="submit" variant="dark" class="py-2.5! text-sm">Save Changes</x-button>
            </div>
        </form>

        @if ($user->isMahasiswa())
            {{-- Aset profesional: dokumen milik profil talent. Unggah langsung terkirim saat file dipilih/dijatuhkan. --}}
            <section class="{{ $card }}">
                <h2 class="{{ $cardTitle }}"><x-icon name="document" /> Professional Assets</h2>
                <p class="mt-4 text-base">Upload your latest CV or Resume to make it available for Talent Pool searches and Mentorship applications.</p>

                <div id="doc-drop" class="mt-4 rounded-lg border-2 border-dashed border-line p-6 text-center transition">
                    <form method="POST" action="{{ route('talent.documents.store') }}" enctype="multipart/form-data" id="doc-form">
                        @csrf
                        <label class="block cursor-pointer rounded-lg focus-within:ring-2 focus-within:ring-primary/40">
                            <span class="mx-auto flex size-14 items-center justify-center rounded-full bg-[#C5E3EE] text-primary-dark"><x-icon name="cloud-upload" class="size-7" /></span>
                            <span class="mt-4 block text-lg font-semibold text-ink">Click or drag file to this area to upload</span>
                            <span class="mt-2 block text-sm">Pilih satu file berformat PDF, DOC, atau DOCX. Jangan unggah data perusahaan atau berkas yang dilarang.</span>
                            <span class="mt-3 block text-xs">PDF, DOC, DOCX up to 10MB</span>
                            <input type="file" name="file" id="doc-file" accept=".pdf,.doc,.docx" class="sr-only" aria-label="File dokumen" onchange="this.form.requestSubmit()">
                        </label>
                        <div class="mx-auto mt-4 max-w-xs text-left">
                            <x-select name="type" label="Jenis dokumen" :options="\App\Models\TalentDocument::TYPES" selected="cv" />
                        </div>
                        @error('file')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                    </form>
                </div>

                <ul class="mt-5 space-y-3">
                    @forelse ($documents as $document)
                        <li class="flex items-center gap-3 rounded-lg border border-line bg-white px-3 py-3">
                            <span class="shrink-0 rounded-lg bg-[#FFDAD6] p-2 text-red-700"><x-icon name="document" /></span>
                            <a href="{{ route('talent.documents.download', $document) }}" class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-bold text-ink">{{ $document->file_name }}</span>
                                <span class="block text-xs">{{ collect([$document->sizeLabel(), 'Diunggah '.$document->created_at?->diffForHumans()])->filter()->implode(' • ') }}</span>
                            </a>
                            <form method="POST" action="{{ route('talent.documents.destroy', $document) }}" onsubmit="return confirm('Hapus dokumen ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="rounded p-1 text-red-700 hover:bg-red-50" aria-label="Hapus dokumen"><x-icon name="trash" class="size-5" /></button>
                            </form>
                        </li>
                    @empty
                        <li class="text-sm">Belum ada dokumen.</li>
                    @endforelse
                </ul>
            </section>
        @endif

        @if ($user->isAlumni())
            <section class="{{ $card }}">
                <h2 class="{{ $cardTitle }}"><x-icon name="users" /> Mentorship Preferences</h2>
                @if ($mentor)
                    {{-- Kotak ini milik formulir akun di atas (atribut form) dan disimpan bersama "Save Changes". --}}
                    <input type="hidden" name="mentorship_present" value="1" form="account-form">
                    <label class="mt-5 flex cursor-pointer items-center gap-3 text-ink">
                        <input type="checkbox" name="mentor_available" value="1" form="account-form" @checked($mentor->is_available)
                            class="size-5 rounded border-line text-primary-dark focus:ring-primary/30">
                        Available to be a Mentor
                    </label>
                    <p class="mt-3 text-sm">Pilih "Save Changes" di atas untuk menyimpan. <a href="{{ route('mentor-profile.edit') }}" class="font-semibold text-primary-dark hover:underline">Edit profil mentor</a></p>
                @else
                    <p class="mt-5 text-base">Anda belum menjadi mentor. <a href="{{ route('mentor-profile.edit') }}" class="font-semibold text-primary-dark hover:underline">Daftar menjadi mentor</a></p>
                @endif
            </section>
        @endif

        <form method="POST" action="{{ route('account.password') }}" class="{{ $card }}">
            @csrf @method('PUT')
            <h2 class="{{ $cardTitle }}"><x-icon name="lock" /> Ganti Password</h2>
            <div class="mt-4 space-y-4">
                <x-input name="current_password" type="password" label="Password saat ini" autocomplete="current-password" required />
                <x-input name="password" type="password" label="Password baru" autocomplete="new-password" required />
                <x-input name="password_confirmation" type="password" label="Ulangi password baru" autocomplete="new-password" required />
            </div>
            <x-button type="submit" variant="outline" class="mt-5 w-full py-2.5! text-sm">Ganti Password</x-button>
        </form>

        <section class="{{ $card }}">
            <h2 class="{{ $cardTitle }}"><x-icon name="link" /> Pintasan</h2>
            <ul class="mt-4 space-y-3 text-sm font-semibold text-primary-dark">
                @if ($user->isAlumni())
                    <li><a href="{{ route('mentor-profile.edit') }}" class="hover:underline">{{ $user->mentorProfile ? 'Edit profil mentor' : 'Daftar menjadi mentor' }}</a></li>
                    <li><a href="{{ route('jobs.index', ['mine' => 1]) }}" class="hover:underline">Lowongan yang saya posting</a></li>
                    <li><a href="{{ route('alumni.show', $user) }}" class="hover:underline">Lihat profil publik saya</a></li>
                @else
                    <li><a href="{{ route('talent.edit') }}" class="hover:underline">Edit profil talent</a></li>
                    <li><a href="{{ route('connections.index') }}" class="hover:underline">Koneksi saya</a></li>
                @endif
            </ul>
        </section>

        <form method="POST" action="{{ route('logout') }}" class="pt-4 text-center">
            @csrf
            <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#BA1A1A] px-8 py-3 text-sm font-semibold text-white hover:bg-[#9A1414]">
                <x-icon name="logout" class="size-4" /> Keluar
            </button>
        </form>
    </div>

    @if ($user->isMahasiswa())
        <script>
            // Seret & jatuhkan file ke kotak unggah, lalu kirim formulir unggah.
            (() => {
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
    @endif
</x-layouts.app>
