@extends('layouts.app')
@section('description', 'Informasi konten jadi, jadwal publikasi, dan Link Upload.')
@php
    $finishedContentUrl = $content->production_result_url ?: ($content->section !== 'DIGIMA' ? $content->asset_link : null);
    $hasSafeFinishedContentUrl = $finishedContentUrl && in_array(strtolower(parse_url($finishedContentUrl, PHP_URL_SCHEME) ?? ''), ['http', 'https'], true);
@endphp
@section('content')
@if($content->status === \App\ContentStatus::Scheduled && $content->linkUploads->isEmpty())
<div class="bg-amber-50 border-l-4 border-amber-500 text-amber-800 px-6 py-4 rounded-lg mb-6" role="alert">
    <strong class="font-bold">Penting: link publikasi belum diisi.</strong> 
    <span class="block mt-1">Masukkan minimal satu link publikasi agar status konten menjadi Uploaded. Link platform lainnya opsional.</span>
</div>
@endif
<header class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
    <div class="min-w-0 space-y-3">
        <a class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition-colors hover:bg-gray-50" href="{{ route('admin-social-media.index') }}"><x-icon name="back"/> Kembali ke Konten Publikasi</a>
        <p class="text-xs text-slate-500">Konten Publikasi / Detail Publikasi</p>
        <h1 class="break-words text-2xl font-bold text-slate-900">{{ $content->title }}</h1>
        <div class="flex flex-wrap items-center gap-2">
            <x-campus-label :campus="$content->campus" />
            <x-section-badge :section="$content->section" />
            @foreach ([$content->pillar?->name, $content->type?->name] as $tag)
                @if ($tag)<span class="rounded-md border border-gray-200 bg-white px-2 py-1 text-xs font-semibold text-slate-600">{{ $tag }}</span>@endif
            @endforeach
            <x-status-badge :status="$content->status"/>
        </div>
    </div>
    <button type="button" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition-colors hover:bg-gray-50" onclick="document.getElementById('rescheduleDialog').showModal()"><x-icon name="publish-calendar"/> {{ $content->status === \App\ContentStatus::Done ? 'Jadwalkan Publikasi' : 'Ubah Tanggal Publikasi' }}</button>
</header>
<div class="space-y-4">
<article class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
<h2 class="mb-4 text-sm font-bold text-slate-900">Informasi Publikasi</h2>
<dl class="grid grid-cols-1 gap-3 sm:grid-cols-2">
@foreach (['Kampus' => $content->campus?->code, 'Bagian' => $content->section, 'Content Pillar' => $content->pillar?->name, 'Jenis Konten' => $content->type?->name] as $label => $value)
<div class="min-w-0 rounded-lg border border-gray-200 p-3">
    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</dt>
    <dd class="mt-2 break-words text-sm font-semibold text-slate-900">{{ $value ?: 'Belum dipilih' }}</dd>
</div>
@endforeach
<div class="min-w-0 rounded-lg border border-gray-200 p-3">
    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Platform</dt>
    <dd class="mt-2 flex flex-wrap gap-2">
        @forelse ($content->platforms as $platform)
            <span class="rounded-md border border-gray-200 bg-slate-50 px-2 py-1 text-xs text-slate-600">{{ $platform->name }}</span>
        @empty
            <span class="text-sm text-slate-500">Belum dipilih</span>
        @endforelse
    </dd>
</div>
<div class="min-w-0 rounded-lg border border-gray-200 p-3">
    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tanggal Publikasi</dt>
    <dd class="mt-2 text-sm font-semibold text-slate-900">{{ $content->publication_date ? $content->publication_date->translatedFormat('d F Y, H:i') . ' WIB' : 'Belum dijadwalkan' }}</dd>
