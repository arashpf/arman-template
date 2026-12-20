<?php
namespace App\Support\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Generic mail + panel notification (v8) used by NotificationHub so email
 * and in-panel delivery share the same rendered template as SMS.
 */
class GenericNotification extends Notification
{
    /** @param string[] $channels subset of ['mail','database'] */
    public function __construct(
        public string $topic,
        public string $subject,
        public string $body,
        public array $channels = ['mail'],
        public ?string $url = null,
        public ?int $siteId = null,
    ) {}

    public function via(object $notifiable): array
    {
        return array_values(array_intersect($this->channels, ['mail', 'database']));
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject($this->subject);
        foreach (preg_split('/\r?\n/', $this->body) ?: [] as $line) {
            if (trim($line) !== '') $mail->line($line);
        }
        if ($this->url) $mail->action('مشاهده', url($this->url));
        return $mail;
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => $this->topic,
            'title' => mb_substr($this->subject, 0, 190),
            'body' => mb_substr($this->body, 0, 500),
            'url' => $this->url,
            'site_id' => $this->siteId,
            'dedupe_key' => null,
        ];
    }

    public function toArray(object $notifiable): array
    {
        return $this->toDatabase($notifiable);
    }
}
