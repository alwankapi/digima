@include('content-planning.detail-review', ['displayStatus' => $content->editorStatus()])
@if ($canSubmit)
    <div class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-gray-200 bg-gray-50 p-4">
        <p class="text-sm text-slate-600">Baca feedback, siapkan hasil pekerjaan, lalu kirim link untuk review.</p>
        <a href="{{ route('my-tasks.edit', $content) }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">{{ $submissionLabel }}</a>
    </div>
@endif
