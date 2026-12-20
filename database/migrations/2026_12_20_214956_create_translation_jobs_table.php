<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('translation_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('client_reference')->nullable();
            $table->string('source_language', 20);
            $table->string('target_language', 20);
            $table->date('due_on')->nullable();
            $table->text('instructions')->nullable();
            $table->string('status')->default('unassigned')->index();
            $table->foreignId('project_manager_id')->constrained('users');
            $table->foreignId('linguist_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('files_purged_at')->nullable();
            $table->timestamp('due_reminder_sent_at')->nullable();
            $table->timestamp('overdue_notice_sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('translation_jobs');
    }
};
