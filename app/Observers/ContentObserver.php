<?php

namespace App\Observers;

use App\ContentStatus;
use App\Models\Content;
use App\UserStatus;

class ContentObserver
{
    private const WORKING_STATUSES = ['on-progress', 'revision', 'filmed'];

    public function created(Content $content): void
    {
        $this->updateEditorStatus($content);
    }

    public function updated(Content $content): void
    {
        $this->updateEditorStatus($content);
        
        // If editor_id changed, check old editor too
        if ($content->wasChanged('editor_id') && $content->getOriginal('editor_id')) {
            $this->checkAndUpdateEditorStatus($content->getOriginal('editor_id'));
        }
    }

    public function deleted(Content $content): void
    {
        if ($content->editor_id) {
            $this->checkAndUpdateEditorStatus($content->editor_id);
        }
    }

    private function updateEditorStatus(Content $content): void
    {
        if (!$content->editor_id) {
            return;
        }

        $editor = $content->editor()->first();
        if (!$editor) {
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
        $editor = \App\Models\User::find($editorId);
        if (!$editor) {
            return;
        }

        $hasActiveContent = \App\Models\Content::query()
            ->where('editor_id', $editorId)
            ->whereIn('status', self::WORKING_STATUSES)
            ->exists();

        if (!$hasActiveContent && $editor->status === UserStatus::Working) {
            $editor->update(['status' => UserStatus::Idle]);
        }
    }
}
