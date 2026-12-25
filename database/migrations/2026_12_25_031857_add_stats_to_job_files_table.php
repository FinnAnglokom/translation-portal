<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_files', function (Blueprint $table) {
            $table->json('stats')->nullable()->after('size');
        });
    }

    public function down(): void
    {
        Schema::table('job_files', function (Blueprint $table) {
            $table->dropColumn('stats');
        });
    }
};
