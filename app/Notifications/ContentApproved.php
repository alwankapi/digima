<?php

namespace App\Notifications;

use App\Models\Content;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ContentApproved extends Notification
{
    use HasContentNotificationUrl, Queueable;

    public function __construct(public Content $content, public string $plannerName) {}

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
            'description' => 'Status diubah ke Approved oleh '.$this->plannerName,
            'url' => self::contentUrl($notifiable, $this->content->id),
            'type' => 'content_approved',
            'content_id' => $this->content->id,
            'content_code' => $this->content->content_code,
            'title' => $this->content->title,
            'planner_name' => $this->plannerName,
        ];
    }
}
