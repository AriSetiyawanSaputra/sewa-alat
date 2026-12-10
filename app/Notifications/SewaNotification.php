<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class SewaNotification extends Notification
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public readonly string $title,
        public readonly string $message,
        public readonly string $category = 'sistem',
        public readonly ?string $url = null,
        public readonly array $meta = [],
    ) {}

    /**
     * Synchronous database-only channel for cPanel compatibility.
     *
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'category' => $this->category,
            'url' => $this->url,
            'meta' => $this->meta,
        ];
    }
}
