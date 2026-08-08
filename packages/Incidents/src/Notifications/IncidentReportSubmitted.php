<?php

namespace Packages\Incidents\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Packages\Incidents\Models\IncidentReport;

class IncidentReportSubmitted extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly IncidentReport $incident) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('New incident report: '.$this->incident->title)
            ->line($this->incident->reporterDisplayName().' recorded a '.$this->incident->categoryLabel().' incident.')
            ->line($this->incident->description)
            ->action('View incident', route('incidents.index', ['incident' => $this->incident->id]));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'incident_id' => $this->incident->id,
            'reference_number' => $this->incident->reference_number,
            'title' => $this->incident->title,
            'category' => $this->incident->category,
            'severity' => $this->incident->severity,
        ];
    }
}
