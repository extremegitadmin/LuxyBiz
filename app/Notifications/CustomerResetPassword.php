<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** "Set or reset your password" email for website customers. The link opens the website's own password page. */
class CustomerResetPassword extends Notification
{
    public function __construct(private readonly string $token)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('auth') . '?' . http_build_query(['token' => $this->token, 'email' => $notifiable->email]) . '#reset';

        return (new MailMessage)->subject('Set your LuxyBiz password')
            ->line('Use the button below to choose a password for your LuxyBiz account. The link works for 60 minutes.')
            ->action('Choose a password', $url)
            ->line('If you did not ask for this, you can ignore this email.');
    }
}
