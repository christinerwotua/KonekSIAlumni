<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_referrals', function (Blueprint $table) {
            // Nullable: lowongan lama belum punya tipe/tanggung jawab/keuntungan.
            $table->string('job_type', 30)->nullable()->after('location');
            $table->text('responsibilities')->nullable()->after('description');
            $table->json('benefits')->nullable()->after('requirements');
        });
    }

    public function down(): void
    {
        Schema::table('job_referrals', function (Blueprint $table) {
            $table->dropColumn(['job_type', 'responsibilities', 'benefits']);
        });
    }
};
