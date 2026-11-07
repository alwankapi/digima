<?php

namespace App\Notifications;

use App\Models\Content;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ContentUploaded extends Notification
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
            'description' => 'Konten selesai dipublikasikan',
            'url' => self::contentUrl($notifiable, $this->content->id),
            'type' => 'content_uploaded',
            'content_id' => $this->content->id,
            'content_code' => $this->content->content_code,
            'title' => $this->content->title,
            'campus' => $this->content->campus->name,
            'platform_count' => $this->content->linkUploads()->distinct()->count('platform_id'),
        ];
    }
}
