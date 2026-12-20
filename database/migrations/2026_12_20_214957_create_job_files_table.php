<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('translation_job_id')->constrained()->cascadeOnDelete();
            $table->string('kind');
            $table->unsignedInteger('version')->default(1);
            $table->string('original_name');
            $table->string('disk');
            $table->string('path');
            $table->unsignedBigInteger('size');
            $table->text('note')->nullable();
            $table->foreignId('uploaded_by')->constrained('users');
            $table->timestamp('purged_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_files');
    }
};
