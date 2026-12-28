<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alumni_profiles', function (Blueprint $table) {
            $table->string('major')->nullable()->after('graduation_year');
            $table->string('location')->nullable()->after('job_title');
            $table->string('industry', 100)->nullable()->after('location');
        });
    }

    public function down(): void
    {
        Schema::table('alumni_profiles', function (Blueprint $table) {
            $table->dropColumn(['major', 'location', 'industry']);
        });
    }
};
