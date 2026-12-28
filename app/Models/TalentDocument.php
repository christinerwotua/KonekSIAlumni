<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class TalentDocument extends Model
{
    public const TYPES = ['cv' => 'Curriculum Vitae', 'portofolio' => 'Portofolio', 'sertifikat' => 'Sertifikat'];

    public const MENTORING_DIRECTORY = 'talent-documents/mentoring';

    protected $fillable = ['talent_profile_id', 'type', 'file_name', 'file_path'];

    public function talentProfile(): BelongsTo
    {
        return $this->belongsTo(TalentProfile::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? ucfirst($this->type);
    }

    /** Keterangan seperti "PDF • 2.4 MB"; ukuran dilewati jika file tidak ada di penyimpanan. */
    public function metaLabel(): string
    {
        return implode(' • ', array_filter([
            strtoupper(pathinfo($this->file_name, PATHINFO_EXTENSION)) ?: null,
            $this->sizeLabel(),
        ]));
    }

    /** Ukuran file seperti "2.4 MB"; null jika file tidak ada di penyimpanan. */
    public function sizeLabel(): ?string
    {
        if (! Storage::disk('local')->exists($this->file_path)) {
            return null;
        }

        $bytes = Storage::disk('local')->size($this->file_path);

        return $bytes >= 1024 * 1024
            ? number_format($bytes / 1024 / 1024, 1).' MB'
            : max(1, (int) round($bytes / 1024)).' KB';
    }

    public function isMentoringAttachment(): bool
    {
        return str_starts_with($this->file_path, self::MENTORING_DIRECTORY.'/');
    }
}
