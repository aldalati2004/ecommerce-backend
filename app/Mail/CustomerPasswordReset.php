<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class CustomerPasswordReset extends Mailable
{
    public function __construct(public readonly string $code, public readonly int $minutes) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('customer_auth.reset_subject'));
    }

    public function content(): Content
    {
        return new Content(text: 'mail.customer-password-reset');
    }
}
