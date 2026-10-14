@extends('layouts.app')
@section('description', 'Kalender publikasi konten dengan tanggal yang sudah dijadwalkan.')
@section('content')
<section class="panel">
<div class="panel-head">
<h2>{{ $date->locale('id')->translatedFormat('F Y') }}</h2>
<div class="actions" style="flex-wrap:wrap">
<a href="{{ route('publish-calendar.index', request()->except(['year','month'])) }}" class="btn">Bulan ini</a>
<a href="{{ route('publish-calendar.index', array_merge(request()->except(['year','month']), ['year' => $date->copy()->subMonth()->year, 'month' => $date->copy()->subMonth()->month])) }}" class="btn btn-secondary">‹ Sebelumnya</a>
<a href="{{ route('publish-calendar.index', array_merge(request()->except(['year','month']), ['year' => $date->copy()->addMonth()->year, 'month' => $date->copy()->addMonth()->month])) }}" class="btn btn-secondary">Berikutnya ›</a>
</div>
</div>

<form method="GET" class="filter-bar" style="margin:20px 0;display:flex;gap:12px;flex-wrap:wrap">
<input type="hidden" name="year" value="{{ $date->year }}">
<input type="hidden" name="month" value="{{ $date->month }}">
<input type="search" name="search" placeholder="Cari konten atau kode..." value="{{ request('search') }}" style="flex:1;min-width:150px">
<select name="campus_id" style="min-width:150px">
<option value="">Semua Kampus</option>
@foreach($campuses as $campus)
<option value="{{ $campus->id }}" @selected(request('campus_id', request('campus')) == $campus->id)>{{ $campus->code }}</option>
@endforeach
</select>
<select name="status" style="min-width:150px">
<option value="">Semua Status</option>
<option value="done" @selected(request('status') === 'done')>Done</option>
<option value="scheduled" @selected(request('status') === 'scheduled')>Scheduled</option>
<option value="uploaded" @selected(request('status') === 'uploaded')>Uploaded</option>
</select>
<select name="section" style="min-width:150px">
<option value="">Semua Bagian</option>
<option value="DIGIMA" @selected(request('section') === 'DIGIMA')>DIGIMA</option>
<option value="Task Force" @selected(request('section') === 'Task Force')>Task Force</option>
<option value="Marcom" @selected(request('section') === 'Marcom')>Marcom</option>
</select>
<button type="submit" class="btn btn-primary">Filter</button>
@if(request()->anyFilled(['search','campus','campus_id','status','section']))
<a href="{{ route('publish-calendar.index', ['year' => $date->year, 'month' => $date->month]) }}" class="btn">Reset</a>
@endif
</form>

@if(auth()->user()->role === \App\UserRole::AdminSocialMedia && $campuses->isEmpty())
<p class="empty-state" role="status">Belum ada kampus yang ditugaskan. Hubungi Super Admin.</p>
@elseif($contents->isEmpty())
<p class="empty-state" role="status">Belum ada jadwal publikasi pada periode ini.</p>
@endif
@if(auth()->user()->role === \App\UserRole::TaskForce)
<div class="page-actions"><a class="btn btn-primary" href="{{ route('task-force.index') }}">Konten Jadi</a><a class="btn" href="{{ route('task-force.create') }}">Kirim Konten Jadi</a></div>
@endif
<div class="pc-grid">
<div class="pc-header">Senin</div>
<div class="pc-header">Selasa</div>
<div class="pc-header">Rabu</div>
<div class="pc-header">Kamis</div>
<div class="pc-header">Jumat</div>
<div class="pc-header">Sabtu</div>
<div class="pc-header">Minggu</div>

@php
$current = $startOfCalendar->copy();
$eventsByDate = $contents->groupBy(fn($c) => $c->publication_date->format('Y-m-d'));
@endphp

@while($current <= $endOfCalendar)
<div class="pc-cell {{ $current->month !== $date->month ? 'pc-other' : '' }} {{ $current->isToday() ? 'pc-today' : '' }}">
<div class="pc-date">{{ $current->day }}</div>
@php $dateKey = $current->format('Y-m-d'); @endphp
@if(isset($eventsByDate[$dateKey]))
<div class="pc-events">
@foreach($eventsByDate[$dateKey]->take(3) as $content)
@php
$detailRoute = match(auth()->user()->role->value) {
    'content-planner' => route('content-planning.show', $content),
    'admin-social-media' => route('admin-social-media.show', $content),
    'task-force' => route('task-force.show', $content),
    default => route('publish-calendar.show', $content),
};
$badgeClass = match($content->status->value) {
    'done' => 'success',
    'scheduled' => 'warning',
    'uploaded' => 'primary',
    default => '',
};
@endphp
<a href="{{ $detailRoute }}" class="pc-event" title="{{ $content->title }}">
<span class="pc-code">{{ $content->content_code }}</span>
<span class="pc-title">{{ Str::limit($content->title, 25) }}</span>
<span class="badge {{ $badgeClass }}">{{ $content->status->label() }}</span>
@if($content->campus)<span class="pc-campus">{{ $content->campus->code }}</span>@endif
</a>
@endforeach
@if($eventsByDate[$dateKey]->count() > 3)
<details class="pc-more"><summary>+{{ $eventsByDate[$dateKey]->count() - 3 }} lainnya</summary>
@foreach($eventsByDate[$dateKey]->skip(3) as $extra)
<a class="pc-event" href="{{ match(auth()->user()->role->value) {
    'content-planner' => route('content-planning.show', $extra),
    'admin-social-media' => route('admin-social-media.show', $extra),
    'task-force' => route('task-force.show', $extra),
    default => route('publish-calendar.show', $extra),
} }}">{{ $extra->content_code }} — {{ $extra->title }}</a>
@endforeach
</details>
@endif
</div>
@endif
</div>
@php $current->addDay(); @endphp
@endwhile
</div>
</section>

<style>
.pc-grid{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:1px;background:#e2e8f0;border:1px solid #e2e8f0;margin-top:20px}
.pc-header{background:#1e3a8a;color:white;padding:12px 8px;text-align:center;font-weight:600;font-size:14px}
.pc-cell{background:white;min-height:120px;padding:8px;position:relative}
.pc-cell.pc-other{background:#f8fafc;opacity:0.6}
.pc-cell.pc-today{background:#eff6ff;border:2px solid #4169e1}
.pc-date{font-weight:600;color:#1e293b;margin-bottom:6px;font-size:14px}
.pc-events{display:flex;flex-direction:column;gap:4px}
.pc-event{background:#f1f5f9;padding:6px 8px;border-radius:4px;font-size:12px;text-decoration:none;color:#334155;display:grid;grid-template-columns:auto 1fr auto auto;gap:6px;align-items:center;transition:background .2s}
.pc-event:hover{background:#e2e8f0}
.pc-code{font-weight:600;color:#1e40af}
.pc-title{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.pc-campus{font-size:10px;color:#64748b}
.pc-event .badge{font-size:10px;padding:2px 6px}
.pc-more summary{cursor:pointer}.pc-event{min-width:0;overflow-wrap:anywhere}.pc-more{font-size:11px;color:#64748b;padding:4px 8px;text-align:center}
@media(max-width:768px){.pc-header{font-size:12px;padding:8px 4px}.pc-cell{min-height:80px;padding:4px}.pc-event{font-size:10px;padding:4px 6px;grid-template-columns:1fr;gap:2px}.pc-campus{display:none}}
</style>
@endsection
