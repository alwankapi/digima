<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class WorkspaceUpdated implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public array $userIds,
        public string $type,
        public int $contentId,
        public array $data = []
    ) {}

    public function broadcastOn(): array
    {
        return collect($this->userIds)
            ->map(fn ($userId) => new PrivateChannel("user.{$userId}"))
            ->all();
    }

    public function broadcastWith(): array
    {
        return [
            'type' => $this->type,
            'content_id' => $this->contentId,
            'data' => $this->data,
        ];
    }
}
