@extends('layouts.app')
@section('description', 'Informasi perencanaan dan produksi bersifat baca-saja. Kirim Link Hasil Edit saat tugas siap direview.')
@section('content')
    <div data-workspace-region="detail" data-workspace-content="{{ $content->id }}">
    @php
        $activeTab = in_array(request('tab'), ['review', 'history'], true) ? request('tab') : 'information';
        $canSubmit = in_array($content->status, [App\ContentStatus::OnProgress, App\ContentStatus::Revision], true);
        $submissionLabel = $content->status === App\ContentStatus::Revision ? 'Kirim Ulang Hasil Revisi' : 'Kirim Tugas untuk Review';
    @endphp
    <div class="flex flex-wrap gap-3 mb-6" data-content-detail="{{ $content->id }}">
        <a class="inline-flex items-center gap-2 px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors" href="{{ route('my-tasks.index') }}"><x-icon name="back" /> Kembali</a>
        @if ($canSubmit)
            <a class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-colors" href="{{ route('my-tasks.edit', $content) }}">{{ $submissionLabel }}</a>
        @endif
        <a class="inline-flex items-center gap-2 px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors" href="{{ route('my-tasks.brief-pdf', ['content' => $content, 'preview' => 1]) }}" target="_blank" rel="noopener"><x-icon name="content-planning" /> Preview Brief PDF</a>
    </div>
    @include('content-planning.detail-summary', ['displayStatus' => $content->editorStatus()])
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
    </div>
@endsection
