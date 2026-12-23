<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WelcomeUser extends Notification
{
    public function __construct(public string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $broker = config('fortify.passwords') ?? config('auth.defaults.passwords');

        return (new MailMessage)
            ->subject(__('Welcome to :app', ['app' => config('app.name')]))
            ->greeting(__('Welcome, :name!', ['name' => $notifiable->name]))
            ->line(__('An administrator has created an account for you on :app.', ['app' => config('app.name')]))
            ->line(__('To get started, set your own password using the link below. You can then sign in with this email address.'))
            ->action(__('Set password'), route('password.reset', [
                'token' => $this->token,
                'email' => $notifiable->getEmailForPasswordReset(),
                'setup' => 1,
            ]))
            ->line(__('This password setup link will expire in :count minutes.', ['count' => config("auth.passwords.{$broker}.expire")]))
            ->line(__('If the link expires, you can request a new one using the Forgot password option on the sign-in page.'))
            ->line(__('If you were not expecting this account, please contact the portal administrator.'));
    }
}
