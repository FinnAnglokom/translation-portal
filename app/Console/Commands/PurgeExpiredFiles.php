<?php

namespace App\Console\Commands;

use App\Enums\JobStatus;
use App\Models\TranslationJob;
use App\Models\UploadSession;
use App\Support\ActivityLogger;
use App\Support\JobFileStore;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('portal:purge-files')]
#[Description('Delete files of jobs closed longer ago than the retention period, and abandoned uploads')]
class PurgeExpiredFiles extends Command
{
    public function handle(JobFileStore $fileStore): int
    {
        $cutoff = now()->subDays(config('portal.retention_days'));
        $jobs = TranslationJob::query()
            ->where('status', JobStatus::Closed)
            ->whereNull('files_purged_at')
            ->where('closed_at', '<=', $cutoff)
            ->with('files')
            ->get();

        foreach ($jobs as $job) {
            foreach ($job->files->whereNull('purged_at') as $file) {
                $fileStore->delete($file);
            }

            $job->forceFill(['files_purged_at' => now()])->save();
            ActivityLogger::log('files_purged', 'Files deleted under the '.config('portal.retention_days').'-day retention policy', $job);
        }

        $abandoned = UploadSession::where('updated_at', '<=', now()->subDay())->get();
        foreach ($abandoned as $upload) {
            $fileStore->discard($upload);
        }

        $this->info("Purged files of {$jobs->count()} jobs and {$abandoned->count()} abandoned uploads.");

        return self::SUCCESS;
    }
}
