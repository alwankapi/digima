<?php

namespace App;

enum ContentStatus: string
{
    case ToDo = 'to-do';
    case Filmed = 'filmed';
    case OnProgress = 'on-progress';
    case ForReview = 'for-review';
    case Revision = 'revision';
    case Approved = 'approved';
    case Done = 'done';
    case Scheduled = 'scheduled';
    case Uploaded = 'uploaded';
    case Canceled = 'canceled';

    public function label(): string
    {
        return match ($this) {
            self::ToDo => 'To Do', self::Filmed => 'Filmed', self::OnProgress => 'On Progress', self::ForReview => 'For Review', self::Revision => 'Revision', self::Approved => 'Approved', self::Done => 'Done', self::Scheduled => 'Scheduled', self::Uploaded => 'Uploaded', self::Canceled => 'Canceled',
        };
    }
}
