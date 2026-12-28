<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TalentProfile extends Model
{
    /** Bidang keahlian utama: dipilih di Edit Profil Talent, dipakai sebagai filter Talent Pool. */
    public const EXPERTISE = ['Engineering', 'Data Science', 'Product Design', 'Business Strategy'];

    protected $fillable = ['user_id', 'headline', 'expertise', 'phone', 'linkedin_url', 'bio', 'skills', 'experience', 'is_visible', 'open_to_hire'];

    protected function casts(): array
    {
        return ['is_visible' => 'boolean', 'open_to_hire' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(TalentDocument::class);
    }

    public function skillList(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->skills))));
    }

    /**
     * Pengalaman ditulis bebas; blok yang dipisah baris kosong menjadi satu butir linimasa.
     * Jika sebuah blok punya lebih dari satu baris, baris pertama dipakai sebagai judul.
     *
     * @return list<array{title: ?string, body: string}>
     */
    public function experienceEntries(): array
    {
        $entries = [];

        foreach (preg_split('/\R\s*\R/', trim((string) $this->experience)) as $block) {
            $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', $block))));

            if ($lines === []) {
                continue;
            }

            $entries[] = count($lines) > 1
                ? ['title' => $lines[0], 'body' => implode("\n", array_slice($lines, 1))]
                : ['title' => null, 'body' => $lines[0]];
        }

        return $entries;
    }
}
