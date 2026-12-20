<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountInvitation extends Notification
{
    use Queueable;

    public function __construct(public string $token) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('password.reset', ['token' => $this->token, 'email' => $notifiable->email]);

        return (new MailMessage)
            ->subject('Your Majenta review portal account')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('An account has been created for you on the Majenta review portal, where you will receive files to review.')
            ->action('Set your password', $url)
            ->line('This link expires in 3 days. If it has expired, use "Forgot password" on the sign-in page.');
    }
}
