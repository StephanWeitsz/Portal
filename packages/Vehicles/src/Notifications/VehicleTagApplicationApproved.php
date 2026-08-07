<?php

namespace Packages\Vehicles\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Storage;
use Packages\Vehicles\Models\VehicleTagApplication;

class VehicleTagApplicationApproved extends Notification
{
    use Queueable;

    public function __construct(private readonly VehicleTagApplication $application) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('Vehicle tag application approved')
            ->greeting('Hello '.$notifiable->name)
            ->line('Your vehicle tag application for '.$this->application->plate_number.' has been approved.')
            ->line('Please take the attached approval document to the managing agent so they can issue the tag and receipt the fee.');

        if ($this->application->hasConfirmation()) {
            $mail->attach(
                Storage::disk($this->application->confirmation_disk)->path($this->application->confirmation_path),
                [
                    'as' => 'vehicle-tag-approval-'.$this->application->id.'.pdf',
                    'mime' => 'application/pdf',
                ],
            );
        }

        return $mail;
    }
}
