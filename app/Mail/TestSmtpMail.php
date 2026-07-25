<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TestSmtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public $schoolName;

    /**
     * Create a new message instance.
     */
    public function __construct($schoolName)
    {
        $this->schoolName = $schoolName;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'SMTP Connection Test - ' . $this->schoolName,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            htmlString: "
                <h2>SMTP Connection Successful!</h2>
                <p>Hello,</p>
                <p>This is a test email sent from <strong>{$this->schoolName}</strong> to verify the custom SMTP configuration in your School ERP.</p>
                <p>If you are reading this, your SMTP settings are working correctly.</p>
                <br>
                <p>Regards,<br>System Administrator</p>
            ",
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
