<?php

namespace Packages\Events\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Packages\Events\Models\CommunityEventRsvp;

class CommunityEventRsvpConfirmed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly CommunityEventRsvp $rsvp) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('RSVP confirmed: '.$this->rsvp->event->title)
            ->line('Your RSVP for '.$this->rsvp->party_size.' attendee(s) is confirmed.')
            ->line($this->rsvp->event->starts_at->format('Y-m-d H:i').' at '.($this->rsvp->event->location ?: 'VRP HOA'))
            ->action('View event', route('events.index', ['event' => $this->rsvp->event->id]));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'event_id' => $this->rsvp->community_event_id,
            'rsvp_id' => $this->rsvp->id,
            'title' => $this->rsvp->event->title,
            'party_size' => $this->rsvp->party_size,
            'type' => 'event_rsvp_confirmed',
        ];
    }
}
