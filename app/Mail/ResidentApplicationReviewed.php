<?php

namespace App\Mail;

use App\Models\ResidentApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ResidentApplicationReviewed extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public ResidentApplication $application,
        public bool $approved,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->approved
                ? 'Resident portal registration verified'
                : 'Unable to verify your portal registration',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.resident-applications.reviewed',
        );
    }
}
