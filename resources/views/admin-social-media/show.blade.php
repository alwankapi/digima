@extends('layouts.app')
@section('description', 'Detail publikasi dan kelola link upload per platform.')
@section('content')
@if($content->status === \App\ContentStatus::Scheduled && $content->linkUploads->isEmpty())
<div class="bg-amber-50 border-l-4 border-amber-500 text-amber-800 px-6 py-4 rounded-lg mb-6" role="alert">
    <strong class="font-bold">Penting: link publikasi belum diisi.</strong> 
    <span class="block mt-1">Masukkan minimal satu link publikasi agar status konten menjadi Uploaded. Link platform lainnya opsional.</span>
</div>
@endif
<div class="flex flex-wrap gap-3 mb-6">
<a class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors" href="{{ route('admin-social-media.index') }}"><x-icon name="back"/> Kembali</a>
<button type="button" class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors" onclick="document.getElementById('rescheduleDialog').showModal()"><x-icon name="publish-calendar"/> Ubah Tanggal Publikasi</button>
</div>
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
<article class="bg-white border border-gray-200 rounded-xl shadow-sm">
<div class="px-6 py-4 border-b border-gray-200 flex items-start justify-between">
<div>
<h2 class="text-xl font-bold text-slate-900">{{ $content->title }}</h2> <x-content-origin :content="$content" />
</div>
<x-status-badge :status="$content->status"/>
</div>
<dl class="px-6 py-4 space-y-4">
<div>
<dt class="text-sm font-semibold text-slate-700">Kampus & Bagian</dt>
<dd class="text-sm text-slate-600 mt-1"><x-campus-label :campus="$content->campus" size="lg" /> · {{ $content->section }}</dd>
</div>
<div>
<dt class="text-sm font-semibold text-slate-700">Content Pillar & Jenis</dt>
<dd class="text-sm text-slate-600 mt-1">{{ $content->pillar?->name ?? 'Belum dipilih' }} · {{ $content->type?->name ?? 'Belum dipilih' }}</dd>
</div>
<div>
<dt class="text-sm font-semibold text-slate-700">Platform</dt>
<dd class="text-sm text-slate-600 mt-1">{{ $content->platforms->pluck('name')->join(', ') ?: 'Belum dipilih' }}</dd>
</div>
<div>
<dt class="text-sm font-semibold text-slate-700">Tanggal Publikasi</dt>
<dd class="text-sm text-slate-600 mt-1">{{ $content->publication_date?->translatedFormat('d F Y') ?? 'Belum dijadwalkan' }}</dd>
</div>
<div>
<dt class="text-sm font-semibold text-slate-700">Link Asset</dt>
<dd class="text-sm text-slate-600 mt-1">
@if($content->asset_link)
<a href="{{ $content->asset_link }}" target="_blank" rel="noopener" class="text-blue-600 hover:text-blue-700 hover:underline break-all">{{ $content->asset_link }}</a>
@else
—
@endif
</dd>
</div>
@if($content->section === 'Task Force' && ($content->task_force_notes ?? $content->brief))
<div>
<dt class="text-sm font-semibold text-slate-700">Catatan</dt>
<dd class="text-sm text-slate-600 mt-1 whitespace-pre-wrap break-words">{{ $content->task_force_notes ?? $content->brief }}</dd>
</div>
@elseif($content->section !== 'Task Force' && $content->brief)
<div>
<dt class="text-sm font-semibold text-slate-700">Brief/Deskripsi</dt>
<dd class="text-sm text-slate-600 mt-1">{{ $content->brief }}</dd>
</div>
@endif
<div>
<dt class="text-sm font-semibold text-slate-700">Content Planner</dt>
<dd class="mt-1"><x-person :user="$content->planner"/></dd>
</div>
@if($content->editor)
<div>
<dt class="text-sm font-semibold text-slate-700">Editor</dt>
<dd class="mt-1"><x-person :user="$content->editor"/></dd>
</div>
@endif
@if($content->taskForce)
<div>
<dt class="text-sm font-semibold text-slate-700">Task Force</dt>
<dd class="mt-1"><x-person :user="$content->taskForce"/></dd>
</div>
@endif
</dl>
</article>
<article class="bg-white border border-gray-200 rounded-xl shadow-sm">
<div class="px-6 py-4 border-b border-gray-200">
<h2 class="text-xl font-bold text-slate-900">Link Upload</h2>
</div>
<div class="px-6 py-4">
<p class="text-sm text-slate-600 mb-4">Minimal satu link publikasi wajib diisi agar status menjadi Uploaded. Setiap platform bisa memiliki lebih dari satu link. Tambahkan dan simpan link satu per satu.</p>
@foreach($publicationPlatforms as $platform)
@php($platformLinks = $content->linkUploads->where('platform_id', $platform->id))
<div class="p-4 bg-gray-50 rounded-lg mb-4">
<div class="flex justify-between items-center mb-3">
<strong class="text-sm font-semibold text-slate-900">{{ $platform->name }}</strong>
@if($platformLinks->isNotEmpty())
<span class="inline-flex items-center px-2.5 py-1 rounded-md bg-green-100 text-green-700 text-xs font-semibold">Sudah Upload</span>
@else
<span class="inline-flex items-center px-2.5 py-1 rounded-md bg-amber-100 text-amber-700 text-xs font-semibold">Belum Upload</span>
@endif
</div>
@foreach($platformLinks as $linkUpload)
<div class="mb-3 p-3 bg-white rounded-lg border border-gray-200">
<a href="{{ $linkUpload->link }}" target="_blank" rel="noopener" class="text-sm text-blue-600 hover:text-blue-700 hover:underline break-all">{{ $linkUpload->link }}</a>
<p class="text-xs text-slate-500 mt-2">Diupload oleh {{ $linkUpload->uploader->name }} pada {{ $linkUpload->created_at->translatedFormat('d M Y H:i') }}</p>
<details class="mt-2">
<summary class="cursor-pointer text-sm text-blue-600 hover:text-blue-700 select-none">Edit Link</summary>
<form method="POST" action="{{ route('link-upload.update', [$content, $linkUpload]) }}" class="mt-3 space-y-3">
@csrf
@method('PATCH')
<div>
<label class="block text-sm font-medium text-slate-700 mb-1">Link Publikasi Baru</label>
<input name="link" type="url" value="{{ $linkUpload->link }}" required placeholder="https://" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
@error('link')<span class="text-sm text-red-600 mt-1">{{ $message }}</span>@enderror
</div>
<button type="submit" class="px-3 py-1.5 bg-blue-600 text-white text-sm rounded-lg font-semibold hover:bg-blue-700 transition-colors">Perbarui Link</button>
</form>
</details>
<form method="POST" action="{{ route('link-upload.destroy', [$content, $linkUpload]) }}" onsubmit="return confirm('Hapus link upload untuk {{ $platform->name }}? Jika ini satu-satunya link, status konten akan dikembalikan.')" class="mt-2">
@csrf
@method('DELETE')
<button type="submit" class="px-3 py-1.5 bg-red-600 text-white text-sm rounded-lg font-semibold hover:bg-red-700 transition-colors">Hapus Link</button>
</form>
</div>
@endforeach
<form method="POST" action="{{ route('link-upload.store', $content) }}" class="mt-3">
@csrf
<input type="hidden" name="platform_id" value="{{ $platform->id }}">
<div class="space-y-2">
<label class="block text-sm font-medium text-slate-700">{{ $platformLinks->isNotEmpty() ? 'Tambah Link Publikasi' : 'Link Publikasi' }} <span class="text-red-600">*</span></label>
<input name="link" type="url" value="{{ old('link') }}" required placeholder="https://" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
@error('link')<span class="text-sm text-red-600 mt-1">{{ $message }}</span>@enderror
</div>
<button type="submit" class="mt-2 px-3 py-1.5 bg-blue-600 text-white text-sm rounded-lg font-semibold hover:bg-blue-700 transition-colors">Simpan Link Upload</button>
</form>
</div>
@endforeach
</div>
</article>
</div>

<dialog id="rescheduleDialog" class="fixed inset-0 m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-md overflow-y-auto rounded-xl border border-gray-300 p-0 backdrop:bg-black/50">
<div class="px-6 py-4 border-b border-gray-200">
<h2 class="text-xl font-bold text-slate-900">Ubah Tanggal Publikasi</h2>
</div>
<form method="POST" action="{{ route('publish-calendar.reschedule', $content) }}" class="p-6">
@csrf
<div class="space-y-2">
<label class="block text-sm font-medium text-slate-700">Tanggal Publikasi Baru</label>
<input type="date" name="publication_date" value="{{ $content->publication_date?->format('Y-m-d') }}" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
</div>
<div class="flex gap-3 mt-6">
<button type="button" class="flex-1 px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors" onclick="document.getElementById('rescheduleDialog').close()">Batal</button>
<button type="submit" class="flex-1 px-4 py-2 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-colors">Simpan</button>
</div>
</form>
</dialog>
@endsection
