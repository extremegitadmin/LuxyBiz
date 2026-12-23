<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Security email: "your password was changed". PLACEHOLDER wording. */
class PasswordChangedNotification extends Notification
{
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('Your LuxyBiz password was changed')
            ->line('Hello ' . $notifiable->name . ', the password of your LuxyBiz account was just changed.')
            ->line('If this was you, nothing more to do. If it was not, use "Forgot password" on the login page right away and contact us.');
    }
}
