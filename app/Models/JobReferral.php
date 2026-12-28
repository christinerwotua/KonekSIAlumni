<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobReferral extends Model
{
    public const TYPES = ['Full-time', 'Part-time', 'Internship', 'Contract'];

    public const BENEFITS = ['Asuransi Kesehatan', 'Bekerja Remote / Hybrid', 'Cuti Tahunan Berbayar', 'Tunjangan Peralatan Kerja'];

    protected $fillable = [
        'alumni_id', 'title', 'company', 'location', 'job_type', 'description', 'responsibilities',
        'requirements', 'benefits', 'application_deadline', 'status',
    ];

    protected function casts(): array
    {
        return ['application_deadline' => 'datetime', 'benefits' => 'array'];
    }

    public function alumni(): BelongsTo
    {
        return $this->belongsTo(User::class, 'alumni_id');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class);
    }

    public function isOpen(): bool
    {
        return $this->status === 'open'
            && (! $this->application_deadline || $this->application_deadline->endOfDay()->isFuture());
    }

    public function isNew(): bool
    {
        return $this->created_at && $this->created_at->gt(now()->subDays(3));
    }

    /** Persyaratan ditulis satu per baris, ditampilkan sebagai daftar. */
    public function requirementList(): array
    {
        return $this->lines($this->requirements);
    }

    /** Tanggung jawab utama, juga satu per baris. */
    public function responsibilityList(): array
    {
        return $this->lines($this->responsibilities);
    }

    /** Keuntungan terpilih; nilai di luar daftar baku (data lama/rusak) diabaikan. */
    public function benefitList(): array
    {
        return array_values(array_intersect(self::BENEFITS, (array) $this->benefits));
    }

    private function lines(?string $text): array
    {
        return array_values(array_filter(array_map(
            fn ($line) => trim(ltrim(trim($line), '-•*')),
            preg_split('/\r\n|\r|\n/', (string) $text)
        )));
    }
}
