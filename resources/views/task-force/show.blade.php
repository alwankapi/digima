@extends('layouts.app')
@section('description', 'Detail konten jadi dan status publikasi.')
@section('content')
<div class="page-actions">
<a class="btn" href="{{ route('task-force.index') }}"><x-icon name="back"/> Kembali</a>
<button type="button" class="btn" onclick="document.getElementById('rescheduleDialog').showModal()"><x-icon name="publish-calendar"/> Ubah Tanggal Publikasi</button>
</div>
<section class="profile-grid">
<article class="panel">
<div class="panel-head">
<div>
<h2>{{ $content->title }}</h2>
<p class="small">{{ $content->content_code }}</p>
</div>
<x-status-badge :status="$content->status"/>
</div>
<dl class="panel-body">
<div class="data-row">
<dt>Kampus & Bagian</dt>
<dd>{{ $content->campus->code }} · {{ $content->section }}</dd>
</div>
<div class="data-row">
<dt>Content Pillar & Jenis</dt>
<dd>{{ $content->pillar?->name ?? 'Belum dipilih' }} · {{ $content->type?->name ?? 'Belum dipilih' }}</dd>
</div>
<div class="data-row">
<dt>Platform</dt>
<dd>{{ $content->platforms->pluck('name')->join(', ') ?: 'Belum dipilih' }}</dd>
</div>
<div class="data-row">
<dt>Tanggal Publikasi</dt>
<dd>{{ $content->publication_date->translatedFormat('d F Y') }}</dd>
</div>
<div class="data-row">
<dt>Link Asset</dt>
<dd>
@if($content->asset_link)
<a href="{{ $content->asset_link }}" target="_blank" rel="noopener">{{ $content->asset_link }}</a>
@else
—
@endif
</dd>
</div>
@if($content->task_force_notes ?? $content->brief)
<div class="data-row">
<dt>Catatan</dt>
<dd style="white-space: pre-wrap; overflow-wrap: anywhere;">{{ $content->task_force_notes ?? $content->brief }}</dd>
</div>
@endif
</dl>
</article>
<article class="panel">
<div class="panel-head">
<h2>Status Publikasi</h2>
</div>
<div class="panel-body">
@if($content->linkUploads->isEmpty())
<p class="empty-state">Belum ada link upload. Admin Social Media akan menambahkan link setelah konten dipublikasikan.</p>
@else
<h3 style="font-size: 0.875rem; font-weight: 600; margin-bottom: 1rem;">Link Upload</h3>
<div style="display: grid; gap: 0.75rem;">
@foreach($content->linkUploads as $linkUpload)
<div style="padding: 0.75rem; background: #f8f9fa; border-radius: 0.375rem;">
<div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 0.5rem;">
<strong style="font-size: 0.875rem;">{{ $linkUpload->platform->name }}</strong>
<span class="badge" style="font-size: 0.75rem;">{{ $linkUpload->created_at->translatedFormat('d M Y') }}</span>
</div>
<a href="{{ $linkUpload->link }}" target="_blank" rel="noopener" style="font-size: 0.875rem; color: #4169E1; word-break: break-all;">{{ $linkUpload->link }}</a>
<p style="font-size: 0.75rem; color: #6c757d; margin-top: 0.5rem;">Diupload oleh {{ $linkUpload->uploader->name }}</p>
</div>
@endforeach
</div>
@endif
</div>
</article>
</section>
@if($activities->isNotEmpty())
<section class="panel">
<div class="panel-head">
<h2>Riwayat Aktivitas</h2>
</div>
<div class="panel-body">
<div style="display: grid; gap: 0.75rem;">
@foreach($activities as $activity)
<div style="padding: 0.75rem; border-left: 3px solid #4169E1; background: #f8f9fa;">
<div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 0.25rem;">
<strong style="font-size: 0.875rem;">{{ $activity->action }}</strong>
<time style="font-size: 0.75rem; color: #6c757d;">{{ $activity->created_at->translatedFormat('d M Y H:i') }}</time>
</div>
<p style="font-size: 0.875rem; color: #495057;">{{ $activity->properties['description'] ?? '' }}</p>
<p style="font-size: 0.75rem; color: #6c757d; margin-top: 0.25rem;">Oleh {{ $activity->actor->name }}</p>
</div>
@endforeach
</div>
</div>
</section>
@endif

<dialog id="rescheduleDialog" style="border-radius:8px;border:1px solid #cbd5e1;padding:0;max-width:400px">
<div style="padding:20px;border-bottom:1px solid #e2e8f0">
<h2 style="margin:0;font-size:1.25rem">Ubah Tanggal Publikasi</h2>
</div>
<form method="POST" action="{{ route('publish-calendar.reschedule', $content) }}" style="padding:20px">
@csrf
<div class="field">
<label>Tanggal Publikasi Baru</label>
<input type="date" name="publication_date" value="{{ $content->publication_date?->format('Y-m-d') }}" required>
</div>
<div class="actions" style="margin-top:20px">
<button type="button" class="btn" onclick="document.getElementById('rescheduleDialog').close()">Batal</button>
<button type="submit" class="btn btn-primary">Simpan</button>
</div>
</form>
</dialog>
@endsection
