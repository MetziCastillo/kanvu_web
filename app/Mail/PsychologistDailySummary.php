<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PsychologistDailySummary extends Mailable
{
    use Queueable, SerializesModels;

    public $psychologist;
    public $appointments;


    /**
     * Create a new message instance.
     */
    public function __construct($psychologist, $appointments)
    {
        $this->psychologist = $psychologist;
        $this->appointments = $appointments;
    }
    public function build()
    {
        return $this->subject('Tu agenda de mañana - Kanvu')
            ->view('emails.psychologist-daily-summary');
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Psychologist Daily Summary',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'view.name',
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
