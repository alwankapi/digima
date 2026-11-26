@extends('layouts.app')
@section('description', 'Detail perencanaan dan progres produksi konten.')
@section('content')
    <div data-workspace-region="detail" data-workspace-content="{{ $content->id }}">
    <div class="flex flex-wrap gap-2.5 justify-end mb-6">
        @if (in_array($content->section, ['DIGIMA', null], true) && $content->status === \App\ContentStatus::ToDo)
            <form method="POST" action="{{ route('content-planning.filmed', $content) }}">
                @csrf
                <button
                    class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-colors min-h-11">
                    <x-icon name="camera" /> Tandai Sudah Syuting
                </button>
            </form>
        @endif
        @if (auth()->id() === $content->planner_id)
            @if ($content->status !== \App\ContentStatus::Canceled)
                <button type="button" onclick="document.getElementById('cancel-content-{{ $content->id }}').showModal()"
                    class="inline-flex items-center gap-2 px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors min-h-11">
                    <x-icon name="canceled" /> Batalkan Konten
                </button>
                @include('content-planning._cancel-dialog')
            @else
                <form method="POST" action="{{ route('content-planning.reactivate', $content) }}" onsubmit="return confirm('Aktifkan kembali konten ke status sebelum dibatalkan?')">
                    @csrf
                    <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 font-semibold text-white hover:bg-blue-700">Reaktivasi Konten</button>
                </form>
            @endif
        @endif
    </div>

    <div class="flex flex-wrap gap-2.5 mb-6">
        @php
            $backUrl =
                auth()->user()->role === \App\UserRole::SuperAdmin
                    ? route('super-admin.dashboard')
                    : route('content-planning.index');
        @endphp

        <a class="inline-flex items-center gap-2 px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors min-h-11"
            href="{{ $backUrl }}">
            <x-icon name="back" /> Kembali
        </a>
        <a class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-colors min-h-11"
            href="{{ route('content-planning.edit', $content) }}">
            <x-icon name="edit" /> Edit Konten
        </a>
        <button type="button"
            class="inline-flex items-center gap-2 px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors min-h-11"
            data-open-pdf-preview>
            <x-icon name="content-planning" /> Cetak PDF
        </button>
        @if (in_array($content->status, [App\ContentStatus::Done, App\ContentStatus::Scheduled, App\ContentStatus::Uploaded]))
            <button type="button"
                class="inline-flex items-center gap-2 px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors min-h-11"
                onclick="document.getElementById('rescheduleDialog').showModal()">
                <x-icon name="publish-calendar" /> Ubah Tanggal
            </button>
        @endif
    </div>

    @php
        $activeTab = in_array(request('tab'), ['review', 'history'], true) ? request('tab') : 'information';
        if ($errors->hasAny(['revision_notes', 'review_timestamp', 'decision'])) {
            $activeTab = 'review';
        }
    @endphp
    @include('content-planning.detail-summary')
    <section class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
        <nav class="flex overflow-x-auto border-b border-gray-200 px-3" aria-label="Tab detail konten">
            @foreach (['information' => 'Informasi Utama', 'review' => 'Review', 'history' => 'Activity History'] as $tab => $label)
                <a href="{{ request()->url() }}?tab={{ $tab }}"
                    @if ($activeTab === $tab) aria-current="page" @endif
                    @class([
                        'whitespace-nowrap border-b-2 px-4 py-4 text-sm font-semibold transition-colors',
                        'border-blue-600 text-blue-600' => $activeTab === $tab,
                        'border-transparent text-slate-500 hover:text-blue-600 hover:bg-gray-50' =>
                            $activeTab !== $tab,
                    ])>{{ $label }}</a>
            @endforeach
        </nav>
        <div class="p-4 sm:p-6">
            @if ($activeTab === 'information')
                @include('content-planning.detail-information')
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
            @elseif ($activeTab === 'review')
                @if (in_array($content->section, ['Marcom', 'Task Force'], true))
                    <div class="rounded-xl border border-dashed border-gray-300 bg-gray-50 p-10 text-center">
                        <h3 class="font-semibold text-slate-900">Konten ini tidak melalui review internal.</h3>
                        <p class="mt-2 text-sm text-slate-500">Konten {{ $content->section }} menggunakan jalur publikasi
                            khusus.</p>
                    </div>
                @else
                    @include('content-planning.detail-review')
                    @include('content-planning.review-decision')
                @endif
            @else
                <h3 class="font-bold text-slate-900 mb-5">Activity History</h3>
                @forelse ($activities as $activity)
                    <article class="relative ml-2 border-l border-gray-200 pb-5 pl-6 last:border-transparent last:pb-0">
                        <span
                            class="absolute -left-1.5 top-1 h-3 w-3 rounded-full border-2 border-white bg-blue-600"></span>
                        <div class="rounded-lg border border-gray-200 p-4">
                            <h4 class="font-semibold text-sm text-slate-900">
                                {{ str_replace('_', ' ', ucfirst($activity->action)) }}</h4>
                            <p class="mt-2 text-sm text-slate-600">
                                {{ $activity->actor?->name ?? 'Pengguna tidak tersedia' }}</p>
                            @if ($activity->properties['comment'] ?? null)
                                <p class="mt-2 text-sm text-slate-600 whitespace-pre-wrap break-words">
                                    {{ $activity->properties['comment'] }}</p>
                            @endif
                            <time class="mt-2 block text-xs text-slate-500"
                                datetime="{{ $activity->created_at->toIso8601String() }}">{{ $activity->created_at->translatedFormat('d F Y H:i') }}</time>
                        </div>
                    </article>
                @empty
                    <p
                        class="rounded-lg border border-dashed border-gray-300 bg-gray-50 p-8 text-center text-sm text-slate-500">
                        Belum ada aktivitas konten.</p>
                @endforelse
            @endif
        </div>
    </section>

    <dialog id="rescheduleDialog" class="fixed inset-0 m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-md overflow-y-auto rounded-xl border border-gray-300 p-0 backdrop:bg-black/50">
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

    <dialog
        class="fixed inset-0 m-auto border border-gray-200 rounded-xl max-w-4xl w-[calc(100%-32px)] p-0 shadow-lg backdrop:bg-blue-950/40"
        id="pdfPreviewDialog" aria-labelledby="pdfPreviewTitle">
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200">
            <h2 id="pdfPreviewTitle" class="text-xl font-bold text-slate-900">Preview Brief PDF</h2>
            <button type="button"
                class="text-slate-500 hover:text-slate-700 transition-colors"
                data-close-dialog
                aria-label="Tutup">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
        <div class="p-6">
            <iframe src="{{ route('content-planning.brief-pdf', ['content' => $content, 'preview' => 1]) }}"
                class="w-full border border-gray-300 rounded-lg"
                style="height: 50vh;">
            </iframe>
            <div class="flex items-center justify-end gap-3 mt-4">
                <button type="button"
                    class="inline-flex gap-2 items-center justify-center border border-gray-300 rounded-lg bg-white min-h-10 px-4 text-sm font-semibold text-slate-600 hover:bg-gray-50"
                    data-close-dialog>
                    Tutup
                </button>
                <a href="{{ route('content-planning.brief-pdf', $content) }}"
                    class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-colors"
                    download>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    Unduh PDF
                </a>
            </div>
        </div>
    </dialog>
    </div>
@endsection
