<?php

namespace App\Mail;

use App\Domain\Obligations\Obligation;
use App\Models\Business;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ObligationReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  list<array{obligation: Obligation, days: int}>  $items
     */
    public function __construct(
        public Business $business,
        public array $items,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('Lembrete de prazo do MEI - Dia 20'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.obligation-reminder',
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
