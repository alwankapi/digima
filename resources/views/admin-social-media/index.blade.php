@extends('layouts.app')
@section('description', 'Kelola penjadwalan dan publikasi konten untuk kampus yang ditugaskan kepada Anda.')
@section('content')
<section class="summary-grid master-summary">
<a class="summary-card {{ request('status') ? '' : 'active' }}" href="{{ route('admin-social-media.index') }}">
<span>Total Konten</span><strong>{{ $counts->sum() }}</strong>
</a>
@foreach([\App\ContentStatus::Done, \App\ContentStatus::Scheduled, \App\ContentStatus::Uploaded] as $status)
<a class="summary-card {{ request('status') === $status->value ? 'active' : '' }}" href="{{ route('admin-social-media.index', ['status' => $status->value]) }}">
<x-status-badge :status="$status"/><strong>{{ $counts[$status->value] ?? 0 }}</strong>
</a>
@endforeach
@if($missingUploadCount > 0)
<a class="summary-card {{ request()->boolean('missing_upload') ? 'active' : '' }}" href="{{ route('admin-social-media.index', ['missing_upload' => 1]) }}">
<span>Belum Upload</span><strong>{{ $missingUploadCount }}</strong>
</a>
@endif
</section>
<section class="panel">
<div class="panel-head">
<div><h2>Konten Publikasi</h2><p class="small">{{ $contents->total() }} konten sesuai kriteria saat ini.</p></div>
</div>
<div class="panel-body">
<form method="GET" class="filter-grid">
<input name="search" value="{{ request('search') }}" placeholder="Cari tema konten..." aria-label="Cari tema konten">
<select name="campus">
<option value="">Semua kampus</option>
@foreach($campuses as $campus)
<option value="{{ $campus->id }}" @selected(request('campus') == $campus->id)>{{ $campus->code }}</option>
@endforeach
</select>
<select name="section">
<option value="">Semua bagian</option>
@foreach(['DIGIMA', 'Task Force', 'Marcom'] as $section)
<option value="{{ $section }}" @selected(request('section') === $section)>{{ $section }}</option>
@endforeach
</select>
<select name="pillar">
<option value="">Semua Content Pillar</option>
@foreach($pillars as $pillar)
<option value="{{ $pillar->id }}" @selected(request('pillar') == $pillar->id)>{{ $pillar->name }}</option>
@endforeach
</select>
<select name="type">
<option value="">Semua Jenis Konten</option>
@foreach($types as $type)
<option value="{{ $type->id }}" @selected(request('type') == $type->id)>{{ $type->name }}</option>
@endforeach
</select>
<select name="status">
<option value="">Semua status</option>
@foreach([\App\ContentStatus::Done, \App\ContentStatus::Scheduled, \App\ContentStatus::Uploaded] as $status)
<option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
@endforeach
</select>
<button type="submit" class="btn btn-primary">Filter</button>
</form>
@if($contents->isEmpty())
<p class="empty-state">Belum ada konten publikasi untuk kampus yang ditugaskan kepada Anda.</p>
@else
<div class="table-scroll">
<table>
<thead>
<tr>
<th>Kode</th>
<th>Tema Konten</th>
<th>Kampus</th>
<th>Bagian</th>
<th>Content Pillar</th>
<th>Jenis</th>
<th>Platform</th>
<th>Tanggal Publikasi</th>
<th>Status</th>
<th></th>
</tr>
</thead>
<tbody>
@foreach($contents as $content)
<tr>
<td>{{ $content->content_code }}</td>
<td><strong>{{ $content->title }}</strong></td>
<td>{{ $content->campus->code }}</td>
<td>{{ $content->section }}</td>
<td>{{ $content->pillar?->name ?? 'Belum dipilih' }}</td>
<td>{{ $content->type?->name ?? 'Belum dipilih' }}</td>
<td>{{ $content->platforms->pluck('name')->join(', ') }}</td>
<td>{{ $content->publication_date?->translatedFormat('d M Y') ?? 'Belum dijadwalkan' }}</td>
<td>
<x-status-badge :status="$content->status"/>
@if($content->status === \App\ContentStatus::Scheduled && $content->linkUploads->isEmpty())
<span class="badge" style="background: #ffc107; color: #000;">Perlu Upload</span>
@endif
</td>
<td><a href="{{ route('admin-social-media.show', $content) }}" class="btn btn-sm">Kelola</a></td>
</tr>
@endforeach
</tbody>
</table>
</div>
{{ $contents->links() }}
@endif
</div>
</section>
@endsection
