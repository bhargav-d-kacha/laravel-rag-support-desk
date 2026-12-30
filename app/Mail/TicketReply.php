<?php

namespace App\Mail;

use App\Models\TicketMessage;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class TicketReply extends Mailable
{
    public function __construct(public TicketMessage $message) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Re: {$this->message->ticket->subject} [#{$this->message->ticket_id}]");
    }

    public function content(): Content
    {
        return new Content(text: 'mail.ticket-reply', with: [
            'body' => $this->message->body,
            'agent' => $this->message->user?->name,
            'team' => $this->message->ticket->team->name,
        ]);
    }
}
