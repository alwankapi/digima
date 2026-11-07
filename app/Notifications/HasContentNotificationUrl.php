<?php

namespace App\Notifications;

use App\UserRole;

trait HasContentNotificationUrl
{
    public static function contentUrl(object $notifiable, int|string $contentId): string
    {
        $route = match ($notifiable->role) {
            UserRole::Editor => 'my-tasks.show',
            UserRole::ContentPlanner => 'content-planning.show',
            UserRole::SuperAdmin => 'super-admin.content-planning.show',
            UserRole::AdminSocialMedia => 'admin-social-media.show',
            UserRole::TaskForce => 'task-force.show',
        };

        return route($route, $contentId);
    }
}
