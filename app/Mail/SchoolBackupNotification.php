<?php

namespace App\Mail;

use App\Models\School;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SchoolBackupNotification extends Mailable
{
    use Queueable, SerializesModels;

    public School $school;
    public string $downloadUrl;
    // +++ Add a public property for our summary data +++
    public array $summaryData;

    /**
     * Create a new message instance.
     */
    // +++ Update the constructor to accept the summary data +++
    public function __construct(School $school, string $downloadUrl, array $summaryData)
    {
        $this->school = $school;
        $this->downloadUrl = $downloadUrl;
        $this->summaryData = $summaryData; // <-- Store it
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        // +++ Make the subject more descriptive +++
        return new Envelope(
            subject: 'Daily Backup and Financial Summary for ' . $this->school->name,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'emails.backups.school_backup_ready',
        );
    }

    /**
     * Get the attachments for the message.
     */
    public function attachments(): array
    {
        return [];
    }
}