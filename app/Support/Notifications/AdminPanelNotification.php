<?php
namespace App\Support\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Database notification shown inside the admin panel (v6).
 * Data contract: type, title, body, url (internal path only), site_id,
 * dedupe_key (one notification per item per user).
 */
class AdminPanelNotification extends Notification
{
    public function __construct(
        public string $type,
        public string $title,
        public string $body,
        public ?string $url = null,
        public ?int $siteId = null,
        public ?string $dedupeKey = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => $this->type,
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
            'site_id' => $this->siteId,
            'dedupe_key' => $this->dedupeKey,
        ];
    }

    public function toArray(object $notifiable): array
    {
        return $this->toDatabase($notifiable);
    }
}
