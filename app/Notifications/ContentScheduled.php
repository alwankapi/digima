<?php

namespace App\Notifications;

use App\Models\Content;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ContentScheduled extends Notification
{
    use HasContentNotificationUrl, Queueable;

    public function __construct(public Content $content) {}

    /**
     * @return array<int, string>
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
            'description' => 'Konten dijadwalkan untuk '.($this->content->publication_date ? $this->content->publication_date->format('d/m/Y H:i').' WIB' : '—'),
            'url' => self::contentUrl($notifiable, $this->content->id),
            'type' => 'content_scheduled',
            'content_id' => $this->content->id,
            'content_code' => $this->content->content_code,
            'title' => $this->content->title,
            'publication_date' => $this->content->publication_date?->format('Y-m-d H:i'),
            'campus' => $this->content->campus->name,
        ];
    }
}
