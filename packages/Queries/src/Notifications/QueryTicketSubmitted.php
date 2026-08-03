<?php

namespace Packages\Queries\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Packages\Queries\Models\QueryTicket;

class QueryTicketSubmitted extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly QueryTicket $ticket) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('New resident query: '.$this->ticket->subject)
            ->line($this->ticket->resident->name.' submitted a '.$this->ticket->categoryLabel().' ticket.')
            ->line($this->ticket->description)
            ->action('View ticket', route('queries.index', ['ticket' => $this->ticket->id]));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'ticket_id' => $this->ticket->id,
            'subject' => $this->ticket->subject,
            'category' => $this->ticket->category,
            'resident_id' => $this->ticket->resident_id,
        ];
    }
}
