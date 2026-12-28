<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MahasiswaProfile extends Model
{
    protected $fillable = ['user_id', 'nim', 'study_program'];

    /**
     * Angkatan masuk, dibaca dari NIM format ITS: 5026 + YY + nomor urut (5026231001 -> 2023).
     * Mengembalikan null jika NIM tidak berformat demikian.
     */
    public static function batchFromNim(?string $nim): ?int
    {
        return preg_match('/^\d{4}(\d{2})\d+$/', (string) $nim, $m) ? 2000 + (int) $m[1] : null;
    }

    public function batchYear(): ?int
    {
        return self::batchFromNim($this->nim);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
