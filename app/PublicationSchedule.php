<?php

namespace App;

use App\Models\ActivityLog;
use App\Models\Content;
use App\Models\User;
use App\Notifications\ContentRescheduled;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PublicationSchedule
{
    public function change(Content $content, User $actor, ?string $date, bool $initialMarcomSchedule = false): bool
    {
        return DB::transaction(function () use ($content, $actor, $date, $initialMarcomSchedule): bool {
            $oldDate = $content->publication_date;
            $newDate = $date ? Carbon::parse($date) : null;
            $shouldSchedule = $newDate && $content->status === ContentStatus::Done
                && ($actor->role === UserRole::AdminSocialMedia || ($initialMarcomSchedule && $content->section === 'Marcom'));
            if ($oldDate?->format('Y-m-d H:i') === $newDate?->format('Y-m-d H:i') && ! $shouldSchedule) {
                return false;
            }
            if ($oldDate && ! $newDate) {
                throw ValidationException::withMessages(['publication_date' => 'Tanggal publikasi yang sudah tersimpan tidak boleh dihapus.']);
            }

            $oldStatus = $content->status;
            $content->publication_date = $newDate;
            if ($shouldSchedule) {
                $content->status = ContentStatus::Scheduled;
            }
            $content->save();
            ActivityLog::create([
                'actor_id' => $actor->id,
                'action' => 'publication_rescheduled',
                'subject_type' => Content::class,
                'subject_id' => $content->id,
                'properties' => ['old_date' => $oldDate?->format('Y-m-d'), 'new_date' => $newDate?->format('Y-m-d')],
            ]);
            if ($oldStatus !== $content->status) {
                ActivityLog::create([
                    'actor_id' => $actor->id, 'action' => 'scheduled', 'subject_type' => Content::class,
                    'subject_id' => $content->id,
                    'properties' => ['old_status' => $oldStatus->value, 'new_status' => $content->status->value],
                ]);
            }
            if ($newDate && $content->planner?->role === UserRole::ContentPlanner && $actor->id !== $content->planner_id) {
                $content->planner->notify(new ContentRescheduled($content, $actor->name, $oldDate, $newDate));
            }

            return true;
        });
    }
}
