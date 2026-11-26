@extends('layouts.app')
@section('description', 'Detail konten jadi dan status publikasi.')
@section('content')
    <div class="flex flex-wrap gap-3 mb-6">
        <a class="inline-flex items-center gap-2 px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors"
            href="{{ route('task-force.index') }}">
            <x-icon name="back" /> Kembali
        </a>
        <button type="button"
            class="inline-flex items-center gap-2 px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors"
            onclick="document.getElementById('rescheduleDialog').showModal()">
            <x-icon name="publish-calendar" /> Ubah Tanggal Publikasi
        </button>
    </div>
    <section class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <article class="bg-white border border-gray-200 rounded-xl shadow-sm">
            <div class="px-6 py-4 border-b border-gray-200 flex items-start justify-between">
                <div>
                    <h2 class="text-xl font-bold text-slate-900">{{ $content->title }}</h2>
                </div>
                <x-status-badge :status="$content->status" />
            </div>
            <dl class="p-6 space-y-4">
                <div class="flex justify-between py-2 border-b border-gray-100">
                    <dt class="text-sm font-semibold text-slate-700">Kampus & Bagian</dt>
                    <dd class="text-sm text-slate-900"><x-campus-label :campus="$content->campus" size="lg" /> · {{ $content->section }}</dd>
                </div>
                <div class="flex justify-between py-2 border-b border-gray-100">
                    <dt class="text-sm font-semibold text-slate-700">Content Pillar & Jenis</dt>
                    <dd class="text-sm text-slate-900">{{ $content->pillar?->name ?? 'Belum dipilih' }} ·
                        {{ $content->type?->name ?? 'Belum dipilih' }}</dd>
                </div>
                <div class="flex justify-between py-2 border-b border-gray-100">
                    <dt class="text-sm font-semibold text-slate-700">Platform</dt>
                    <dd class="text-sm text-slate-900">
                        {{ $content->platforms->pluck('name')->join(', ') ?: 'Belum dipilih' }}</dd>
                </div>
                <div class="flex justify-between py-2 border-b border-gray-100">
                    <dt class="text-sm font-semibold text-slate-700">Tanggal Publikasi</dt>
                    <dd class="text-sm text-slate-900">{{ $content->publication_date->translatedFormat('d F Y') }}</dd>
                </div>
                <div class="flex justify-between py-2 border-b border-gray-100">
                    <dt class="text-sm font-semibold text-slate-700">Link Asset</dt>
                    <dd class="text-sm">
                        @if ($content->asset_link)
                            <a href="{{ $content->asset_link }}" target="_blank" rel="noopener"
                                class="text-blue-600 hover:underline break-all">{{ $content->asset_link }}</a>
                        @else
                            <span class="text-slate-500">—</span>
                        @endif
                    </dd>
                </div>
                @if ($content->task_force_notes ?? $content->brief)
                    <div class="flex justify-between py-2 border-b border-gray-100">
                        <dt class="text-sm font-semibold text-slate-700">Catatan</dt>
                        <dd class="text-sm text-slate-900 whitespace-pre-wrap break-words">
                            {{ $content->task_force_notes ?? $content->brief }}</dd>
                    </div>
                @endif
            </dl>
        </article>
        <article class="bg-white border border-gray-200 rounded-xl shadow-sm">
            <div class="px-6 py-4 border-b border-gray-200">
                <h2 class="text-lg font-bold text-slate-900">Status Publikasi</h2>
            </div>
            <div class="p-6">
                @if ($content->linkUploads->isEmpty())
                    <div class="text-center py-16">
                        <p class="text-slate-500">Belum ada link upload. Admin Social Media akan menambahkan link setelah
                            konten dipublikasikan.</p>
                    </div>
                @else
                    <h3 class="text-sm font-semibold text-slate-700 mb-4">Link Upload</h3>
                    <div class="space-y-3">
                        @foreach ($content->linkUploads as $linkUpload)
                            <div class="p-3 bg-gray-50 rounded-lg">
                                <div class="flex justify-between items-start mb-2">
                                    <strong class="text-sm text-slate-900">{{ $linkUpload->platform->name }}</strong>
                                    <span
                                        class="text-xs px-2 py-1 bg-white border border-gray-200 rounded text-slate-600">{{ $linkUpload->created_at->translatedFormat('d M Y') }}</span>
                                </div>
                                <a href="{{ $linkUpload->link }}" target="_blank" rel="noopener"
                                    class="text-sm text-blue-600 hover:underline break-all block">{{ $linkUpload->link }}</a>
                                <p class="text-xs text-slate-500 mt-2">Diupload oleh {{ $linkUpload->uploader->name }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </article>
    </section>
    @if ($activities->isNotEmpty())
        <section class="bg-white border border-gray-200 rounded-xl shadow-sm">
            <div class="px-6 py-4 border-b border-gray-200">
                <h2 class="text-lg font-bold text-slate-900">Riwayat Aktivitas</h2>
            </div>
            <div class="p-6">
                <div class="space-y-3">
                    @foreach ($activities as $activity)
                        <div class="p-3 border-l-4 border-blue-500 bg-gray-50">
                            <div class="flex justify-between items-start mb-1">
                                <strong class="text-sm text-slate-900">{{ $activity->action }}</strong>
                                <time
                                    class="text-xs text-slate-500">{{ $activity->created_at->translatedFormat('d M Y H:i') }}</time>
                            </div>
                            <p class="text-sm text-slate-700">{{ $activity->properties['description'] ?? '' }}</p>
                            <p class="text-xs text-slate-500 mt-1">Oleh {{ $activity->actor->name }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <dialog id="rescheduleDialog" class="editor-form fixed inset-0 m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-md overflow-y-auto rounded-xl border border-gray-300 p-0 backdrop:bg-black/50">
        <div class="px-6 py-4 border-b border-gray-200">
            <h2 class="text-xl font-bold text-slate-900">Ubah Tanggal Publikasi</h2>
        </div>
        <form method="POST" action="{{ route('publish-calendar.reschedule', $content) }}" class="p-6">
            @csrf
            <div class="space-y-2">
                <label class="block text-sm font-semibold text-slate-700">Tanggal Publikasi Baru</label>
                <input type="date" name="publication_date" value="{{ $content->publication_date?->format('Y-m-d') }}"
                    required
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
            </div>
            <div class="form-actions flex items-center justify-end gap-3 mt-6">
                <button type="button"
                    class="px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors"
                    onclick="document.getElementById('rescheduleDialog').close()">Batal</button>
                <button type="submit"
                    class="px-6 py-2 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-colors">Simpan</button>
            </div>
        </form>
    </dialog>
@endsection
