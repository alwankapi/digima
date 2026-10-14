<?php

namespace App;

enum UserRole: string
{
    case SuperAdmin = 'super-admin';
    case ContentPlanner = 'content-planner';
    case Editor = 'editor';
    case AdminSocialMedia = 'admin-social-media';
    case TaskForce = 'task-force';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin', self::ContentPlanner => 'Content Planner',
            self::Editor => 'Editor', self::AdminSocialMedia => 'Admin Social Media', self::TaskForce => 'Task Force',
        };
    }

    public function menu(): array
    {
        return match ($this) {
            self::SuperAdmin => ['dashboard' => 'Dashboard', 'users' => 'User Management', 'master-data' => 'Master Data', 'publish-calendar' => 'Publish Calendar', 'activity-history' => 'Activity History'],
            self::ContentPlanner => ['dashboard' => 'Dashboard', 'content-planning' => 'Content Planning', 'review' => 'Review', 'publish-calendar' => 'Publish Calendar', 'asset-library' => 'Asset Library'],
            self::Editor => ['dashboard' => 'Dashboard', 'my-tasks' => 'Tugas Saya'],
            self::AdminSocialMedia => ['dashboard' => 'Dashboard', 'publication' => 'Publikasi', 'publish-calendar' => 'Publish Calendar'],
            self::TaskForce => ['dashboard' => 'Dashboard', 'finished-content' => 'Konten Jadi', 'publish-calendar' => 'Publish Calendar'],
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Monitoring lintas kampus dan administrasi sistem.',
            self::ContentPlanner => 'Perencanaan, penugasan, dan pengelolaan konten lintas kampus.',
            self::Editor => 'Produksi konten yang ditugaskan kepada Anda.',
            self::AdminSocialMedia => 'Penjadwalan dan publikasi sesuai akses kampus Anda.',
            self::TaskForce => 'Pengiriman konten jadi dan pemantauan publikasi milik Anda.',
        };
    }
}
