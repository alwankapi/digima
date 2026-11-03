@extends('layouts.app')
@section('description', 'Informasi perencanaan dan produksi bersifat baca-saja. Kirim Link Hasil Edit saat tugas siap direview.')
@section('content')
    @php
        $activeTab = in_array(request('tab'), ['review', 'history'], true) ? request('tab') : 'information';
        $canSubmit = in_array($content->status, [App\ContentStatus::OnProgress, App\ContentStatus::Revision], true);
        $submissionLabel = $content->status === App\ContentStatus::Revision ? 'Kirim Ulang Hasil Revisi' : 'Kirim Tugas untuk Review';
    @endphp
    <div class="flex items-start gap-3 mb-5">
        <a class="inline-flex shrink-0 items-center gap-2 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-gray-50" href="{{ route('my-tasks.index') }}"><x-icon name="back" /> Kembali</a>
        <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tugas Saya · Content Detail</p>
            <h2 class="mt-1 text-xl sm:text-2xl font-bold text-blue-950 break-words">{{ $content->title }}</h2>
            <p class="mt-1 text-xs text-slate-500">{{ $content->content_code }}</p>
        </div>
    </div>
    <section class="mb-4 rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:p-6" aria-label="Ringkasan tugas">
        <div class="flex flex-wrap items-center gap-2">
            <x-campus-label :campus="$content->campus" />
            @foreach ([$content->section ?? 'DIGIMA', $content->pillar?->name, $content->type?->name] as $badge)
                @if ($badge)
                    <span class="rounded-md border border-gray-200 bg-gray-50 px-2 py-1 text-xs font-semibold text-slate-600">{{ $badge }}</span>
                @endif
            @endforeach
            <x-status-badge :status="$content->editorStatus()" />
            <x-content-origin :content="$content" />
        </div>
        <div class="mt-4 flex flex-wrap gap-x-5 gap-y-2 text-xs text-slate-500">
            <span>Content Planner: <strong class="text-slate-700">{{ $content->planner?->name ?? '—' }}</strong></span>
            <span>Editor: <strong class="text-slate-700">{{ $content->editor?->name ?? '—' }}</strong></span>
            <span>Deadline Produksi: <strong class="text-slate-700">{{ $content->production_deadline?->translatedFormat('d F Y') ?? '—' }}</strong></span>
        </div>
    </section>
    <div class="mb-4 flex flex-wrap items-center gap-3 rounded-xl border border-gray-200 bg-white p-4">
        <span class="mr-auto text-xs text-slate-500">Aksi Editor</span>
        <a class="inline-flex items-center gap-2 rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-gray-50" href="{{ route('my-tasks.brief-pdf', ['content' => $content, 'preview' => 1]) }}" target="_blank" rel="noopener"><x-icon name="content-planning" /> Preview Brief PDF</a>
        @if ($canSubmit)
            <a class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700" href="{{ route('my-tasks.edit', $content) }}">{{ $submissionLabel }}</a>
        @endif
    </div>
    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <nav class="flex overflow-x-auto border-b border-gray-200 px-3" aria-label="Tab detail tugas">
            @foreach (['information' => 'Informasi Utama', 'review' => 'Review', 'history' => 'Activity History'] as $tab => $label)
                <a href="{{ route('my-tasks.show', ['content' => $content, 'tab' => $tab]) }}" @if ($activeTab === $tab) aria-current="page" @endif
                    @class(['whitespace-nowrap border-b-2 px-4 py-4 text-sm font-semibold transition-colors', 'border-blue-600 text-blue-600' => $activeTab === $tab, 'border-transparent text-slate-500 hover:bg-gray-50 hover:text-blue-600' => $activeTab !== $tab])>{{ $label }}</a>
            @endforeach
        </nav>
        <div class="p-4 sm:p-6">
            @if ($activeTab === 'information')
                @include('content-planning.detail-information', ['displayStatus' => $content->editorStatus()])
            @elseif ($activeTab === 'review')
                @include('my-tasks.detail-review')
            @else
                @include('my-tasks.detail-history')
            @endif
        </div>
    </section>
@endsection
