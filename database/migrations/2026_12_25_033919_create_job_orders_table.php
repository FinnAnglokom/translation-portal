<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('translation_job_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(1);
            $table->string('order_number', 100)->nullable();
            $table->string('order_type', 50)->nullable();
            $table->string('activity', 100)->nullable();
            $table->boolean('check_pretranslated')->default(false);
            $table->json('raw_lines')->nullable();
            $table->unsignedInteger('rev1_lines')->nullable();
            $table->timestamps();

            $table->index('order_number');
        });

        Schema::table('job_files', function (Blueprint $table) {
            $table->foreignId('job_order_id')->nullable()->after('translation_job_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('job_files', function (Blueprint $table) {
            $table->dropConstrainedForeignId('job_order_id');
        });

        Schema::dropIfExists('job_orders');
    }
};
