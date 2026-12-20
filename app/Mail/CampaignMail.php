<?php
namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

/**
 * One campaign/automation email. The body is plain text written by the admin
 * (variables already substituted + escaped by the sender); the Blade view
 * renders it RTL and always appends the unsubscribe footer.
 */
class CampaignMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $subjectLine,
        public string $bodyText,
        public ?string $unsubscribeUrl = null,
        public ?string $siteName = null,
        public ?string $bodyHtml = null,
        public ?string $openPixelUrl = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function headers(): Headers
    {
        $headers = [];
        if ($this->unsubscribeUrl) {
            $headers['List-Unsubscribe'] = '<'.$this->unsubscribeUrl.'>';
            $headers['List-Unsubscribe-Post'] = 'List-Unsubscribe=One-Click';
        }
        return new Headers(text: $headers);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.campaign', text: 'mail.campaign-text');
    }
}
