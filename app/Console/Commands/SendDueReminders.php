<?php

namespace App\Console\Commands;

use App\Enums\JobStatus;
use App\Models\TranslationJob;
use App\Notifications\JobUpdate;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('portal:due-reminders')]
#[Description('Email linguists about jobs due tomorrow, and linguists and project managers about overdue jobs')]
class SendDueReminders extends Command
{
    public function handle(): int
    {
        $active = [JobStatus::Assigned, JobStatus::InReview];

        $dueTomorrow = TranslationJob::query()
            ->whereIn('status', $active)
            ->whereDate('due_on', now()->addDay()->toDateString())
            ->whereNull('due_reminder_sent_at')
            ->with('linguist')
            ->get();

        foreach ($dueTomorrow as $job) {
            $job->linguist?->notify(new JobUpdate($job, 'due_tomorrow', 'Due tomorrow', [
                'A reminder that this job is due tomorrow, '.$job->due_on->format('j M Y').'.',
            ]));
            $job->forceFill(['due_reminder_sent_at' => now()])->save();
        }

        $overdue = TranslationJob::query()
            ->whereIn('status', $active)
            ->whereDate('due_on', '<', now()->toDateString())
            ->whereNull('overdue_notice_sent_at')
            ->with(['linguist', 'projectManager'])
            ->get();

        foreach ($overdue as $job) {
            $lines = ['This job was due on '.$job->due_on->format('j M Y').' and the reviewed file has not arrived yet.'];
            $job->linguist?->notify(new JobUpdate($job, 'overdue', 'Overdue', $lines));
            $job->projectManager->notify(new JobUpdate($job, 'overdue', 'Overdue', $lines));
            $job->forceFill(['overdue_notice_sent_at' => now()])->save();
        }

        $this->info("Sent {$dueTomorrow->count()} due reminders and {$overdue->count()} overdue notices.");

        return self::SUCCESS;
    }
}
