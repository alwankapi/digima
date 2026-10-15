<?php

namespace App\Console\Commands;

use App\ContentStatus;
use App\Models\Content;
use App\Models\User;
use App\UserStatus;
use Illuminate\Console\Command;

class SyncEditorStatus extends Command
{
    protected $signature = 'sync:editor-status';
    protected $description = 'Sync editor status based on assigned content status';

    public function handle(): int
    {
        $workingStatuses = ['on-progress', 'revision', 'filmed'];
        
        $this->info('Scanning content...');
        
        // Get all editors with active content
        $editorsWithActiveContent = Content::query()
            ->whereIn('status', $workingStatuses)
            ->whereNotNull('editor_id')
            ->distinct()
            ->pluck('editor_id')
            ->toArray();

        if (empty($editorsWithActiveContent)) {
            $this->info('No active content found.');
            return 0;
        }

        // Update found editors to working
        $updated = User::query()
            ->whereIn('id', $editorsWithActiveContent)
            ->update(['status' => UserStatus::Working->value]);

        $this->info("Updated {$updated} editor(s) to 'working' status.");

        // Get all editors that should be idle (no active content)
        $allEditors = User::query()
            ->where('role', 'editor')
            ->pluck('id');

        $editorsToIdle = $allEditors->diff($editorsWithActiveContent)->toArray();

        if (empty($editorsToIdle)) {
            $this->info('No editors to set to idle.');
            return 0;
        }

        $idled = User::query()
            ->whereIn('id', $editorsToIdle)
            ->where('status', UserStatus::Working->value)
            ->update(['status' => UserStatus::Idle->value]);

        $this->info("Updated {$idled} editor(s) to 'idle' status.");

        return 0;
    }
}
