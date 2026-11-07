<?php

namespace App\View\Components;

use App\Models\User;
use App\Notifications\HasContentNotificationUrl;
use Illuminate\Contracts\View\View;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\Component;

class NotificationDropdown extends Component
{
    use HasContentNotificationUrl;

    public function __construct(public User $user) {}

    public function render(): View
    {
        $notifications = $this->user->notifications()->latest()->get()->map(function (DatabaseNotification $notification): array {
            $data = $notification->data;
            $date = $notification->created_at->timezone(config('app.timezone'))->locale('id');
            $type = $data['type'] ?? '';
            [$icon, $tone] = match ($type) {
                'deadline', 'deadline_reminder', 'content_deadline' => ['alarm', 'red'],
                'editor_assigned', 'assignment', 'content_assigned' => ['user-plus', 'blue'],
                'content_revision_requested', 'revision' => ['refresh', 'amber'],
                'content_approved', 'content_scheduled', 'content_uploaded', 'content_submitted_for_review', 'content_rescheduled', 'status_changed', 'completed' => ['check', 'green'],
                default => ['bell', 'gray'],
            };
            $url = $data['url'] ?? (isset($data['content_id']) ? self::contentUrl($this->user, $data['content_id']) : null);
            $safeUrl = is_string($url) && (str_starts_with($url, '/') && ! str_starts_with($url, '//') || in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true));

            return [
                'id' => $notification->id,
                'title' => $data['title'] ?? 'Notifikasi DIGIMA',
                'description' => $data['description'] ?? $data['message'] ?? null,
                'url' => $safeUrl ? $url : null,
                'read' => $notification->read_at !== null,
                'icon' => $icon,
                'tone' => $tone,
                'group' => $date->isToday() ? 'Hari ini' : ($date->isYesterday() ? 'Kemarin' : 'Lebih lama'),
                'time' => $date->isYesterday() ? 'Kemarin, '.$date->format('H:i') : $date->diffForHumans(),
                'datetime' => $date->toIso8601String(),
                'full_date' => $date->translatedFormat('l, d F Y H:i T'),
            ];
        });

        return view('components.notification-dropdown', compact('notifications'));
    }
}
