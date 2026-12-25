<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Order details now live on job_orders, so a job can hold several orders.
 * Existing jobs keep their details as their first order.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('translation_jobs')->orderBy('id')->each(function (object $job): void {
            DB::table('job_orders')->insert([
                'translation_job_id' => $job->id,
                'position' => 1,
                'order_number' => $job->client_reference,
                'order_type' => $job->order_type,
                'activity' => $job->activity,
                'check_pretranslated' => (bool) $job->check_pretranslated,
                'raw_lines' => $job->raw_lines,
                'rev1_lines' => $job->rev1_lines,
                'created_at' => $job->created_at,
                'updated_at' => now(),
            ]);
        });

        Schema::table('translation_jobs', function (Blueprint $table) {
            $table->dropColumn(['order_type', 'activity', 'check_pretranslated', 'raw_lines', 'rev1_lines']);
        });
    }

    public function down(): void
    {
        Schema::table('translation_jobs', function (Blueprint $table) {
            $table->string('order_type', 50)->nullable()->after('client_reference');
            $table->string('activity', 100)->nullable()->after('order_type');
            $table->boolean('check_pretranslated')->nullable()->after('activity');
            $table->json('raw_lines')->nullable()->after('instructions');
            $table->unsignedInteger('rev1_lines')->nullable()->after('raw_lines');
        });

        DB::table('job_orders')->where('position', 1)->orderBy('id')->each(function (object $order): void {
            DB::table('translation_jobs')->where('id', $order->translation_job_id)->update([
                'order_type' => $order->order_type,
                'activity' => $order->activity,
                'check_pretranslated' => $order->check_pretranslated,
                'raw_lines' => $order->raw_lines,
                'rev1_lines' => $order->rev1_lines,
            ]);
        });

        DB::table('job_orders')->delete();
    }
};
