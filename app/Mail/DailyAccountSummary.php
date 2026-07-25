<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DailyAccountSummary extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public array $summaryData;

    /**
     * Create a new message instance.
     */
    public function __construct(array $summaryData)
    {
        $this->summaryData = $summaryData;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Daily Accounts Summary for ' . $this->summaryData['school_name'],
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.summaries.daily_account',
        );
    }
}