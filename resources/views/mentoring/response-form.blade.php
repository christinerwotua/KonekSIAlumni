<form method="POST" action="{{ route('mentoring.respond', $mentoringRequest) }}" class="mt-8 space-y-4 border-t border-[#E1E3E4] pt-6">
    @csrf @method('PATCH')
    <x-textarea name="response_message" label="Tanggapan untuk mahasiswa" rows="2" class="rounded-sm!" placeholder="Contoh: Boleh, siapkan CV yang akan dibahas. Kita bertemu lewat Google Meet." />
    <div class="flex flex-wrap gap-3">
        {{-- TASK 20 | SD 5.20.2 | 1 dan 1.1 — Pilih Terima Permintaan atau Tolak untuk mengirim keputusan. --}}
        <x-button type="submit" name="status" value="accepted" variant="dark" class="rounded-sm! py-2.5! text-sm!">Terima Permintaan</x-button>
        <x-button type="submit" name="status" value="rejected" variant="ghost" class="rounded-sm! border-line! py-2.5! text-sm!">Tolak</x-button>
    </div>
</form>
