@extends('layouts.app')
@section('description', 'Detail event lintas role, hanya baca.')
@section('content')
<div class="page-actions"><a class="btn" href="{{ route('publish-calendar.index') }}">Kembali ke Calendar</a></div>
<section class="profile-grid calendar-detail">
<article class="panel">
<div class="panel-head"><div><h2>{{ $content->title }}</h2><p class="small muted">{{ $content->content_code }}</p></div><x-status-badge :status="$content->status"/></div>
<dl class="panel-body">
@foreach(['Kampus' => $content->campus?->code, 'Bagian' => $content->section, 'Content Pillar' => $content->pillar?->name, 'Jenis Konten' => $content->type?->name, 'Platform' => $content->platforms->pluck('name')->join(', ')] as $label => $value)
<div class="data-row"><dt>{{ $label }}</dt><dd>{{ $value ?: '—' }}</dd></div>
@endforeach
<div class="data-row"><dt>Tanggal Publikasi</dt><dd>{{ $content->publication_date?->translatedFormat('d F Y') ?? '—' }}</dd></div>
<div class="data-row"><dt>Deadline Produksi</dt><dd>{{ $content->production_deadline?->translatedFormat('d F Y') ?? '—' }}</dd></div>
</dl>
</article>
<article class="panel"><div class="panel-head"><h2>Tim & Materi</h2></div><div class="panel-body">
<dl>
@foreach(['Content Planner' => $content->planner?->name, 'Task Force' => $content->taskForce?->name, 'Editor' => $content->editor?->name] as $label => $value)
<div class="data-row"><dt>{{ $label }}</dt><dd>{{ $value ?: '—' }}</dd></div>
@endforeach
<div class="data-row"><dt>Link Content/Asset</dt><dd>
@if($content->asset_link && in_array(strtolower(parse_url($content->asset_link, PHP_URL_SCHEME) ?? ''), ['http', 'https'], true))
<a href="{{ $content->asset_link }}" target="_blank" rel="noopener noreferrer">{{ $content->asset_link }}</a>
@else
{{ $content->asset_link ?: '—' }}
@endif
</dd></div>
</dl>
<h3>Brief</h3><p class="detail-text">{{ $content->brief ?: '—' }}</p>
</div></article>
</section>
<section class="panel calendar-detail"><div class="panel-head"><h2>Riwayat Aktivitas</h2></div><div class="panel-body">
@forelse($activities as $activity)
<article class="activity-entry"><div class="activity-heading"><strong>{{ $activity->action }}</strong><time>{{ $activity->created_at->translatedFormat('d M Y H:i') }}</time></div>
<p>{{ $activity->properties['description'] ?? '—' }}</p>
@if(array_key_exists('new_date', $activity->properties ?? []))<p>{{ $activity->properties['old_date'] ?? '—' }} sampai {{ $activity->properties['new_date'] ?? '—' }}</p>@endif
<p class="small muted">Oleh {{ $activity->actor?->name ?? '—' }} <x-role-badge :role="$activity->actor?->role"/></p></article>
@empty
<p class="empty-state">Belum ada riwayat aktivitas.</p>
@endforelse
</div></section>
@endsection
