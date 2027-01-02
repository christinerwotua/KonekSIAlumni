<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\DB;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    public const ROLE_MAHASISWA = 'mahasiswa';
    public const ROLE_ALUMNI = 'alumni';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'profile_photo',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // ---------- Peran ----------

    public function isMahasiswa(): bool
    {
        return $this->role === self::ROLE_MAHASISWA;
    }

    public function isAlumni(): bool
    {
        return $this->role === self::ROLE_ALUMNI;
    }

    // ---------- Registrasi ----------

    // Christine Rotua Deborah Hutabarat
    // UC 5.21 - Registrasi Akun Alumni
    // SD 5.21.2

    // 4.1.1. buatAkun() - Menyimpan data akun alumni
    public static function buatAkun(array $data): self
    {
        return DB::transaction(function () use ($data) {
            $user = self::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => self::ROLE_ALUMNI,
            ]);

            $user->alumniProfile()->create([
                'graduation_year' => $data['graduation_year'],
            ]);

            return $user;
        });
    }

    // ---------- Login Alumni ----------

    // Christine Rotua Deborah Hutabarat
    // UC 5.22 - Login Alumni
    // SD 5.22.2

    // 4.1.1. findByEmail() - Mencari data akun berdasarkan email
    public static function findByEmail(string $email): ?self
    {
        return self::where('email', $email)->first();
    }

    // ---------- Profil ----------

    public function mahasiswaProfile(): HasOne
    {
        return $this->hasOne(MahasiswaProfile::class);
    }

    public function alumniProfile(): HasOne
    {
        return $this->hasOne(AlumniProfile::class);
    }

    public function talentProfile(): HasOne
    {
        return $this->hasOne(TalentProfile::class);
    }

    public function mentorProfile(): HasOne
    {
        return $this->hasOne(MentorProfile::class, 'alumni_id');
    }

    // ---------- Account Setting Alumni ----------

    // Christine Rotua Deborah Hutabarat
    // UC 5.23 - Account Setting Alumni
    // SD 5.23.2

    // 4.1.1. updateDataAkun() - Memperbarui data akun alumni
    public function updateDataAkun(array $data): void
    {
        $this->fill([
            'name' => $data['name'],
            'email' => $data['email'],
        ])->save();

        $this->alumniProfile()->updateOrCreate([], [
            'graduation_year' => $data['graduation_year'] ?? null,
            'major' => $data['major'] ?? null,
            'company' => $data['company'] ?? null,
            'job_title' => $data['job_title'] ?? null,
            'location' => $data['location'] ?? null,
            'linkedin_url' => $data['linkedin_url'] ?? null,
            'industry' => $data['industry'] ?? null,
            'bio' => $data['bio'] ?? null,
        ]);
    }

    // ---------- Account Setting Mahasiswa ----------

    // Muhammad Ziyaad Syafiq
    // UC 5.3 - Mengelola Account Settings Mahasiswa
    // SD 5.3.2

    // Memperbarui data akun dan profil mahasiswa
    public function updateDataMahasiswa(array $data): void
    {
        DB::transaction(function () use ($data) {

            // Memperbarui data akun mahasiswa
            $this->fill([
                'name' => $data['name'],
                'email' => $data['email'],
            ])->save();

            // Memperbarui data profil mahasiswa
            $this->mahasiswaProfile()->updateOrCreate([], [
                'nim' => $data['nim'],
                'study_program' => $data['study_program'],
            ]);
        });
    }

    // ---------- Job Referral ----------

    // Christine Rotua Deborah Hutabarat
    // UC 5.24 - Melihat Profil Pemberi Job Referral
    // SD 5.24.2

    // 3.1.1. ambilDataAlumni() - Mengambil data profil alumni
    // 3.1.2. detailProfilAlumni - Mengembalikan data kepada controller
    public function ambilDataAlumni(): self
    {
        return $this->load([
            'alumniProfile',
            'mentorProfile',
            'jobReferrals' => fn ($q) => $q->latest()->take(5),
        ]);
    }

    public function jobReferrals(): HasMany
    {
        return $this->hasMany(JobReferral::class, 'alumni_id');
    }

    public function jobApplications(): HasMany
    {
        return $this->hasMany(JobApplication::class, 'mahasiswa_id');
    }

    // ---------- Koneksi & Mentoring ----------

    public function sentConnections(): HasMany
    {
        return $this->hasMany(Connection::class, 'mahasiswa_id');
    }

    public function receivedConnections(): HasMany
    {
        return $this->hasMany(Connection::class, 'alumni_id');
    }

    public function mentoringRequests(): HasMany
    {
        return $this->hasMany(MentoringRequest::class, 'mahasiswa_id');
    }

    // ---------- Notifikasi ----------

    // Sengaja tidak memakai trait Notifiable bawaan Laravel,
    // karena tabel "notifications" milik tim punya struktur sendiri.

    public function inbox(): HasMany
    {
        return $this->hasMany(UserNotification::class)->latest();
    }

    // ---------- Tampilan ----------

    public function initials(): string
    {
        return collect(explode(' ', trim($this->name)))
            ->filter()
            ->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');
    }

    public function headline(): ?string
    {
        if ($this->isAlumni()) {
            $p = $this->alumniProfile;

            return $p
                ? trim(
                    collect([$p->job_title, $p->company])
                        ->filter()
                        ->implode(' at '),
                    ' '
                ) ?: null
                : null;
        }

        return $this->talentProfile?->headline
            ?? $this->mahasiswaProfile?->study_program;
    }

    public function photoUrl(): ?string
    {
        return $this->profile_photo
            ? route('photos.show', $this)
            : null;
    }
}
