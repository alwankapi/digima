<?php

namespace App\Providers;

use App\Events\WorkspaceUpdated;
use App\Models\Content;
use App\Models\ContentPillar;
use App\Models\ContentType;
use App\Models\Platform;
use App\Models\Talent;
use App\Models\User;
use App\Observers\ContentObserver;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Content::observe(ContentObserver::class);

        Event::listen(NotificationSent::class, function (NotificationSent $event): void {
            if ($event->channel === 'database' && $event->notifiable instanceof User) {
                WorkspaceUpdated::dispatch([$event->notifiable->id], 'notification.created', 0);
            }
        });

        Route::bind('record', function (string $value, RoutingRoute $route) {
            $model = match ($route->parameter('category')) {
                'content-types' => ContentType::class,
                'content-pillars' => ContentPillar::class,
                'talents' => Talent::class,
                'platforms' => Platform::class,
                default => abort(404),
            };

            return $model::query()->findOrFail($value);
        });
    }
}
