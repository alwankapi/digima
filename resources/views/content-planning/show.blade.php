@extends('layouts.app')
@section('description', 'Detail perencanaan dan progres produksi konten.')
@section('content')
    <div class="flex justify-end gap-3 mb-6">
        @if (in_array($content->section, ['DIGIMA', null], true) && $content->status === \App\ContentStatus::ToDo)
            <form method="POST" action="{{ route('content-planning.filmed', $content) }}">
                @csrf
                <button
                    class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-colors">
                    <x-icon name="camera" /> Tandai Sudah Syuting
                </button>
            </form>
        @endif
        @if ($content->status !== \App\ContentStatus::Canceled)
            <form method="POST" action="{{ route('content-planning.cancel', $content) }}"
                onsubmit="return confirm('Batalkan konten ini?')">
                @csrf
                <button
                    class="inline-flex items-center gap-2 px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors">
                    <x-icon name="canceled" /> Batalkan Konten
                </button>
            </form>
        @endif
    </div>

    <div class="flex flex-wrap gap-3 mb-6">
        @php
            $backUrl = auth()->user()->role === \App\UserRole::SuperAdmin
                ? route('super-admin.dashboard')
                : route('content-planning.index');
        @endphp

        <a class="inline-flex items-center gap-2 px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors"
            href="{{ $backUrl }}">
            <x-icon name="back" /> Kembali
        </a>
        <a class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-colors"
            href="{{ route('content-planning.edit', $content) }}">
            <x-icon name="edit" /> Edit Konten
        </a>
        <a class="inline-flex items-center gap-2 px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors"
            href="{{ route('content-planning.brief-pdf', $content) }}">
            <x-icon name="content-planning" /> Unduh Brief PDF
        </a>
        <a class="inline-flex items-center gap-2 px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors"
            href="{{ route('content-planning.brief-pdf', ['content' => $content, 'preview' => 1]) }}" target="_blank" rel="noopener">
            <x-icon name="content-planning" /> Preview Brief PDF
        </a>
        @if (in_array($content->status, [App\ContentStatus::Done, App\ContentStatus::Scheduled, App\ContentStatus::Uploaded]))
            <button type="button"
                class="inline-flex items-center gap-2 px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors"
                onclick="document.getElementById('rescheduleDialog').showModal()">
                <x-icon name="publish-calendar" /> Ubah Tanggal
            </button>
        @endif
    </div>

    <section class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <article class="bg-white border border-gray-200 rounded-xl shadow-sm">
            <div class="px-6 py-4 border-b border-gray-200 flex items-start justify-between">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <x-priority-badge :content="$content" />
                        <h2 class="text-xl font-bold text-slate-900">{{ $content->title }}</h2>
                    </div>
                    <x-content-origin :content="$content" />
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
                    <dt class="text-sm font-semibold text-slate-700">Tanggal Dibuat</dt>
                    <dd class="text-sm text-slate-900">{{ $content->created_at?->translatedFormat('d F Y H:i') ?? '—' }}</dd>
                </div>
            </dl>
        </article>

        <article class="bg-white border border-gray-200 rounded-xl shadow-sm">
            <div class="px-6 py-4 border-b border-gray-200">
                <h2 class="text-lg font-bold text-slate-900">Produksi</h2>
            </div>
            <div class="p-6 space-y-4">
                <p class="text-sm"><strong class="font-semibold text-slate-700">Talent:</strong> <span
                        class="text-slate-900">{{ $content->talent?->name ?? '—' }}</span></p>
                <p class="text-sm"><strong class="font-semibold text-slate-700">Editor:</strong> <x-person
                        :user="$content->editor" /></p>
                <p class="text-xs text-slate-500">
                    @if ($content->section === 'Marcom')
                        Marcom tidak menggunakan assignment Editor.
                    @elseif($content->editor)
                        Editor ID {{ $content->editor_id }} · {{ $content->editor->email }}. Konten tersedia di Tugas Saya
                        milik Editor tersebut.
                    @else
                        Konten belum menjadi tugas Editor. Pilih Editor saat membuat konten, atau assign pada status
                        Filmed/On Progress.
                    @endif
                </p>
                @if (
                    $content->section !== 'Marcom' &&
                        in_array($content->status, [\App\ContentStatus::Filmed, \App\ContentStatus::OnProgress]))
                    <form method="POST" action="{{ route('content-planning.assign', $content) }}"
                        class="mt-4 pt-4 border-t border-gray-200">
                        @csrf
                        <label for="editor_id"
                            class="block text-sm font-semibold text-slate-700 mb-2">{{ $content->editor_id ? 'Reassign' : 'Assign' }}
                            Editor:</label>
                        <div class="flex gap-2">
                            <select name="editor_id" id="editor_id" required
                                class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                @foreach ($editors as $editor)
                                    <option value="{{ $editor->id }}" @selected($editor->id === $content->editor_id)>{{ $editor->name }}
                                    </option>
                                @endforeach
                            </select>
                            <button type="submit"
                                class="px-4 py-2 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-colors">{{ $content->editor_id ? 'Reassign' : 'Assign' }}</button>
                        </div>
                        @if ($content->status === \App\ContentStatus::Filmed)
                            <p class="text-xs text-slate-500 mt-2">Status akan berubah menjadi On Progress saat Editor
                                pertama kali di-assign.</p>
                        @endif
                    </form>
                @endif
                <div class="pt-4 border-t border-gray-200">
                    <strong class="block text-sm font-semibold text-slate-700 mb-2">Brief:</strong>
                    <p class="text-sm text-slate-600">{{ $content->brief ?: 'Belum ada brief.' }}</p>
                </div>
            </div>
        </article>
    </section>

    @if ($content->section !== 'Marcom')
        <section class="bg-white border border-gray-200 rounded-xl shadow-sm">
            <nav class="p-6 flex gap-3 border-b border-gray-200" aria-label="Tab detail konten">
                <a class="px-4 py-2 bg-blue-600 text-white rounded-lg font-semibold"
                    href="{{ route('content-planning.show', $content) }}" aria-current="page">Informasi Konten</a>
                @if (in_array($content->status, [App\ContentStatus::ForReview, App\ContentStatus::Revision]))
                    <a class="px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors"
                        href="{{ route('content-planning.review.show', $content) }}">Review</a>
                @endif
            </nav>
            <div class="p-6">
                @include('content-planning.production-delivery')
                @include('content-planning.review-history')
            </div>
        </section>
    @endif
    @include('content-planning.review-decision')

    <dialog id="rescheduleDialog" class="rounded-lg border border-gray-200 p-0 max-w-md">
        <div class="px-6 py-4 border-b border-gray-200">
            <h2 class="text-xl font-bold text-slate-900">Ubah Tanggal Publikasi</h2>
        </div>
        <form method="POST" action="{{ route('publish-calendar.reschedule', $content) }}" class="p-6">
            @csrf
            <div class="space-y-2 mb-6">
                <label class="block text-sm font-semibold text-slate-700">Tanggal Publikasi Baru</label>
                <input type="date" name="publication_date" value="{{ $content->publication_date?->format('Y-m-d') }}"
                    required
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
            </div>
            <div class="flex items-center justify-end gap-3">
                <button type="button"
                    class="px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors"
                    onclick="document.getElementById('rescheduleDialog').close()">Batal</button>
                <button type="submit"
                    class="px-4 py-2 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-colors">Simpan</button>
            </div>
        </form>
    </dialog>
@endsection
