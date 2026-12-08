{{-- TASK 19 | SD 5.19.2 | Implementasi — Isian tersimpan tampil pada detail yang dapat diakses pengaju atau mentor terkait. --}}
<dl class="mt-6 space-y-4 leading-relaxed text-ink wrap-anywhere">
    <div>
        <dt class="text-sm font-semibold text-muted">Topik</dt>
        <dd class="mt-1 text-lg">{{ $mentoringRequest->topic }}</dd>
    </div>
    <div>
        <dt class="text-sm font-semibold text-muted">Tujuan</dt>
        <dd class="mt-1 whitespace-pre-line">{{ $mentoringRequest->goal }}</dd>
    </div>
    @if ($mentoringRequest->experience !== null)
        <div>
            <dt class="text-sm font-semibold text-muted">Pengalaman &amp; Persiapan</dt>
            <dd class="mt-1 whitespace-pre-line">{{ $mentoringRequest->experience }}</dd>
        </div>
    @endif
    <div>
        <dt class="text-sm font-semibold text-muted">Jadwal usulan</dt>
        <dd class="mt-1 flex items-center gap-2"><x-icon name="calendar" class="size-4" /> {{ $mentoringRequest->proposed_schedule?->translatedFormat('l, d F Y \p\u\k\u\l H:i') }}</dd>
    </div>
    @if ($mentoringRequest->additional_message !== null)
        <div>
            <dt class="text-sm font-semibold text-muted">Pesan Tambahan</dt>
            <dd class="mt-1 whitespace-pre-line">{{ $mentoringRequest->additional_message }}</dd>
        </div>
    @endif
    @if ($mentoringRequest->cv)
        <div>
            <dt class="text-sm font-semibold text-muted">Lampiran</dt>
            <dd class="mt-1"><a href="{{ route('talent.documents.download', $mentoringRequest->cv) }}" class="inline-flex items-center gap-2 font-semibold text-primary-dark hover:underline"><x-icon name="download" class="size-4" /> {{ $mentoringRequest->cv->file_name }}</a></dd>
        </div>
    @endif
</dl>
