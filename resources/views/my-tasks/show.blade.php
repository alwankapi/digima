@extends('layouts.app')
@section('description', 'Detail tugas produksi konten yang ditugaskan kepada Anda.')
@section('content')
<div class="flex flex-wrap gap-3 mb-6">
<a class="inline-flex items-center gap-2 px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors" href="{{ route('my-tasks.index') }}">
<x-icon name="back"/> Kembali
</a>
@if(in_array($content->status, [App\ContentStatus::OnProgress, App\ContentStatus::Revision]))
<a class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-colors" href="{{ route('my-tasks.edit', $content) }}">Kirim Hasil Konten</a>
@endif
<a class="inline-flex items-center gap-2 px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors" href="{{ route('my-tasks.brief-pdf', ['content' => $content, 'preview' => 1]) }}" target="_blank" rel="noopener">
<x-icon name="content-planning"/> Preview Brief PDF
</a>
</div>

<section class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
<article class="bg-white border border-gray-200 rounded-xl shadow-sm">
<div class="px-6 py-4 border-b border-gray-200 flex items-start justify-between">
<div>
<h2 class="text-xl font-bold text-slate-900">{{ $content->title }}</h2> <x-content-origin :content="$content" />
</div>
<x-status-badge :status="$content->editorStatus()"/>
</div>
<dl class="p-6 space-y-4">
<div class="flex justify-between py-2 border-b border-gray-100">
<dt class="text-sm font-semibold text-slate-700">Kampus & Bagian</dt>
<dd class="text-sm text-slate-900"><x-campus-label :campus="$content->campus" size="lg" /> · {{ $content->section }}</dd>
</div>
<div class="flex justify-between py-2 border-b border-gray-100">
<dt class="text-sm font-semibold text-slate-700">Content Pillar & Jenis</dt>
<dd class="text-sm text-slate-900">{{ $content->pillar->name }} · {{ $content->type->name }}</dd>
</div>
<div class="flex justify-between py-2 border-b border-gray-100">
<dt class="text-sm font-semibold text-slate-700">Platform</dt>
<dd class="text-sm text-slate-900">{{ $content->platforms->pluck('name')->join(', ') }}</dd>
</div>
<div class="flex justify-between py-2 border-b border-gray-100">
<dt class="text-sm font-semibold text-slate-700">Deadline Produksi</dt>
<dd class="text-sm text-slate-900">{{ $content->production_deadline->translatedFormat('d F Y') }}</dd>
</div>
<div class="flex justify-between py-2 border-b border-gray-100">
<dt class="text-sm font-semibold text-slate-700">Tanggal Syuting</dt>
<dd class="text-sm text-slate-900">{{ $content->shooting_date?->translatedFormat('d F Y') ?? '—' }}</dd>
</div>
</dl>
</article>

<article class="bg-white border border-gray-200 rounded-xl shadow-sm">
<div class="px-6 py-4 border-b border-gray-200">
<h2 class="text-lg font-bold text-slate-900">Informasi Produksi</h2>
</div>
<div class="p-6 space-y-4">
<p class="text-sm"><strong class="font-semibold text-slate-700">Content Planner:</strong> <x-person :user="$content->planner"/></p>
<p class="text-sm"><strong class="font-semibold text-slate-700">Talent:</strong> <span class="text-slate-900">{{ $content->talent?->name ?? '—' }}</span></p>
<div>
<strong class="block text-sm font-semibold text-slate-700 mb-2">Brief:</strong>
<p class="text-sm text-slate-600">{{ $content->brief ?: 'Belum ada brief.' }}</p>
</div>

@if($content->reference_links && count($content->reference_links) > 0)
<div>
<strong class="block text-sm font-semibold text-slate-700 mb-2">Link Referensi:</strong>
<ul class="list-disc list-inside space-y-1">
@foreach($content->reference_links as $link)
<li class="text-sm text-blue-600 break-all">
<a href="{{ $link }}" target="_blank" rel="noopener" class="hover:underline">{{ $link }}</a>
</li>
@endforeach
</ul>
</div>
@endif

@include('content-planning.production-delivery')
@include('content-planning.review-history')
</div>
</article>
</section>

@if(in_array($content->status, [App\ContentStatus::OnProgress, App\ContentStatus::Revision]))
<section class="bg-white border border-gray-200 rounded-xl shadow-sm">
<div class="px-6 py-4 border-b border-gray-200">
<h2 class="text-lg font-bold text-slate-900">Kirim untuk Review</h2>
</div>
<div class="p-6">
<p class="text-sm text-slate-600 mb-4">Cukup masukkan link file hasil konten. Saat dikirim, status otomatis menjadi For Review.</p>
<a class="inline-flex items-center gap-2 px-6 py-2 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-colors" href="{{ route('my-tasks.edit', $content) }}">Kirim Hasil Konten</a>
</div>
</section>
@endif
@endsection

