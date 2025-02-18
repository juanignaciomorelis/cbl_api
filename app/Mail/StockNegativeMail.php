<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StockNegativeMail extends Mailable
{
    use Queueable, SerializesModels;

    public array $failingConcepts;

    public ?string $socialReason;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(array $failingConcepts, ?string $socialReason)
    {
        $this->failingConcepts = $failingConcepts;
        $this->socialReason = $socialReason;
    }

    /**
     * Get the message envelope.
     *
     * @return \Illuminate\Mail\Mailables\Envelope
     */
    public function envelope()
    {
        return new Envelope(
            subject: 'Stock Negative Mail',
        );
    }

    /**
     * Get the message content definition.
     *
     * @return \Illuminate\Mail\Mailables\Content
     */
    public function content()
    {
        return new Content(
            view: 'emails.stock_negative',
            with: [
                'failingConcepts' => $this->failingConcepts,
                'socialReason' => $this->socialReason,
            ]
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array
     */
    public function attachments()
    {
        return [];
    }
}
