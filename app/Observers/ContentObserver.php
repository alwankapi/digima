<?php

namespace App\Observers;

use App\Events\WorkspaceUpdated;
use App\Models\Content;
use App\Models\User;
use App\UserStatus;

class ContentObserver
{
    private const WORKING_STATUSES = ['on-progress', 'revision', 'filmed'];

    public function created(Content $content): void
    {
        $this->updateEditorStatus($content);
        $this->broadcastUpdate($content);
    }

    public function updated(Content $content): void
    {
        $this->updateEditorStatus($content);

        // If editor_id changed, check old editor too
        if ($content->wasChanged('editor_id') && $content->getOriginal('editor_id')) {
            $this->checkAndUpdateEditorStatus($content->getOriginal('editor_id'));
        }

        $this->broadcastUpdate($content);
    }

    public function deleted(Content $content): void
    {
        if ($content->editor_id) {
            $this->checkAndUpdateEditorStatus($content->editor_id);
        }
    }

    private function updateEditorStatus(Content $content): void
    {
        if (! $content->editor_id) {
            return;
        }

        $editor = $content->editor()->first();
        if (! $editor) {
            return;
        }

        $status = $content->status->value ?? $content->status;
        if (in_array($status, self::WORKING_STATUSES)) {
            $editor->update(['status' => UserStatus::Working]);
        } else {
            $this->checkAndUpdateEditorStatus($editor->id);
        }
    }

    private function checkAndUpdateEditorStatus(int $editorId): void
    {
        $editor = User::find($editorId);
        if (! $editor) {
            return;
        }

        $hasActiveContent = Content::query()
            ->where('editor_id', $editorId)
            ->whereIn('status', self::WORKING_STATUSES)
            ->exists();

        if (! $hasActiveContent && $editor->status === UserStatus::Working) {
            $editor->update(['status' => UserStatus::Idle]);
        }
    }

    private function broadcastUpdate(Content $content): void
    {
        $userIds = collect([$content->planner_id, $content->editor_id])
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($content->wasChanged('editor_id') && $content->getOriginal('editor_id')) {
            $userIds[] = $content->getOriginal('editor_id');
            $userIds = array_unique($userIds);
        }

        if (empty($userIds)) {
            return;
        }

        WorkspaceUpdated::dispatch(
            $userIds,
            'content.updated',
            $content->id,
            ['status' => $content->status]
        );
    }
}
