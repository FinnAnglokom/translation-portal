<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\TranslationJob;
use App\Models\User;

class ActivityLogger
{
    public static function log(string $action, string $description, ?TranslationJob $job = null, ?User $user = null): ActivityLog
    {
        $user ??= auth()->user();

        return ActivityLog::create([
            'user_id' => $user?->id,
            'translation_job_id' => $job?->id,
            'action' => $action,
            'description' => $description,
            'ip_address' => request()?->ip(),
        ]);
    }
}
