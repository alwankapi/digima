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
                                'color' => 'blue',
                                'bgClass' => 'bg-blue-50',
                                'textClass' => 'text-blue-600',
                                'borderClass' => 'border-blue-200',
                            ],
                            'on_progress' => [
                                'label' => 'On Progress',
                                'sublabel' => 'Sedang dikerjakan editor',
                                'icon' => 'my-tasks',
                                'color' => 'yellow',
                                'bgClass' => 'bg-yellow-50',
                                'textClass' => 'text-yellow-600',
                                'borderClass' => 'border-yellow-200',
                            ],
                            'for_review' => [
                                'label' => 'For Review',
                                'sublabel' => 'Menunggu keputusan review',
                                'icon' => 'review',
                                'color' => 'purple',
                                'bgClass' => 'bg-purple-50',
                                'textClass' => 'text-purple-600',
                                'borderClass' => 'border-purple-200',
                            ],
                            'revision' => [
                                'label' => 'Revision',
                                'sublabel' => 'Menunggu tindak lanjut Editor',
                                'icon' => 'revision',
                                'color' => 'orange',
                                'bgClass' => 'bg-orange-50',
                                'textClass' => 'text-orange-600',
                                'borderClass' => 'border-orange-200',
                            ],
                            'done' => [
                                'label' => 'Done',
                                'icon' => 'finished-content',
                                'color' => 'green',
                                'bgClass' => 'bg-green-50',
                                'textClass' => 'text-green-600',
                                'borderClass' => 'border-green-200',
                            ],
                            'scheduled' => [
                                'label' => 'Scheduled',
                                'icon' => 'publish-calendar',
                                'color' => 'teal',
                                'bgClass' => 'bg-teal-50',
                                'textClass' => 'text-teal-600',
                                'borderClass' => 'border-teal-200',
                            ],
                            'soon' => [
                                'label' => 'Deadline Dekat',
                                'icon' => 'publish-calendar',
                                'color' => 'amber',
                                'bgClass' => 'bg-amber-50',
                                'textClass' => 'text-amber-600',
                                'borderClass' => 'border-amber-200',
                            ],
                            'overdue' => [
                                'label' => 'Overdue',
                                'icon' => 'overdue',
                                'color' => 'red',
                                'bgClass' => 'bg-red-50',
                                'textClass' => 'text-red-600',
                                'borderClass' => 'border-red-200',
                            ],
                            default => [
                                'label' => ucfirst(str_replace('_', ' ', $key)),
                                'sublabel' => '',
                                'icon' => 'dashboard',
                                'color' => 'gray',
                                'bgClass' => 'bg-gray-50',
                                'textClass' => 'text-gray-600',
                                'borderClass' => 'border-gray-200',
                            ],
                        };
                    @endphp
                    <div
                        class="bg-white rounded-xl p-5 border border-gray-200 shadow-md transition-shadow">
                        <div class="flex items-start justify-between mb-3">
                            <div
                                class="flex items-center justify-center w-10 h-10 rounded-lg {{ $config['bgClass'] }} {{ $config['textClass'] }}">
                                <x-icon :name="$config['icon']" class="w-5 h-5" />
                            </div>
                        </div>
                        <div class="font-bold text-slate-600">{{ $config['label'] }}</div>
                        <div class="text-3xl py-2 font-bold {{ $config['textClass'] }} mb-1">{{ $value }}</div>
                        @if (!empty($config['sublabel']))
                            <div class="text-xs text-gray-500">{{ $config['sublabel'] }}</div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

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
                                        @php
                                            $statusConfig = match ($content->status->value) {
                                                'on_progress' => ['bg' => 'bg-yellow-100', 'text' => 'text-yellow-700'],
                                                'for_review' => ['bg' => 'bg-purple-100', 'text' => 'text-purple-700'],
                                                'revision' => ['bg' => 'bg-orange-100', 'text' => 'text-orange-700'],
                                                'done' => ['bg' => 'bg-green-100', 'text' => 'text-green-700'],
                                                'scheduled' => ['bg' => 'bg-blue-100', 'text' => 'text-blue-700'],
                                                'canceled' => ['bg' => 'bg-gray-100', 'text' => 'text-gray-700'],
                                                default => ['bg' => 'bg-slate-100', 'text' => 'text-slate-700'],
                                            };
                                        @endphp
                                        <span
                                            class="inline-flex items-center px-2.5 py-1 rounded-md {{ $statusConfig['bg'] }} {{ $statusConfig['text'] }} text-xs font-semibold">
                                            {{ $content->status->label() }}
                                        </span>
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
@endsection
