@extends('layouts.app')
@section('description', 'Detail event lintas role, hanya baca.')
@section('content')
    <div class="flex justify-start mb-6">
        <a class="inline-flex items-center gap-2 px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors"
            href="{{ route('publish-calendar.index') }}">Kembali ke Calendar</a>
    </div>

    <section class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <article class="bg-white border border-gray-200 rounded-xl shadow-sm">
            <div class="px-6 py-4 border-b border-gray-200 flex items-start justify-between">
                <div>
                    <h2 class="text-xl font-bold text-slate-900">{{ $content->title }}</h2>
                    <p class="text-sm text-slate-500 mt-1">{{ $content->content_code }}</p>
                </div>
                <x-status-badge :status="$content->status" />
            </div>
            <dl class="p-6 space-y-4">
                @foreach (['Kampus' => $content->campus?->code, 'Bagian' => $content->section, 'Content Pillar' => $content->pillar?->name, 'Jenis Konten' => $content->type?->name, 'Platform' => $content->platforms->pluck('name')->join(', ')] as $label => $value)
                    <div class="flex justify-between py-2 border-b border-gray-100">
                        <dt class="text-sm font-semibold text-slate-700">{{ $label }}</dt>
                        <dd class="text-sm text-slate-900">
                            @if ($label === 'Kampus')
                                <x-campus-label :campus="$content->campus" size="lg" />
                            @else
                                {{ $value ?: '—' }}
                            @endif
                        </dd>
                    </div>
                @endforeach
                <div class="flex justify-between py-2 border-b border-gray-100">
                    <dt class="text-sm font-semibold text-slate-700">Tanggal Publikasi</dt>
                    <dd class="text-sm text-slate-900">{{ $content->publication_date?->translatedFormat('d F Y') ?? '—' }}
                    </dd>
                </div>
                <div class="flex justify-between py-2 border-b border-gray-100">
                    <dt class="text-sm font-semibold text-slate-700">Deadline Produksi</dt>
                    <dd class="text-sm text-slate-900">
                        {{ $content->production_deadline?->translatedFormat('d F Y') ?? '—' }}</dd>
                </div>
            </dl>
        </article>

        <article class="bg-white border border-gray-200 rounded-xl shadow-sm">
            <div class="px-6 py-4 border-b border-gray-200">
                <h2 class="text-lg font-bold text-slate-900">Tim & Materi</h2>
            </div>
            <div class="p-6 space-y-4">
                <dl class="space-y-4">
                    @foreach (['Content Planner' => $content->planner?->name, 'Task Force' => $content->taskForce?->name, 'Editor' => $content->editor?->name] as $label => $value)
                        <div class="flex justify-between py-2 border-b border-gray-100">
                            <dt class="text-sm font-semibold text-slate-700">{{ $label }}</dt>
                            <dd class="text-sm text-slate-900">{{ $value ?: '—' }}</dd>
                        </div>
                    @endforeach
                    <div class="flex justify-between py-2 border-b border-gray-100">
                        <dt class="text-sm font-semibold text-slate-700">Link Content/Asset</dt>
                        <dd class="text-sm">
                            @if (
                                $content->asset_link &&
                                    in_array(strtolower(parse_url($content->asset_link, PHP_URL_SCHEME) ?? ''), ['http', 'https'], true))
                                <a href="{{ $content->asset_link }}" target="_blank" rel="noopener noreferrer"
                                    class="text-blue-600 hover:underline break-all">{{ $content->asset_link }}</a>
                            @else
                                <span class="text-slate-500">{{ $content->asset_link ?: '—' }}</span>
                            @endif
                        </dd>
                    </div>
                </dl>
                <div class="pt-4">
                    <h3 class="text-sm font-semibold text-slate-700 mb-2">Brief</h3>
                    <p class="text-sm text-slate-600 whitespace-pre-wrap">{{ $content->brief ?: '—' }}</p>
                </div>
            </div>
        </article>
    </section>

    <section class="bg-white border border-gray-200 rounded-xl shadow-sm">
        <div class="px-6 py-4 border-b border-gray-200">
            <h2 class="text-lg font-bold text-slate-900">Riwayat Aktivitas</h2>
        </div>
        <div class="p-6">
            @forelse($activities as $activity)
                <article class="mb-4 pb-4 border-b border-gray-100 last:border-0 last:mb-0 last:pb-0">
                    <div class="flex justify-between items-start mb-2">
                        <strong class="text-sm text-slate-900">{{ $activity->action }}</strong>
                        <time
                            class="text-xs text-slate-500">{{ $activity->created_at->translatedFormat('d M Y H:i') }}</time>
                    </div>
                    <p class="text-sm text-slate-700 mb-1">{{ $activity->properties['description'] ?? '—' }}</p>
                    @if (array_key_exists('new_date', $activity->properties ?? []))
                        <p class="text-sm text-slate-600">{{ $activity->properties['old_date'] ?? '—' }} sampai
                            {{ $activity->properties['new_date'] ?? '—' }}</p>
                    @endif
                    <p class="text-xs text-slate-500 mt-2 flex items-center gap-2">
                        Oleh {{ $activity->actor?->name ?? '—' }} <x-role-badge :role="$activity->actor?->role" />
                    </p>
                </article>
            @empty
                <div class="text-center py-16">
                    <p class="text-slate-500">Belum ada riwayat aktivitas.</p>
                </div>
            @endforelse
        </div>
    </section>
@endsection
