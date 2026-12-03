<?php

namespace Lettermint\Laravel\Tests\Support\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

class DocumentSigned extends Mailable
{
    public function __construct(public ?string $idempotencyKey = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(from: 'from@example.com', subject: 'Your document');
    }

    public function content(): Content
    {
        return new Content(htmlString: '<p>Your document is attached.</p>');
    }

    public function headers(): Headers
    {
        return new Headers(text: $this->idempotencyKey === null ? [] : ['Idempotency-Key' => $this->idempotencyKey]);
    }
}
