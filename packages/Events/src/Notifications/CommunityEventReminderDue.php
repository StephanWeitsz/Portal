<?php

namespace Packages\Events\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Packages\Events\Models\CommunityEvent;

class CommunityEventReminderDue extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly CommunityEvent $event,
        public readonly int $minutesBefore,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Reminder: '.$this->event->title)
            ->line('This event starts on '.$this->event->starts_at->format('Y-m-d H:i').'.')
            ->line($this->event->location ? 'Location: '.$this->event->location : 'Location details will be shared by the committee.')
            ->action('View event', route('events.index', ['event' => $this->event->id]));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'event_id' => $this->event->id,
            'title' => $this->event->title,
            'minutes_before' => $this->minutesBefore,
            'starts_at' => $this->event->starts_at?->toIso8601String(),
            'type' => 'event_reminder_due',
        ];
    }
}
