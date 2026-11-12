@extends('layouts.app')

@section('description', 'Pantau konten jadi yang Anda kelola dan jadwal publikasi mendatang.')

@section('content')
    <div class="space-y-4">

        <header class="flex flex-col justify-between gap-4 lg:flex-row lg:items-start">
            <div>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-blue-950">Dashboard</h1>
                <p class="mt-2 text-sm text-slate-500">Ringkasan konten jadi, status publikasi, dan aktivitas terkini.</p>
            </div>
            <div class="flex items-center gap-3 rounded-xl border border-gray-200 bg-white px-4 py-3">
                <span class="rounded-lg bg-teal-50 p-2 text-teal-600"><x-icon name="finished-content" /></span>
                <div><p class="text-[10px] text-slate-500">Ringkasan konten · seluruh periode</p><p class="mt-1 text-xs font-bold text-blue-950">{{ now()->translatedFormat('d F Y') }}</p></div>
            </div>
        </header>

        <div class="grid grid-cols-2 gap-3 lg:grid-cols-3 xl:grid-cols-6">
            @foreach ([
                'total' => ['Total Konten', 'Semua konten yang Anda submit', 'finished-content', 'bg-teal-50 text-teal-600', null],
                'done' => ['Siap Publikasi', 'Status Done, siap dijadwalkan', 'done', 'bg-blue-50 text-blue-600', ['status' => 'done']],
                'scheduled' => ['Terjadwal', 'Status Scheduled, menunggu publikasi', 'publish-calendar', 'bg-violet-50 text-violet-600', ['status' => 'scheduled']],
                'uploaded' => ['Sudah Diunggah', 'Status Uploaded, proses selesai', 'publication', 'bg-emerald-50 text-emerald-600', ['status' => 'uploaded']],
                'upcoming' => ['7 Hari Kedepan', 'Publikasi dalam 7 hari', 'deadline', 'bg-amber-50 text-amber-600', null],
                'overdue' => ['Lewat Jadwal', 'Jadwal publikasi sudah lewat', 'overdue', 'bg-red-50 text-red-600', null],
            ] as $key => [$label, $description, $icon, $color, $filters])
                @php
                    $url = $filters ? route('task-force.index', $filters) : route('task-force.index');
                @endphp
                <a href="{{ $url }}" class="block rounded-xl border border-gray-200 bg-white p-4 shadow-sm transition-all hover:border-teal-300 hover:shadow-md focus-visible:ring-2 focus-visible:ring-teal-600 sm:p-5">
                    <span class="inline-flex rounded-lg p-2 {{ $color }}"><x-icon :name="$icon" /></span>
                    <p class="mt-3 text-xs font-semibold text-slate-500">{{ $label }}</p>
                    <p class="mt-1 text-3xl font-extrabold tracking-tight text-blue-950">{{ $dashboardData['counts'][$key] }}</p>
                    <p class="mt-2 text-xs text-slate-500">{{ $description }}</p>
                </a>
            @endforeach
        </div>

        @if ($dashboardData['counts']['overdue'] > 0)
            <aside class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 p-4">
                <span class="rounded-lg bg-red-100 p-2 text-red-700"><x-icon name="overdue" /></span>
                <div>
                    <h2 class="text-xs font-bold text-red-900">Perhatian — Konten Lewat Jadwal</h2>
                    <p class="mt-1 text-xs text-red-900">{{ $dashboardData['counts']['overdue'] }} konten melewati tanggal publikasi. Periksa status dan koordinasikan dengan Admin Social Media untuk penjadwalan ulang.</p>
                    <div class="mt-3 flex flex-wrap gap-4 text-xs font-semibold">
                        <a href="{{ route('publish-calendar.index') }}" class="text-red-700 hover:underline">Buka Publish Calendar →</a>
                    </div>
                </div>
            </aside>
        @endif


        @if ($dashboardData['counts']['upcoming'] > 0)
            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Publikasi Mendatang</h2>
                        <p class="mt-1 text-xs text-slate-500">Konten dengan jadwal publikasi dalam 7 hari ke depan.</p>
                    </div>
                    <a href="{{ route('publish-calendar.index') }}" class="shrink-0 text-xs font-semibold text-teal-600 hover:underline">Lihat Kalender →</a>
                </div>
                <div class="mt-5 space-y-3">
                    @forelse ($dashboardData['upcoming'] as $content)
                        <a href="{{ route('task-force.show', $content) }}" class="flex flex-col gap-3 rounded-lg border border-gray-200 p-4 transition hover:border-teal-300 hover:bg-teal-50/50 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <span class="inline-flex items-center gap-1 rounded-md bg-gray-100 px-2 py-0.5 font-semibold text-gray-700">
                                        <x-icon name="publish-calendar" class="size-3" />
                                        {{ $content->publication_date?->translatedFormat('d M Y') ?? 'Belum dijadwalkan' }}
                                    </span>
                                    @if ($content->campus)
                                        <span class="rounded-md bg-blue-50 px-2 py-0.5 font-semibold text-blue-700">{{ $content->campus->code }}</span>
                                    @endif
                                    @if ($content->status)
                                        <span class="rounded-md px-2 py-0.5 font-semibold @if($content->status === \App\ContentStatus::Scheduled) bg-violet-50 text-violet-700 @elseif($content->status === \App\ContentStatus::Done) bg-blue-50 text-blue-700 @else bg-gray-50 text-gray-700 @endif">{{ $content->status->label() }}</span>
                                    @endif
                                </div>
                                <h3 class="mt-2 text-sm font-bold text-slate-900">{{ $content->title }}</h3>
                                @if ($content->platforms->isNotEmpty())
                                    <div class="mt-2 flex flex-wrap gap-1.5">
                                        @foreach ($content->platforms->take(5) as $platform)
                                            <span class="inline-flex items-center gap-1 rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">{{ $platform->name }}</span>
                                        @endforeach
                                        @if ($content->platforms->count() > 5)
                                            <span class="inline-flex items-center gap-1 rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">+{{ $content->platforms->count() - 5 }}</span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                            <div class="shrink-0 text-xs text-slate-500">
                                <span class="hidden sm:inline">{{ $content->publication_date?->diffForHumans() ?? 'Belum terjadwal' }}</span>
                            </div>
                        </a>
                    @empty
                        <div class="py-8 text-center">
                            <span class="mx-auto inline-flex rounded-full bg-gray-100 p-3 text-gray-400"><x-icon name="publish-calendar" class="size-6" /></span>
                            <p class="mt-3 text-sm font-semibold text-gray-900">Tidak ada publikasi mendatang</p>
                            <p class="mt-1 text-xs text-gray-500">Belum ada konten terjadwal dalam 7 hari ke depan.</p>
                        </div>
                    @endforelse
                </div>
            </section>

        <div class="grid gap-4 lg:grid-cols-2">
            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Distribusi per Kampus</h2>
                        <p class="mt-1 text-xs text-slate-500">Jumlah konten berdasarkan kampus.</p>
                    </div>
                </div>
                <div class="mt-5 space-y-3">
                    @forelse ($dashboardData['campusCounts']->take(5) as $campusId => $data)
                        <div class="flex items-center gap-3">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="truncate text-xs font-semibold text-slate-700" title="{{ $data['campus']->name ?? 'Unknown' }}">{{ $data['campus']->code ?? 'N/A' }}</span>
                                    <span class="text-xs font-bold text-slate-900">{{ $data['count'] }}</span>
                                </div>
                                <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-gray-100">
                                    <div class="h-full rounded-full bg-teal-600 transition-all" style="width: {{ $dashboardData['counts']['total'] > 0 ? ($data['count'] / $dashboardData['counts']['total'] * 100) : 0 }}%"></div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="py-8 text-center">
                            <span class="mx-auto inline-flex rounded-full bg-gray-100 p-3 text-gray-400"><x-icon name="finished-content" class="size-6" /></span>
                            <p class="mt-3 text-sm font-semibold text-gray-900">Belum ada konten</p>
                            <p class="mt-1 text-xs text-gray-500">Submit konten jadi untuk mulai.</p>
                        </div>
                    @endforelse
                </div>
            </section>

            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Konten Terkini</h2>
                        <p class="mt-1 text-xs text-slate-500">Aktivitas dan pembaruan terakhir.</p>
                    </div>
                    <a href="{{ route('task-force.index') }}" class="shrink-0 text-xs font-semibold text-teal-600 hover:underline">Lihat Semua →</a>
                </div>
                <div class="mt-5 space-y-3">
                    @forelse ($dashboardData['recent'] as $content)
                        <a href="{{ route('task-force.show', $content) }}" class="block rounded-lg border border-gray-200 p-3 transition hover:border-teal-300 hover:bg-teal-50/50">
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                @if ($content->campus)
                                    <span class="rounded-md bg-blue-50 px-2 py-0.5 font-semibold text-blue-700">{{ $content->campus->code }}</span>
                                @endif
                                @if ($content->status)
                                    <span class="rounded-md px-2 py-0.5 font-semibold @if($content->status === \App\ContentStatus::Uploaded) bg-emerald-50 text-emerald-700 @elseif($content->status === \App\ContentStatus::Scheduled) bg-violet-50 text-violet-700 @elseif($content->status === \App\ContentStatus::Done) bg-blue-50 text-blue-700 @else bg-gray-50 text-gray-700 @endif">{{ $content->status->label() }}</span>
                                @endif
                            </div>
                            <h3 class="mt-2 text-sm font-semibold text-slate-900 line-clamp-1">{{ $content->title }}</h3>
                            <div class="mt-2 flex items-center gap-3 text-xs text-slate-500">
                                @if ($content->publication_date)
                                    <span class="inline-flex items-center gap-1">
                                        <x-icon name="publish-calendar" class="size-3" />
                                        {{ $content->publication_date->translatedFormat('d M Y') }}
                                    </span>
                                @endif
                                <span class="inline-flex items-center gap-1">
                                    <x-icon name="activity-history" class="size-3" />
                                    {{ $content->updated_at->diffForHumans() }}
                                </span>
                            </div>
                        </a>
                    @empty
                        <div class="py-8 text-center">
                            <span class="mx-auto inline-flex rounded-full bg-gray-100 p-3 text-gray-400"><x-icon name="finished-content" class="size-6" /></span>
                            <p class="mt-3 text-sm font-semibold text-gray-900">Belum ada konten</p>
                            <p class="mt-1 text-xs text-gray-500">Konten yang Anda submit akan muncul di sini.</p>
                            <a href="{{ route('task-force.create') }}" class="mt-4 inline-flex items-center gap-2 rounded-lg bg-teal-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-teal-700"><x-icon name="plus" class="size-4" /> Submit Konten Jadi</a>
                        </div>
                    @endforelse
                </div>
            </section>
        </div>

        @endif


        @if ($recentActivities->isNotEmpty())
            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-bold text-slate-900">Aktivitas Terkini</h2>
                <p class="mt-1 text-xs text-slate-500">Riwayat aktivitas dan perubahan pada konten Anda.</p>
                <div class="mt-5 space-y-3">
                    @foreach ($recentActivities as $activity)
                        <div class="flex items-start gap-3 text-xs">
                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-teal-200 bg-teal-50">
                                <span class="font-bold uppercase text-teal-700">{{ $activity->actor?->initials() ?? '?' }}</span>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-slate-900">
                                    <span class="font-semibold">{{ $activity->actor?->name ?? 'Unknown' }}</span>
                                    <span class="text-slate-600">{{ $activity->description ?? $activity->action }}</span>
                                </p>
                                <p class="mt-0.5 text-slate-500">{{ $activity->created_at->diffForHumans() }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection


