<?php

namespace App\Notifications;

use App\Models\TranslationJob;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * An email about a change to a job, such as a new assignment or a reviewed file.
 */
class JobUpdate extends Notification
{
    use Queueable;

    /**
     * @param  list<string>  $lines
     */
    public function __construct(
        public TranslationJob $job,
        public string $event,
        public string $subject,
        public array $lines,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject($this->subject.': '.$this->job->title)
            ->greeting('Hello '.$notifiable->name.',');

        foreach ($this->lines as $line) {
            $message->line($line);
        }

        return $message
            ->line('Job: '.$this->job->title.' ('.$this->job->languagePair().')')
            ->action('Open the job', route('jobs.show', $this->job));
    }
}
