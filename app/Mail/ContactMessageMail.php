<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ContactMessageMail extends Mailable
{
    public function __construct(
        public string $senderName,
        public string $senderEmail,
        public string $body,
        public ?string $subjectLine = null,
        public ?string $blogTitle = null,
    ) {}

    public function envelope(): Envelope
    {
        $where = $this->blogTitle ?: config('app.name');

        return new Envelope(
            // Sent FROM your configured address (so it is not marked as spam),
            // and Reply goes straight to the visitor.
            replyTo: [new Address($this->senderEmail, $this->senderName)],
            subject: '['.$where.'] '.($this->subjectLine ?: 'New message from '.$this->senderName),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.contact-message');
    }
}
