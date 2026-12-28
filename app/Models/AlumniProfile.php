<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlumniProfile extends Model
{
    /** Pilihan industri tetap, dipakai di Account Settings dan filter Direktori. */
    public const INDUSTRIES = ['Technology', 'Finance', 'Healthcare', 'Education', 'Consulting', 'Other'];

    protected $fillable = ['user_id', 'graduation_year', 'major', 'company', 'job_title', 'location', 'linkedin_url', 'industry', 'bio'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
