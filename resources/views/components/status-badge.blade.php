@props(['status'])
@php
    $icon = match ($status) {
        \App\ContentStatus::ToDo => 'content-planning',
        \App\ContentStatus::Filmed => 'camera',
        \App\ContentStatus::OnProgress => 'progress',
        \App\ContentStatus::ForReview => 'review',
        \App\ContentStatus::Revision => 'revision',
        \App\ContentStatus::Approved => 'approved',
        \App\ContentStatus::Done => 'done',
        \App\ContentStatus::Scheduled => 'publish-calendar',
        \App\ContentStatus::Uploaded => 'publication',
        \App\ContentStatus::Canceled => 'canceled',
    };
@endphp
<span {{ $attributes->class(['badge', 'status-badge', 'status-'.$status->value]) }}><x-icon :name="$icon"/><span>{{ $status->label() }}</span></span>