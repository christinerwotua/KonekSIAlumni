@php
    // Label dengan tanda bintang merah untuk isian wajib, sesuai Figma.
    $req = fn (string $text) => new \Illuminate\Support\HtmlString(e($text).' <span class="text-red-600">*</span>');
    $card = 'rounded-lg border border-[#E1E3E4] bg-white p-6';
    $cardTitle = 'border-b border-[#E1E3E4] pb-3 text-2xl font-semibold text-ink';
    $chosenBenefits = (array) old('benefits', []);
@endphp

<x-layouts.app title="Tambah Job Referral">
    <h1 class="text-3xl font-semibold text-primary-dark md:text-[32px]">Tambah Job Referral</h1>
    <p class="mt-1">Bagikan peluang karier dengan komunitas alumni KonekSI.</p>

    <form method="POST" action="{{ route('jobs.preview') }}" class="mt-8 space-y-6">
        @csrf
        <section class="{{ $card }}">
            <h2 class="{{ $cardTitle }}">Informasi Dasar</h2>
            <div class="mt-5 grid gap-5 md:grid-cols-2">
                <x-input name="company" :label="$req('Nama Perusahaan')" placeholder="Contoh: PT KonekSI Teknologi" required />
                <x-input name="title" :label="$req('Posisi / Jabatan')" placeholder="Contoh: Software Engineer" required />
                <x-input name="location" :label="$req('Lokasi Kerja')" placeholder="Contoh: Jakarta Selatan / Remote" required />
                <x-select name="job_type" :label="$req('Tipe Pekerjaan')" placeholder="Pilih Tipe Pekerjaan"
                    :options="array_combine($types, $types)" required />
            </div>
        </section>

        <section class="{{ $card }}">
            <h2 class="{{ $cardTitle }}">Detail Pekerjaan</h2>
            <div class="mt-5 space-y-5">
                <x-textarea name="description" :label="$req('Deskripsi Pekerjaan')" rows="4"
                    placeholder="Jelaskan gambaran umum tentang peran ini..." required />
                <x-textarea name="responsibilities" label="Tanggung Jawab Utama" rows="4"
                    placeholder="Daftarkan tanggung jawab utama..."
                    hint="Tulis satu tanggung jawab per baris." />
                <x-textarea name="requirements" :label="$req('Kualifikasi / Persyaratan')" rows="4"
                    placeholder="Keterampilan dan pengalaman yang dibutuhkan..."
                    hint="Tulis satu persyaratan per baris supaya tampil sebagai daftar." required />
            </div>
        </section>

        <section class="{{ $card }}">
            <h2 class="{{ $cardTitle }}">Keuntungan &amp; Batas Waktu</h2>
            <div class="mt-5 grid gap-6 md:grid-cols-2">
                <fieldset>
                    <legend class="mb-3 text-sm font-semibold text-ink">Keuntungan Standar (Opsional)</legend>
                    <div class="space-y-3">
                        @foreach ($benefitOptions as $benefit)
                            <label class="flex cursor-pointer items-center gap-3 text-sm text-ink">
                                <input type="checkbox" name="benefits[]" value="{{ $benefit }}" @checked(in_array($benefit, $chosenBenefits, true))
                                    class="size-5 rounded border-line text-primary-dark focus:ring-primary/30">
                                {{ $benefit }}
                            </label>
                        @endforeach
                    </div>
                    @error('benefits')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    @error('benefits.*')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </fieldset>
                <div>
                    <x-input name="application_deadline" type="date" :label="$req('Batas Waktu Lamaran')" :min="now()->toDateString()" required />
                </div>
            </div>
        </section>

        <div class="flex justify-end gap-3 border-t border-[#E1E3E4] pt-6">
            <x-button :href="route('jobs.index')" variant="outline" class="py-2.5! text-sm">Batal</x-button>
            <x-button type="submit" variant="dark" class="py-2.5! text-sm">Publish Lowongan</x-button>
        </div>
    </form>
</x-layouts.app>