</div>
<div class="min-w-0 rounded-lg border border-gray-200 p-3 sm:col-span-2">
    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Link Hasil Edit · konten jadi</dt>
    <dd class="mt-2 text-sm">
        @if ($hasSafeFinishedContentUrl)
            <a href="{{ $finishedContentUrl }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-blue-600 hover:underline">Buka Link Hasil Edit ↗</a>
        @else
            <span class="text-slate-500">Link Hasil Edit belum tersedia</span>
        @endif
        <p class="mt-2 text-xs leading-relaxed text-slate-500">Output hasil editing untuk persiapan publikasi. Link Asset bahan mentah tidak ditampilkan pada workspace publikasi.</p>
    </dd>
</div>
@if($content->section === 'Task Force' && ($content->task_force_notes ?? $content->brief))
<div>
<dt class="text-sm font-semibold text-slate-700">Catatan</dt>
<dd class="text-sm text-slate-600 mt-1 whitespace-pre-wrap break-words">{{ $content->task_force_notes ?? $content->brief }}</dd>
</div>
@elseif($content->section !== 'Task Force' && $content->brief)

@endif

</dl>
</article>
<article class="bg-white border border-gray-200 rounded-xl shadow-sm">
<div class="px-6 py-4 border-b border-gray-200">
<h2 class="text-xl font-bold text-slate-900">Link Upload</h2>
</div>
<div class="px-6 py-4">
<p class="mb-4 text-sm leading-relaxed text-slate-600">Link Upload adalah URL publikasi setelah konten diterbitkan. Satu link valid sudah cukup untuk mengubah status menjadi Uploaded; tidak wajib satu link per platform. Beberapa link dapat disimpan sesuai kebutuhan. Link Upload terpisah dari Link Hasil Edit dan Link Asset.</p>
@foreach($publicationPlatforms as $platform)
@php($platformLinks = $content->linkUploads->where('platform_id', $platform->id))
<div class="p-4 bg-gray-50 rounded-lg mb-4">
<div class="flex justify-between items-center mb-3">
<strong class="text-sm font-semibold text-slate-900">{{ $platform->name }}</strong>
@if($platformLinks->isNotEmpty())
<span class="inline-flex items-center px-2.5 py-1 rounded-md bg-green-100 text-green-700 text-xs font-semibold">Sudah Upload</span>
@else

@endif
</div>
@foreach($platformLinks as $linkUpload)
<div class="mb-3 rounded-lg border border-gray-200 bg-white p-3">
<div class="mb-2 flex flex-wrap items-center justify-between gap-2"><span class="text-xs font-semibold text-slate-700">Link Upload {{ $loop->iteration }}</span><span class="rounded-md bg-green-50 px-2 py-1 text-xs font-semibold text-green-700">Tersimpan</span></div>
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

<dialog id="rescheduleDialog" class="editor-form fixed inset-0 m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-md overflow-y-auto rounded-xl border border-gray-300 p-0 backdrop:bg-black/50">
<div class="px-6 py-4 border-b border-gray-200">
<h2 class="text-xl font-bold text-slate-900">Ubah Tanggal Publikasi</h2>
</div>
<form method="POST" action="{{ route('publish-calendar.reschedule', $content) }}" class="p-6">
@csrf
<div class="space-y-2 [&_.flatpickr-calendar]:mx-auto [&_.flatpickr-calendar]:max-w-full">
<label for="reschedulePublicationDate" class="block text-sm font-semibold text-slate-700">Tanggal Publikasi Baru (WIB) *</label>
<input id="reschedulePublicationDate" type="text" name="publication_date" data-datetime-picker data-datetime-inline value="{{ old('publication_date', $content->publication_date?->format('Y-m-d\TH:i')) }}" placeholder="Pilih tanggal dan jam" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
</div>
<div class="form-actions flex items-center justify-end gap-3 mt-6 pt-6 border-t border-gray-200">
<button type="button" class="px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors" onclick="document.getElementById('rescheduleDialog').close()">Batal</button>
<button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-colors">Simpan</button>
</div>
</form>
</dialog>
@endsection
