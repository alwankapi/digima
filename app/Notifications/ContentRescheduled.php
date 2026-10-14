<?php

namespace App\Notifications;

use App\Models\Content;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

class ContentRescheduled extends Notification
{
    use Queueable;

    public function __construct(
        public Content $content,
        public string $rescheduledBy,
        public ?Carbon $oldDate,
        public Carbon $newDate
    ) {}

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
            'title' => 'Tanggal Publikasi Diubah',
            'message' => sprintf(
                '%s mengubah tanggal publikasi "%s" dari %s ke %s.',
                $this->rescheduledBy,
                $this->content->title,
                $this->oldDate?->format('d/m/Y') ?? '(belum ada)',
                $this->newDate->format('d/m/Y')
            ),
            'type' => 'content_rescheduled',
            'content_id' => $this->content->id,
            'content_code' => $this->content->content_code,
            'old_date' => $this->oldDate?->format('Y-m-d'),
            'new_date' => $this->newDate->format('Y-m-d'),
        ];
    }
}
