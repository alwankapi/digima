<?php

namespace App\Models;

use App\ContentStatus;
use App\GoogleDriveFile;
use Database\Factories\ContentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['content_code', 'title', 'campus_id', 'section', 'content_pillar_id', 'content_type_id', 'planner_id', 'editor_id', 'task_force_id', 'talent_id', 'draft_date', 'production_deadline', 'shooting_date', 'publication_date', 'brief', 'task_force_notes', 'reference_links', 'asset_link', 'production_location', 'production_preview_link', 'production_result_url', 'production_uploaded', 'production_notes', 'revision_notes', 'status', 'is_priority'])]
class Content extends Model
{
    /** @use HasFactory<ContentFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['draft_date' => 'date', 'production_deadline' => 'datetime', 'shooting_date' => 'date', 'publication_date' => 'datetime', 'reference_links' => 'array', 'status' => ContentStatus::class, 'is_priority' => 'boolean', 'production_uploaded' => 'boolean'];
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function pillar(): BelongsTo
    {
        return $this->belongsTo(ContentPillar::class, 'content_pillar_id');
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(ContentType::class, 'content_type_id');
    }

    public function planner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'planner_id');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'editor_id');
    }

    public function taskForce(): BelongsTo
    {
        return $this->belongsTo(User::class, 'task_force_id');
    }

    public function talent(): BelongsTo
    {
        return $this->belongsTo(Talent::class);
    }

    public function talents(): BelongsToMany
    {
        return $this->belongsToMany(Talent::class);
    }

    public function talentNames(): ?string
    {
        return $this->talents->pluck('name')->join(', ') ?: $this->talent?->name;
    }

    public function platforms(): BelongsToMany
    {
        return $this->belongsToMany(Platform::class);
    }

    public function reviewHistory(): HasMany
    {
        return $this->hasMany(ActivityLog::class, 'subject_id')
            ->where('subject_type', 'content')
            ->whereIn('action', ['submitted_for_review', 'approved_content', 'requested_revision'])
            ->orderBy('id');
    }

    public function assetFolderUrl(): ?string
    {
        $parts = parse_url($this->asset_link ?? '');
        if (! is_array($parts) || ($parts['scheme'] ?? '') !== 'https'
            || strtolower($parts['host'] ?? '') !== 'drive.google.com'
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])
            || ! preg_match('~\A/drive/(?:u/[0-9]+/)?folders/[A-Za-z0-9_-]+/?\z~', $parts['path'] ?? '')) {
            return null;
        }

        return $this->asset_link;
    }

    public function productionPreviewUrl(): ?string
    {
        $id = GoogleDriveFile::id($this->production_result_url);

        return $id === null ? null : 'https://drive.google.com/file/d/'.$id.'/preview';
    }

    public function productionReady(): bool
    {
        return $this->productionPreviewUrl() !== null
            || GoogleDriveFile::folderUrl($this->production_result_url) !== null;
    }

    public function linkUploads(): HasMany
    {
        return $this->hasMany(LinkUpload::class);
    }

    /**
     * Get status from Editor's perspective.
     * After Approved, Editor sees "Approved" even if content moved to Done/Scheduled/Uploaded.
     */
    public function editorStatus(): ContentStatus
    {
        return in_array($this->status, [ContentStatus::Done, ContentStatus::Scheduled, ContentStatus::Uploaded], true)
            ? ContentStatus::Approved
            : $this->status;
    }
}
