@extends('layouts.app')

@section('description', 'Ringkasan konten dan aktivitas terkini di workspace Anda.')

@section('content')
    <div class="space-y-6">
        {{-- Stats Cards --}}
        @if (!empty($dashboardData['counts']))
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach ($dashboardData['counts'] as $key => $value)
                    @php
                        $config = match ($key) {
                            'total' => [
                                'label' => 'Total Konten',
                                'sublabel' => 'Konten yang anda kelola',
                                'icon' => 'content-planning',
                                'bgClass' => 'bg-blue-50',
                                'borderClass' => 'border-blue-200',
                                'iconBgClass' => 'bg-blue-100',
                                'iconTextClass' => 'text-blue-600',
                                'valueTextClass' => 'text-blue-600',
                            ],
                            'on_progress' => [
                                'label' => 'On Progress',
                                'sublabel' => 'Sedang dikerjakan editor',
                                'icon' => 'my-tasks',
                                'bgClass' => 'bg-cyan-50',
                                'borderClass' => 'border-cyan-200',
                                'iconBgClass' => 'bg-cyan-100',
                                'iconTextClass' => 'text-cyan-600',
                                'valueTextClass' => 'text-cyan-600',
                            ],
                            'for_review' => [
                                'label' => 'For Review',
                                'sublabel' => 'Menunggu keputusan review',
                                'icon' => 'review',
                                'bgClass' => 'bg-amber-50',
                                'borderClass' => 'border-amber-200',
                                'iconBgClass' => 'bg-amber-100',
                                'iconTextClass' => 'text-amber-600',
                                'valueTextClass' => 'text-amber-600',
                            ],
                            'revision' => [
                                'label' => 'Revision',
                                'sublabel' => 'Menunggu tindak lanjut Editor',
                                'icon' => 'revision',
                                'bgClass' => 'bg-orange-50',
                                'borderClass' => 'border-orange-200',
                                'iconBgClass' => 'bg-orange-100',
                                'iconTextClass' => 'text-orange-600',
                                'valueTextClass' => 'text-orange-600',
                            ],
                            'done' => [
                                'label' => 'Done',
                                'icon' => 'finished-content',
                                'bgClass' => 'bg-green-50',
                                'borderClass' => 'border-green-200',
                                'iconBgClass' => 'bg-green-100',
                                'iconTextClass' => 'text-green-600',
                                'valueTextClass' => 'text-green-600',
                            ],
                            'scheduled' => [
                                'label' => 'Scheduled',
                                'icon' => 'publish-calendar',
                                'bgClass' => 'bg-blue-50',
                                'borderClass' => 'border-blue-200',
                                'iconBgClass' => 'bg-blue-100',
                                'iconTextClass' => 'text-blue-600',
                                'valueTextClass' => 'text-blue-600',
                            ],
                            'soon' => [
                                'label' => 'Deadline Dekat',
                                'icon' => 'publish-calendar',
                                'bgClass' => 'bg-amber-50',
                                'borderClass' => 'border-amber-200',
                                'iconBgClass' => 'bg-amber-100',
                                'iconTextClass' => 'text-amber-600',
                                'valueTextClass' => 'text-amber-600',
                            ],
                            'overdue' => [
                                'label' => 'Overdue',
                                'icon' => 'overdue',
                                'bgClass' => 'bg-red-50',
                                'borderClass' => 'border-red-200',
                                'iconBgClass' => 'bg-red-100',
                                'iconTextClass' => 'text-red-600',
                                'valueTextClass' => 'text-red-600',
                            ],
                            default => [
                                'label' => ucfirst(str_replace('_', ' ', $key)),
                                'sublabel' => '',
                                'icon' => 'dashboard',
                                'bgClass' => 'bg-violet-50',
                                'borderClass' => 'border-violet-200',
                                'iconBgClass' => 'bg-violet-100',
                                'iconTextClass' => 'text-violet-600',
                                'valueTextClass' => 'text-violet-600',
                            ],
                        };
                    @endphp
                    <div
                        class="rounded-xl p-5 border shadow-sm transition-shadow {{ $config['bgClass'] }} {{ $config['borderClass'] }}">
                        <div class="flex items-start justify-between mb-3">
                            <div class="flex items-center justify-center w-10 h-10 rounded-lg {{ $config['iconBgClass'] }} {{ $config['iconTextClass'] }}">
                                <x-icon :name="$config['icon']" class="w-5 h-5" />
                            </div>
                        </div>
                        <div class="font-bold text-slate-600">{{ $config['label'] }}</div>
                        <div class="text-3xl py-2 font-bold mb-1 {{ $config['valueTextClass'] }}">{{ $value }}</div>
                        @if (!empty($config['sublabel']))
                            <div class="text-xs text-gray-500">{{ $config['sublabel'] }}</div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
        
        <div class="grid grid-cols-3 gap-4">
        @if ($contentChart !== null)
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm" style="grid-column: span 2 / span 2">
                <div class="px-6 py-4">
                    <h2 class="text-lg font-bold text-slate-900">Konten 7 Hari Terakhir</h2>
                    <p class="text-sm text-slate-500 mt-1">Jumlah konten yang dibuat per hari, termasuk hari ini.</p>
                </div>
                <div id="content-chart" style="width: 100%; height: 300px"></div>
            </div>
        @endif

        @if ($contentStatusChart !== null)
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm">
                <div class="px-6 py-4">
                    <h2 class="text-lg font-bold text-slate-900">Konten per Status</h2>
                    <p class="text-sm text-slate-500 mt-1">Jumlah konten berdasarkan status saat ini, seluruh periode.</p>
                </div>
                <div id="content-status-chart" style="width: 100%; height: 300px"></div>
            </div>
        @endif
        </div>

        <div class="bg-white border border-gray-200 rounded-xl shadow-sm">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-lg font-bold text-slate-900">Aktivitas Terkini</h2>
                    <p class="text-sm text-slate-500 mt-1">Riwayat aktivitas terbaru</p>
                </div>
                <div class="px-6 py-4">
                    <x-activity-feed :activities="$recentActivities" />
                </div>
            </div>

        {{-- Recent Activities --}}
        @if ($recentActivities && $recentActivities->isNotEmpty())
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-lg font-bold text-slate-900">Aktivitas Terkini</h2>
                    <p class="text-sm text-slate-500 mt-1">Riwayat aktivitas terbaru</p>
                </div>
                <div class="px-6 py-4">
                    <x-activity-feed :activities="$recentActivities" />
                </div>
            </div>
        @endif

        {{-- Empty State --}}
        @if (empty($dashboardData['counts']) && empty($dashboardData['recent']))
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-12 text-center">
                <div class="flex items-center justify-center w-16 h-16 rounded-full bg-blue-50 text-blue-600 mx-auto mb-4">
                    <x-icon name="dashboard" class="w-8 h-8" />
                </div>
                <h3 class="text-xl font-bold text-slate-900 mb-2">Selamat Datang di Dashboard</h3>
                <p class="text-slate-600 mb-6 max-w-md mx-auto">Dashboard Anda akan menampilkan ringkasan konten dan
                    aktivitas setelah Anda mulai bekerja.</p>
                @if (auth()->user()->role->value === 'content-planner')
                    <a href="{{ route('content-planning.create') }}"
                        class="inline-flex items-center gap-2 px-5 py-2.5 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-colors">
                        <x-icon name="content-planning" class="w-5 h-5" />
                        Buat Konten Baru
                    </a>
                @endif
            </div>
        @endif

        {{-- Recent Content --}}
        @if (!empty($dashboardData['recent']) && $dashboardData['recent']->isNotEmpty())
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-lg font-bold text-slate-900">Konten Terbaru</h2>
                    <p class="text-sm text-slate-500 mt-1">Konten yang baru diperbarui</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b border-gray-200">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">
                                    Judul</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">
                                    Kampus</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">
                                    Pillar</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">
                                    Status</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">
                                    Deadline</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach ($dashboardData['recent'] as $content)
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="px-6 py-4">
                                        <a href="{{ route('content-planning.show', $content->id) }}"
                                            class="text-blue-600 hover:text-blue-700 font-medium hover:underline">
                                            {{ Str::limit($content->title, 50) }}
                                            <x-content-origin :content="$content" />
                                        </a>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span
                                            class="inline-flex items-center px-2.5 py-1 rounded-md bg-gray-100 text-gray-700 text-xs font-medium">
                                            <x-campus-label :campus="$content->campus" size="sm" />
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-slate-600">{{ $content->pillar->name ?? '—' }}</td>
                                    <td class="px-6 py-4">
                                        <x-status-badge :status="$content->status" />
                                    </td>
                                    <td class="px-6 py-4 text-sm text-slate-600">
                                        {{ $content->production_deadline?->format('d M Y') ?? '—' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>

    @if ($contentChart !== null || $contentStatusChart !== null)
        <script src="{{ asset('highcharts/highcharts.js') }}"></script>
        <script src="{{ asset('highcharts/exporting.js') }}"></script>
        <script src="{{ asset('highcharts/accessibility.js') }}"></script>
        <script src="{{ asset('highcharts/offline-exporting.js') }}"></script>
        <script src="{{ asset('highcharts/export-data.js') }}"></script>
        
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            @if ($contentChart !== null)
            Highcharts.chart('content-chart', {
                chart: {
                    type: 'line',
                },
                title: {
                    text: 'Konten 7 Hari Terakhir',
                },
                xAxis: {
                    categories: {{ Illuminate\Support\Js::from($contentChart['categories']) }},
                    title: {
                        text: 'Tanggal',
                    }
                },
                yAxis: {
                    min: 0,
                    allowDecimals: false,
                    title: {
                        text: 'Jumlah Konten',
                    }
                },
                legend: {
                    enabled: false,
                },
                credits: {
                    enabled: false
                },
                tooltip: {
                    valueSuffix: ' konten',
                    valueDecimals: 0,
                },
                series: [{
                    name: 'Konten dibuat',
                    data: {{ Illuminate\Support\Js::from($contentChart['data']) }}
                }]
            });
            @endif

            @if ($contentStatusChart !== null)
            const statusColors = {
                'To Do': '#94A3B8',
                'Filmed': '#60A5FA',
                'On Progress': '#0EA5E9',
                'For Review': '#F59E0B',
                'Revision': '#F97316',
                'Approved': '#22C55E',
                'Done': '#10B981',
                'Scheduled': '#2563EB',
                'Uploaded': '#14B8A6',
                'Canceled': '#EF4444'
            };

            const categories = {{ Illuminate\Support\Js::from($contentStatusChart['categories']) }};
            const data = {{ Illuminate\Support\Js::from($contentStatusChart['data']) }};

            const chartData = data.map((value, index) => ({
                y: value,
                color: statusColors[categories[index]] || '#2563eb'
            }));

            const values = chartData.map(d => (typeof d === 'object' ? d.y : d));
            const maxValue = Math.max(...values, 1);
            const trackData = values.map(() => maxValue);

            Highcharts.chart('content-status-chart', {
                chart: {
                    type: 'bar',
                    marginTop: 40,
                },
                colors: [
                    '#97A3B6', '#6FA6F4', '#49A4E3', '#EAA13B', '#E97A35',
                    '#55B685', '#8364EE', '#54B5A6', '#DD524C'
                ],
                title: {
                    text: null
                },
                credits: {
                    enabled: false
                },
                legend: {
                    enabled: false
                },
                xAxis: [{
                    categories: categories,
                    lineWidth: 0,
                    tickLength: 0,
                    labels: {
                        style: {
                            color: '#475569',
                            fontSize: '15px'
                        }
                    },
                },
                {
                    categories: values.map(String),
                    opposite: true,
                    linkedTo: 0,
                    lineWidth: 0,
                    tickLength: 0,
                    labels: {
                        style: {
                            color: '#334155',
                            fontSize: '15px',
                            fontWeight: '700'
                        }
                    },
                }],
                yAxis: {
                    min: 0,
                    max: maxValue,
                    allowDecimals: false,
                    visible: false,
                },
                tooltip: {
                    valueSuffix: ' konten',
                    valueDecimals: 0,
                },
                plotOptions: {
                    bar: {
                        grouping: false,
                        borderWidth: 0,
                        borderRadius: '50%',
                    }
                },
                series: [{
                    name: 'Track',
                    data: trackData,
                    color: '#F2F5F9',
                    enableMouseTracking: false,
                    animation: false,
                    dataLabels: {
                        enabled: false
                    },
                    zIndex: 0,
                },
                {
                    name: 'Jumlah konten',
                    colorByPoint: true,
                    data: chartData,
                    dataLabels: {
                        enabled: false
                    },
                    zIndex: 1,
                }]
            });
            @endif
        });
        </script>
    @endif
@endsection
