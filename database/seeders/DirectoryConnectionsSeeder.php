<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DirectoryConnectionsSeeder extends Seeder
{
    public function run(): void
    {
        $student = User::where('email', 'mahasiswa1@example.test')
            ->where('role', 'mahasiswa')->firstOrFail();
        $alumniOne = User::where('email', 'alumni1@example.test')
            ->where('role', 'alumni')->firstOrFail();
        $alumniTwo = User::where('email', 'alumni2@example.test')
            ->where('role', 'alumni')->firstOrFail();

        $profiles = [
            [$alumniOne, [
                'graduation_year' => 2020,
                'major' => 'Sistem Informasi',
                'company' => 'PT Contoh Data Nusantara',
                'job_title' => 'Data Analyst',
                'location' => 'Surabaya, ID',
                'industry' => 'Technology',
                'bio' => 'Alumni demo yang bekerja di bidang analisis data.',
            ]],
            [$alumniTwo, [
                'graduation_year' => 2022,
                'major' => 'Sistem Informasi',
                'company' => 'PT Rekacipta Digital Demo',
                'job_title' => 'Product Designer',
                'location' => 'Jakarta, ID',
                'industry' => 'Finance',
                'bio' => 'Alumni demo yang bekerja di bidang desain produk digital.',
            ]],
        ];

        $timestamp = now();

        DB::transaction(function () use ($profiles, $student, $alumniOne, $alumniTwo, $timestamp) {
            foreach ($profiles as [$alumnus, $profile]) {
                DB::table('alumni_profiles')->updateOrInsert(
                    ['user_id' => $alumnus->id],
                    fn (bool $exists) => $profile + ['updated_at' => $timestamp]
                        + ($exists ? [] : ['created_at' => $timestamp]),
                );
            }

            DB::table('connections')->updateOrInsert(
                ['mahasiswa_id' => $student->id, 'alumni_id' => $alumniOne->id],
                fn (bool $exists) => ['status' => 'accepted', 'updated_at' => $timestamp]
                    + ($exists ? [] : ['created_at' => $timestamp]),
            );

            DB::table('connections')->updateOrInsert(
                ['mahasiswa_id' => $student->id, 'alumni_id' => $alumniTwo->id],
                fn (bool $exists) => ['status' => 'pending', 'updated_at' => $timestamp]
                    + ($exists ? [] : ['created_at' => $timestamp]),
            );
        });
    }
}
