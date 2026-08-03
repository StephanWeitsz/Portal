<?php

namespace Packages\Events\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Packages\Events\Models\CommunityEvent;

class CommunityEventPublished extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly CommunityEvent $event) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('New HOA event: '.$this->event->title)
            ->line($this->event->starts_at->format('Y-m-d H:i').' at '.($this->event->location ?: 'VRP HOA'))
            ->line($this->event->description ?: 'A new community event is open for RSVP.')
            ->action('View event', route('events.index', ['event' => $this->event->id]));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'event_id' => $this->event->id,
            'title' => $this->event->title,
            'starts_at' => $this->event->starts_at?->toIso8601String(),
            'location' => $this->event->location,
            'type' => 'event_published',
        ];
    }
}
