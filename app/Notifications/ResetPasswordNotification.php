<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    public function __construct(#[\SensitiveParameter] private readonly string $token)
    {
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        $expire = (int) config('auth.passwords.users.expire', 60);

        return (new MailMessage)
            ->subject(__('messages.reset_email_subject'))
            ->greeting(__('messages.reset_email_greeting', ['name' => $notifiable->name]))
            ->line(__('messages.reset_email_help'))
            ->action(__('messages.reset_email_action'), $url)
            ->line(__('messages.reset_email_expiry', ['count' => $expire]))
            ->line(__('messages.reset_email_ignore'))
            ->salutation(__('messages.reset_email_salutation', ['name' => config('app.name')]));
    }
}
