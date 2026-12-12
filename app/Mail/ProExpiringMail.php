<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Carbon;

class ProExpiringMail extends Mailable
{
    public function __construct(public User $user, public Carbon $endsAt, public string $renewUrl) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your '.config('app.name').' Pro plan ends on '.$this->endsAt->format('j M Y'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.pro-expiring');
    }
}
