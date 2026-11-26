@extends('layouts.app')
@section('description', 'Kelola penjadwalan dan publikasi konten untuk kampus yang ditugaskan kepada Anda.')
@section('content')
<div class="mobile-kpi-grid grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 mb-6">
    <a class="block bg-white border {{ request('status') ? 'border-gray-200' : 'border-blue-500' }} rounded-xl p-5 shadow-sm hover:shadow-md transition-shadow" href="{{ route('admin-social-media.index') }}">
        <div class="text-sm font-medium text-slate-600 mb-1">Total Konten</div>
        <div class="text-3xl font-bold text-blue-600">{{ $counts->sum() }}</div>
    </a>
    @foreach([\App\ContentStatus::Done, \App\ContentStatus::Scheduled, \App\ContentStatus::Uploaded] as $status)
    <a class="block bg-white border {{ request('status') === $status->value ? 'border-blue-500' : 'border-gray-200' }} rounded-xl p-5 shadow-sm hover:shadow-md transition-shadow" href="{{ route('admin-social-media.index', ['status' => $status->value]) }}">
        <div class="mb-2"><x-status-badge :status="$status"/></div>
        <div class="text-3xl font-bold text-slate-900">{{ $counts[$status->value] ?? 0 }}</div>
    </a>
    @endforeach
    @if($missingUploadCount > 0)
    <a class="block bg-white border {{ request()->boolean('missing_upload') ? 'border-blue-500' : 'border-gray-200' }} rounded-xl p-5 shadow-sm hover:shadow-md transition-shadow" href="{{ route('admin-social-media.index', ['missing_upload' => 1]) }}">
        <div class="text-sm font-medium text-slate-600 mb-1">Belum Upload</div>
        <div class="text-3xl font-bold text-amber-600">{{ $missingUploadCount }}</div>
    </a>
    @endif
</div>
<section class="bg-white border border-gray-200 rounded-xl shadow-sm">
<div class="px-6 py-4 border-b border-gray-200">
<h2 class="text-lg font-bold text-slate-900">Konten Publikasi</h2>
<p class="text-sm text-slate-500 mt-1">{{ $contents->total() }} konten sesuai kriteria saat ini.</p>
</div>
<div class="p-6">
<form method="GET" data-auto-filter class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 mb-6">
@foreach(['overdue', 'missing_upload'] as $filter)
@if(request()->boolean($filter))
<input type="hidden" name="{{ $filter }}" value="1">
@endif
@endforeach
<input name="search" value="{{ request('search') }}" placeholder="Cari tema konten..." aria-label="Cari tema konten" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
<select name="campus" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
<option value="">Semua kampus</option>
@foreach($campuses as $campus)
<option value="{{ $campus->id }}" @selected(request('campus') == $campus->id)>{{ $campus->code }}</option>
@endforeach
</select>
<select name="section" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
<option value="">Semua bagian</option>
@foreach(['DIGIMA', 'Task Force', 'Marcom'] as $section)
<option value="{{ $section }}" @selected(request('section') === $section)>{{ $section }}</option>
@endforeach
</select>
<select name="pillar" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
<option value="">Semua Content Pillar</option>
@foreach($pillars as $pillar)
<option value="{{ $pillar->id }}" @selected(request('pillar') == $pillar->id)>{{ $pillar->name }}</option>
@endforeach
</select>
<select name="type" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
<option value="">Semua Jenis Konten</option>
@foreach($types as $type)
<option value="{{ $type->id }}" @selected(request('type') == $type->id)>{{ $type->name }}</option>
@endforeach
</select>
<select name="status" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
<option value="">Semua status</option>
@foreach([\App\ContentStatus::Done, \App\ContentStatus::Scheduled, \App\ContentStatus::Uploaded] as $status)
<option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
@endforeach
</select>
</form>
@if($contents->isEmpty())
<p class="text-center py-12 text-slate-600">Belum ada konten publikasi untuk kampus yang ditugaskan kepada Anda.</p>
@else
<div class="overflow-x-auto">
<table class="responsive-list w-full text-left align-top">
<thead class="bg-gray-50 border-b border-gray-200">
<tr>
<th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">Tema Konten</th>
<th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">Kampus</th>
<th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">Bagian</th>
<th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">Content Pillar</th>
<th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">Jenis</th>
<th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">Platform</th>
<th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">Tanggal Publikasi</th>
<th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">Status</th>
<th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">Aksi</th>
</tr>
</thead>
<tbody class="divide-y divide-gray-200">
@foreach($contents as $content)
<tr class="hover:bg-gray-50 transition-colors">
<td data-label="Tema Konten" class="px-6 py-4"><div class="flex flex-wrap items-center gap-2"><a href="{{ route('admin-social-media.show', $content) }}" class="font-bold text-slate-900 transition-colors hover:text-blue-600 hover:underline focus-visible:outline-2 focus-visible:outline-blue-600">{{ $content->title }}</a> <x-content-origin :content="$content" /></div></td>
<td data-label="Kampus" class="px-6 py-4 text-sm text-slate-600"><x-campus-label :campus="$content->campus" size="sm" /></td>
<td data-label="Bagian" class="px-6 py-4"><x-section-badge :section="$content->section" /></td>
<td data-label="Content Pillar" class="px-6 py-4 text-sm text-slate-600">{{ $content->pillar?->name ?? 'Belum dipilih' }}</td>
<td data-label="Jenis" class="px-6 py-4 text-sm text-slate-600">{{ $content->type?->name ?? 'Belum dipilih' }}</td>
<td data-label="Platform" class="px-6 py-4 text-sm text-slate-600">{{ $content->platforms->pluck('name')->join(', ') }}</td>
<td data-label="Tanggal Publikasi" class="px-6 py-4 text-sm text-slate-600">{{ $content->publication_date ? $content->publication_date->translatedFormat('d M Y, H:i') . ' WIB' : 'Belum dijadwalkan' }}</td>
<td data-label="Status" class="px-6 py-4">
<div class="flex flex-col gap-1">
<x-status-badge :status="$content->status"/>
@if($content->status === \App\ContentStatus::Scheduled && $content->linkUploads->isEmpty())
<span class="inline-flex items-center px-2.5 py-1 rounded-md bg-amber-100 text-amber-700 text-xs font-semibold">Perlu Upload</span>
@endif
</div>
</td>
<td data-label="Aksi" class="px-6 py-4"><a href="{{ route('admin-social-media.show', $content) }}" class="inline-flex items-center px-3 py-1.5 bg-blue-600 text-white text-sm rounded-lg font-semibold hover:bg-blue-700 transition-colors">Kelola</a></td>
</tr>
@endforeach
</tbody>
</table>
</div>
<div class="mt-6">
{{ $contents->links() }}
</div>
@endif
</div>
</section>
@endsection
