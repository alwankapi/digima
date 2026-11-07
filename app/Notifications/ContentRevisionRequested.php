<?php

namespace App\Notifications;

use App\Models\Content;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ContentRevisionRequested extends Notification
{
    use HasContentNotificationUrl, Queueable;

    public function __construct(public Content $content, public string $plannerName, public string $revisionNotes) {}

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
            'description' => 'Revisi diminta oleh '.$this->plannerName.': '.$this->revisionNotes,
            'url' => self::contentUrl($notifiable, $this->content->id),
            'type' => 'content_revision_requested',
            'content_id' => $this->content->id,
            'content_code' => $this->content->content_code,
            'title' => $this->content->title,
            'planner_name' => $this->plannerName,
            'revision_notes' => $this->revisionNotes,
        ];
    }
}
