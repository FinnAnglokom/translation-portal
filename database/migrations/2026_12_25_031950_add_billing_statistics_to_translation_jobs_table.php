<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('translation_jobs', function (Blueprint $table) {
            $table->string('order_type', 50)->nullable()->after('client_reference');
            $table->string('activity', 100)->nullable()->after('order_type');
            $table->boolean('check_pretranslated')->nullable()->after('activity');
            $table->time('due_time')->nullable()->after('due_on');
            $table->string('due_timezone', 40)->nullable()->after('due_time');
            $table->json('raw_lines')->nullable()->after('instructions');
            $table->unsignedInteger('rev1_lines')->nullable()->after('raw_lines');
        });
    }

    public function down(): void
    {
        Schema::table('translation_jobs', function (Blueprint $table) {
            $table->dropColumn(['order_type', 'activity', 'check_pretranslated', 'due_time', 'due_timezone', 'raw_lines', 'rev1_lines']);
        });
    }
};
