<?php

namespace Packages\Queries\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Packages\Queries\Models\QueryTicket;

class QueryTicketUpdated extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly QueryTicket $ticket,
        public readonly string $message,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Query updated: '.$this->ticket->subject)
            ->line($this->message)
            ->action('View ticket', route('queries.index', ['ticket' => $this->ticket->id]));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'ticket_id' => $this->ticket->id,
            'subject' => $this->ticket->subject,
            'message' => $this->message,
            'state' => $this->ticket->state::getMorphClass(),
        ];
    }
}
