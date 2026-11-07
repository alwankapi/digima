@extends('layouts.app')

@section('description', 'Pantau progres konten, beban kerja Editor, dan deadline produksi.')

@section('content')
    @php
        $statusColors = [
            'To Do' => '#97A3B6',
            'Filmed' => '#6FA6F4',
            'On Progress' => '#49A4E3',
            'For Review' => '#EAA13B',
            'Revision' => '#E97A35',
            'Done' => '#55B685',
            'Scheduled' => '#8364EE',
            'Uploaded' => '#54B5A6',
            'Canceled' => '#DD524C',
            'Approved' => '#7CC54F',
        ];
        $kpiFilters = [
            'Total Konten' => [],
            'On Progress' => ['status' => 'on-progress'],
            'Menunggu Review' => ['status' => 'for-review'],
            'Revision' => ['status' => 'revision'],
            'Deadline Mendekat' => ['scope' => 'due-soon'],
            'Overdue' => ['scope' => 'overdue'],
        ];
        $kpiStatusLabels = [
            'On Progress' => 'On Progress',
            'Menunggu Review' => 'For Review',
            'Revision' => 'Revision',
        ];
    @endphp
    <div class="space-y-4">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Operational Workspace</p>
                <h2 class="mt-1 text-2xl font-bold text-slate-900">Content Planner</h2>
                <p class="mt-1 text-sm text-slate-500">Ringkasan konten yang Anda kelola dan tindak lanjut produksi.</p>
            </div>
            <div class="flex items-center gap-3 rounded-xl border border-gray-200 bg-white px-4 py-3">
                <span class="rounded-lg bg-blue-50 p-2 text-blue-600"><x-icon name="publish-calendar" /></span>
                <div><p class="text-xs text-slate-500">Seluruh periode · diperbarui hari ini</p><p class="text-sm font-semibold text-slate-900">{{ now()->translatedFormat('d F Y') }}</p></div>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3 md:grid-cols-3 2xl:grid-cols-6">
            @foreach ($dashboardData['plannerCounts'] as $label => $count)
                <a href="{{ route('content-planning.index', $kpiFilters[$label]) }}" aria-label="{{ $label }}: {{ $count }} konten" class="block rounded-xl border border-gray-200 bg-white p-4 shadow-sm transition-shadow hover:shadow-md focus-visible:ring-2 focus-visible:ring-blue-600">
                    @if (isset($kpiStatusLabels[$label]))
                        <span class="inline-flex rounded-lg bg-[var(--status-color)]/10 p-2 text-[var(--status-color)]" style="--status-color: {{ $statusColors[$kpiStatusLabels[$label]] }}"><x-icon name="content-planning" /></span>
                    @else
                        <span class="inline-flex rounded-lg p-2 {{ $label === 'Overdue' ? 'bg-red-100 text-red-600' : 'bg-blue-50 text-blue-600' }}"><x-icon name="{{ $label === 'Overdue' ? 'overdue' : 'content-planning' }}" /></span>
                    @endif
                    <p class="mt-3 text-xs font-semibold text-slate-500">{{ $label }}</p>
                    <p class="mt-1 text-3xl font-bold text-slate-900">{{ $count }}</p>
                    <p class="mt-2 text-xs text-slate-500">{{ $label === 'Deadline Mendekat' ? 'Hari ini hingga 7 hari ke depan' : ($label === 'Overdue' ? 'Deadline lewat, belum selesai' : 'Konten yang Anda kelola') }}</p>
                </a>
            @endforeach
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <section class="min-w-0 rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-bold text-slate-900">Distribusi Status Konten</h2>
                <p class="mt-1 text-xs text-slate-500">Jumlah konten menurut status workflow, seluruh periode.</p>
                <div class="mt-5 space-y-3">
                    @foreach ($contentStatusChart['categories'] as $index => $status)
                        <div class="flex items-center gap-3 text-xs">
                            <span class="w-24 shrink-0 text-slate-600">{{ $status }}</span>
                            <progress class="h-2 w-full overflow-hidden rounded-full accent-[var(--status-color)] [&::-moz-progress-bar]:bg-[var(--status-color)] [&::-webkit-progress-bar]:bg-gray-100 [&::-webkit-progress-value]:bg-[var(--status-color)]" style="--status-color: {{ $statusColors[$status] ?? '#97A3B6' }}" value="{{ $contentStatusChart['data'][$index] }}" max="{{ max(1, ...$contentStatusChart['data']) }}" aria-label="{{ $status }}"></progress>
                            <span class="w-6 text-right font-bold text-slate-900">{{ $contentStatusChart['data'][$index] }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="mt-5 border-t border-gray-100 pt-3 text-xs text-slate-500">Overdue dan Priority bukan status workflow.</div>
            </section>
            <section class="min-w-0 rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-bold text-slate-900">Beban Kerja Editor</h2>
                <p class="mt-1 text-xs text-slate-500">Penugasan Editor pada konten yang Anda kelola.</p>
                <div class="mt-5 space-y-5">
                    @forelse ($dashboardData['editorWorkloads'] as $contents)
                        @php
                            $editorName = $contents->first()->editor?->name ?? 'Editor tidak tersedia';
                            $editorInitials = collect(explode(' ', $editorName))->filter()->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('');
                            $statusGroups = $contents->groupBy(fn ($content) => $content->status->label());
                        @endphp
                        <div class="grid grid-cols-[minmax(0,7rem)_minmax(0,1fr)_1.5rem] items-center gap-x-3 gap-y-2 sm:grid-cols-[minmax(0,9rem)_minmax(0,1fr)_1.5rem]">
                            <div class="flex min-w-0 items-center gap-2">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-blue-200 bg-blue-100 text-xs font-bold uppercase text-blue-800" aria-hidden="true">{{ $editorInitials }}</span>
                                <span class="truncate text-xs font-semibold text-slate-700" title="{{ $editorName }}">{{ $editorName }}</span>
                            </div>
                            <div class="flex h-3.5 overflow-hidden rounded-full bg-slate-900" aria-hidden="true">
                                @foreach ($contentStatusChart['categories'] as $status)
                                    @if ($statusGroups->has($status))
                                        <span class="h-full shrink-0 bg-[var(--status-color)]" style="width: {{ $statusGroups[$status]->count() / $contents->count() * 100 }}%; --status-color: {{ $statusColors[$status] ?? '#97A3B6' }}" title="{{ $status }}: {{ $statusGroups[$status]->count() }}"></span>
                                    @endif
                                @endforeach
                            </div>
                            <strong class="text-right text-xs text-slate-900"><span class="sr-only">Total penugasan: </span>{{ $contents->count() }}</strong>
                            <div class="col-start-2 col-end-4 flex flex-wrap gap-x-2 gap-y-1 text-xs text-slate-500">
                                @foreach ($contentStatusChart['categories'] as $status)
                                    @if ($statusGroups->has($status))
                                        <span>{{ $status }}: {{ $statusGroups[$status]->count() }}</span>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <p class="rounded-lg border border-dashed border-gray-200 p-8 text-center text-sm text-slate-500">Belum ada Editor yang ditugaskan.</p>
                    @endforelse
                </div>
                <div class="mt-5 flex flex-wrap gap-4 border-t border-gray-100 pt-3 text-xs text-slate-500">
                    @foreach ($contentStatusChart['categories'] as $status)
                        <span class="flex items-center gap-2">
                            <span class="inline-block h-2 w-2 rounded-sm" style="background-color: {{ $statusColors[$status] ?? '#97A3B6' }}"></span>
                            {{ $status }}
                        </span>
                    @endforeach
                </div>
            </section>
        </div>

        @include('dashboard.planner-details')

        @if ($recentActivities && $recentActivities->isNotEmpty())
            <section aria-labelledby="planner-activity-heading" class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="flex items-center gap-2.5 border-b border-gray-100 px-4 py-3">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500"><x-icon name="activity-history" class="size-4" /></span>
                    <div class="min-w-0">
                        <h2 id="planner-activity-heading" class="text-sm font-bold text-slate-900">Aktivitas Terkini</h2>
                        <p class="text-[11px] leading-relaxed text-slate-500">Pembaruan terbaru di workspace Anda.</p>
                    </div>
                </div>
                <x-activity-feed :activities="$recentActivities" :compact="true" />
            </section>
        @endif
    </div>
    <script src="{{ asset('highcharts/highcharts.js') }}"></script>
    <script src="{{ asset('highcharts/accessibility.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            Highcharts.chart('planner-deadline-chart', {
                chart: { type: 'column', backgroundColor: 'transparent', style: { fontFamily: 'inherit' } },
                title: { text: null },
                credits: { enabled: false },
                legend: { enabled: false },
                xAxis: { categories: {{ Illuminate\Support\Js::from($dashboardData['deadlineTrend']->keys()->all()) }}, lineColor: '#e5e7eb' },
                yAxis: { min: 0, allowDecimals: false, title: { text: 'Jumlah konten' } },
                tooltip: { valueSuffix: ' konten' },
                series: [{ name: 'Deadline Produksi', color: '#4169e1', data: {{ Illuminate\Support\Js::from($dashboardData['deadlineTrend']->map->count()->values()->all()) }} }]
            });
        });
    </script>
@endsection
