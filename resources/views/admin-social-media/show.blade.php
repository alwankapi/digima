@extends('layouts.app')
@section('description', 'Detail publikasi dan kelola link upload per platform.')
@section('content')
@if($content->status === \App\ContentStatus::Scheduled && $content->linkUploads->isEmpty())
<div class="alert" role="alert"><strong>Penting: link publikasi belum diisi.</strong> Masukkan minimal satu link publikasi agar status konten menjadi Uploaded. Link platform lainnya opsional.</div>
@endif
<div class="page-actions">
<a class="btn" href="{{ route('admin-social-media.index') }}"><x-icon name="back"/> Kembali</a>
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
<dd>{{ $content->publication_date?->translatedFormat('d F Y') ?? 'Belum dijadwalkan' }}</dd>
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
@if($content->section === 'Task Force' && ($content->task_force_notes ?? $content->brief))
<div class="data-row">
<dt>Catatan</dt>
<dd style="white-space: pre-wrap; overflow-wrap: anywhere;">{{ $content->task_force_notes ?? $content->brief }}</dd>
</div>
@elseif($content->section !== 'Task Force' && $content->brief)
<div class="data-row">
<dt>Brief/Deskripsi</dt>
<dd>{{ $content->brief }}</dd>
</div>
@endif
<div class="data-row">
<dt>Content Planner</dt>
<dd><x-person :user="$content->planner"/></dd>
</div>
@if($content->editor)
<div class="data-row">
<dt>Editor</dt>
<dd><x-person :user="$content->editor"/></dd>
</div>
@endif
@if($content->taskForce)
<div class="data-row">
<dt>Task Force</dt>
<dd><x-person :user="$content->taskForce"/></dd>
</div>
@endif
</dl>
</article>
<article class="panel">
<div class="panel-head">
<h2>Link Upload</h2>
</div>
<div class="panel-body">
<p style="font-size: 0.875rem; color: #6c757d; margin-bottom: 1rem;">Minimal satu link publikasi wajib diisi agar status menjadi Uploaded. Setiap platform bisa memiliki lebih dari satu link. Tambahkan dan simpan link satu per satu.</p>
@foreach($publicationPlatforms as $platform)
@php($platformLinks = $content->linkUploads->where('platform_id', $platform->id))
<div style="padding: 1rem; background: #f8f9fa; border-radius: 0.375rem; margin-bottom: 1rem;">
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
<strong style="font-size: 0.9375rem;">{{ $platform->name }}</strong>
@if($platformLinks->isNotEmpty())
<span class="badge" style="background: #28a745; color: white; font-size: 0.75rem;">Sudah Upload</span>
@else
<span class="badge" style="background: #ffc107; color: #000; font-size: 0.75rem;">Belum Upload</span>
@endif
</div>
@foreach($platformLinks as $linkUpload)
<div style="margin-bottom: 0.75rem; padding: 0.75rem; background: white; border-radius: 0.25rem;">
<a href="{{ $linkUpload->link }}" target="_blank" rel="noopener" style="font-size: 0.875rem; color: #4169E1; word-break: break-all;">{{ $linkUpload->link }}</a>
<p style="font-size: 0.75rem; color: #6c757d; margin-top: 0.5rem;">Diupload oleh {{ $linkUpload->uploader->name }} pada {{ $linkUpload->created_at->translatedFormat('d M Y H:i') }}</p>
</div>
<details style="margin-bottom: 0.5rem;">
<summary style="cursor: pointer; font-size: 0.875rem; color: #4169E1; user-select: none;">Edit Link</summary>
<form method="POST" action="{{ route('link-upload.update', [$content, $linkUpload]) }}" style="margin-top: 0.75rem;">
@csrf
@method('PATCH')
<div class="field">
<label style="font-size: 0.875rem;">Link Publikasi Baru</label>
<input name="link" type="url" value="{{ $linkUpload->link }}" required placeholder="https://">
@error('link')<span class="field-error">{{ $message }}</span>@enderror
</div>
<div style="display: flex; gap: 0.5rem; margin-top: 0.75rem;">
<button type="submit" class="btn btn-primary btn-sm">Perbarui Link</button>
</div>
</form>
</details>
<form method="POST" action="{{ route('link-upload.destroy', [$content, $linkUpload]) }}" onsubmit="return confirm('Hapus link upload untuk {{ $platform->name }}? Jika ini satu-satunya link, status konten akan dikembalikan.');">
@csrf
@method('DELETE')
<button type="submit" class="btn btn-sm" style="background: #dc3545; color: white;">Hapus Link</button>
</form>
@endforeach
<form method="POST" action="{{ route('link-upload.store', $content) }}">
@csrf
<input type="hidden" name="platform_id" value="{{ $platform->id }}">
<div class="field">
<label style="font-size: 0.875rem;">{{ $platformLinks->isNotEmpty() ? 'Tambah Link Publikasi' : 'Link Publikasi' }} <span class="required">*</span></label>
<input name="link" type="url" value="{{ old('link') }}" required placeholder="https://">
@error('link')<span class="field-error">{{ $message }}</span>@enderror
</div>
<button type="submit" class="btn btn-primary btn-sm" style="margin-top: 0.5rem;">Simpan Link Upload</button>
</form>
</div>
@endforeach
</div>
</article>
</section>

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
