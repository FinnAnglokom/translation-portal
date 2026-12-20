<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('linguist')->after('email');
            $table->string('language_pairs')->nullable()->after('role');
            $table->boolean('is_active')->default(true)->after('language_pairs');
            $table->timestamp('last_login_at')->nullable()->after('is_active');
            $table->timestamp('privacy_accepted_at')->nullable()->after('last_login_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'language_pairs', 'is_active', 'last_login_at', 'privacy_accepted_at']);
        });
    }
};
