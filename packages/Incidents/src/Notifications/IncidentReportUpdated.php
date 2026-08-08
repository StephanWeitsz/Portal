<?php

namespace Packages\Incidents\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Packages\Incidents\Models\IncidentReport;

class IncidentReportUpdated extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly IncidentReport $incident,
        public readonly string $message,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Incident updated: '.$this->incident->title)
            ->line($this->message)
            ->action('View incident', route('incidents.index', ['incident' => $this->incident->id]));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'incident_id' => $this->incident->id,
            'reference_number' => $this->incident->reference_number,
            'title' => $this->incident->title,
            'message' => $this->message,
            'state' => $this->incident->state::getMorphClass(),
        ];
    }
}
