<?php

namespace App\Notifications;

use App\Models\Content;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ContentSubmittedForReview extends Notification
{
    use Queueable;

    public function __construct(public Content $content, public string $editorName) {}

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
            'type' => 'content_submitted_for_review',
            'content_id' => $this->content->id,
            'content_code' => $this->content->content_code,
            'title' => $this->content->title,
            'editor_name' => $this->editorName,
        ];
    }
}
