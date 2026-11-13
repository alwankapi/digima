@extends('layouts.app')

@section('description', 'Ringkasan konten dan aktivitas terkini di workspace Anda.')

@section('content')
    <div class="space-y-6">
        @if(auth()->user()->role !== \App\UserRole::TaskForce)
            @include('dashboard.planner-filters')
        @endif
        {{-- Stats Cards --}}
        @if (!empty($dashboardData['counts']))
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach ($dashboardData['counts'] as $key => $value)
                    @php
                        $config = match ($key) {
                            'total' => [
                                'label' => 'Total Konten',
                                'sublabel' => 'Record sesuai filter laporan',
                                'icon' => 'content-planning',
                                'iconBgClass' => 'bg-blue-100',
                                'iconTextClass' => 'text-blue-600',
                            ],
                            'in_production' => [
                                'label' => 'Produksi Berjalan',
                                'sublabel' => 'Filmed, On Progress, Revision',
                                'icon' => 'my-tasks',
                                'iconBgClass' => 'bg-cyan-100',
                                'iconTextClass' => 'text-cyan-600',
                            ],
                            'for_review' => [
                                'label' => 'For Review',
                                'sublabel' => 'Status For Review',
                                'icon' => 'review',
                                'iconBgClass' => 'bg-amber-100',
                                'iconTextClass' => 'text-amber-600',
                            ],
                            'overdue' => [
                                'label' => 'Overdue',
                                'sublabel' => 'Deadline produksi sudah lewat',
                                'icon' => 'overdue',
                                'iconBgClass' => 'bg-red-100',
                                'iconTextClass' => 'text-red-600',
                            ],
                            'scheduled' => [
                                'label' => 'Terjadwal',
                                'sublabel' => 'Status scheduled',
                                'icon' => 'publish-calendar',
                                'iconBgClass' => 'bg-purple-100',
                                'iconTextClass' => 'text-purple-600',
                            ],
                            'uploaded' => [
                                'label' => 'Uploaded',
                                'sublabel' => 'Status uploaded',
                                'icon' => 'finished-content',
                                'iconBgClass' => 'bg-teal-100',
                                'iconTextClass' => 'text-teal-600',
                            ],
                            default => [
                                'label' => ucfirst(str_replace('_', ' ', $key)),
                                'sublabel' => '',
                                'icon' => 'dashboard',
                                'iconBgClass' => 'bg-violet-100',
                                'iconTextClass' => 'text-violet-600',
                            ],
                        };
                    @endphp
                    <button type="button"
                        onclick="openCardModal({{ Illuminate\Support\Js::from($key) }}, {{ Illuminate\Support\Js::from($config['label']) }})"
                        class="w-full cursor-pointer rounded-xl border border-gray-200 bg-white p-5 text-left shadow-sm transition-shadow hover:border-blue-300 hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                        <div class="flex items-start justify-between mb-3">
                            <div
                                class="flex items-center justify-center w-10 h-10 rounded-lg {{ $config['iconBgClass'] }} {{ $config['iconTextClass'] }}">
                                <x-icon :name="$config['icon']" class="w-5 h-5" />
                            </div>
                        </div>
                        <div class="font-bold text-slate-600">{{ $config['label'] }}</div>
                        <div class="text-3xl py-2 font-bold mb-1">{{ $value }}</div>
                        @if (!empty($config['sublabel']))
                            <div class="text-xs text-gray-500">{{ $config['sublabel'] }}</div>
                        @endif
                    </button>
                @endforeach
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            @if ($contentChart !== null)
                <div class="bg-white border border-gray-200 rounded-xl shadow-sm">
                    <div class="px-6 py-4">
                        <h2 class="text-sm font-bold text-slate-900">Tren Jumlah Konten</h2>
                        <p class="text-sm text-slate-500 mt-1">Berdasarkan Tanggal Draft Konten dalam periode aktif.</p>
                    </div>
                    <div id="content-chart" style="width: 100%; height: 300px"></div>
                </div>
            @endif

            @if ($contentStatusChart !== null)
                <div class="bg-white border border-gray-200 rounded-xl shadow-sm">
                    <div class="px-6 py-4">
                        <h2 class="text-sm font-bold text-slate-900">Distribusi Status Konten</h2>
                        <p class="text-sm text-slate-500 mt-1">Jumlah record pada masing-masing status workflow.
                        </p>
                    </div>
                    <div id="content-status-chart" style="width: 100%; height: 300px"></div>
                </div>
            @endif
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            @if ($contentCampusChart !== null)
                <div class="bg-white border border-gray-200 rounded-xl shadow-sm">
                    <div class="px-6 py-4">
                        <h2 class="text-sm font-bold text-slate-900">Distribusi Konten per Kampus</h2>
                        <p class="text-sm text-slate-500 mt-1">Perbandingan volume konten lintas kampus dalam periode aktif.</p>
                    </div>
                    <div id="content-campus-chart" class="h-64 w-full"></div>
                </div>
            @endif

            @if ($contentSectionChart !== null && $contentPillarChart !== null)
                <div class="bg-white border border-gray-200 rounded-xl shadow-sm">
                    <div class="px-6 py-4">
                        <h2 class="text-sm font-bold text-slate-900">Analisis Konten</h2>
                        <p class="text-sm text-slate-500 mt-1">Distribusi berdasarkan Bagian dan Content Pillar.</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 px-6 pb-6">
                        <div>
                            <h3 class="text-sm font-semibold text-slate-700 mb-2">Berdasarkan Bagian</h3>
                            <div id="content-section-chart" style="width: 100%; height: 300px"></div>
                        </div>
                        <div>
                            <h3 class="text-sm font-semibold text-slate-700 mb-2">Berdasarkan Content Pillar</h3>
                            <div id="content-pillar-chart" style="width: 100%; height: 300px"></div>
                        </div>
                    </div>
                </div>
            @endif

            @if ($publicationChart !== null)
                <div class="bg-white border border-gray-200 rounded-xl shadow-sm">
                    <div class="px-6 py-4">
                        <h2 class="text-sm font-bold text-slate-900">Monitoring Publikasi</h2>
                        <p class="text-sm text-slate-500 mt-1">Konten dengan status Scheduled dan Uploaded berdasarkan
                            tanggal publikasi dalam periode aktif.</p>
                    </div>
                    <div class="grid grid-cols-2 gap-3 px-6 pb-4">
                        @foreach (['scheduled' => 'Terjadwal', 'uploaded' => 'Sudah Diunggah'] as $status => $label)
                            <div class="rounded-lg border border-gray-200 p-3">
                                <p class="text-xs text-slate-500">{{ $label }}</p>
                                <strong class="text-2xl text-slate-900">{{ array_sum($publicationChart[$status]) }}</strong>
                                <p class="text-xs text-slate-500">Status {{ ucfirst($status) }}</p>
                            </div>
                        @endforeach
                    </div>
                    <div id="publication-chart" class="h-64 w-full"></div>
                </div>
            @endif

            {{-- Upcoming Deadlines --}}
            @if ($upcomingDeadlines !== null)
                <div class="bg-white border border-gray-200 rounded-xl shadow-sm">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h2 class="text-sm font-bold text-slate-900">Monitoring Deadline Produksi</h2>
                        <p class="text-sm text-slate-500 mt-1">Konten yang perlu segera diselesaikan</p>
                    </div>
                    <div class="divide-y divide-gray-200">
                        @forelse ($upcomingDeadlines as $content)
                            <div class="px-6 py-4 hover:bg-gray-50 transition-colors">
                                <div class="flex items-start justify-between gap-4">
                                    <div class="flex-1 min-w-0">
                                        <a href="{{ route('super-admin.content-planning.show', $content->id) }}"
                                            class="text-blue-600 hover:text-blue-700 font-medium hover:underline block mb-1">
                                            {{ Str::limit($content->title, 60) }}
                                            <x-content-origin :content="$content" />
                                        </a>
                                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-slate-600">
                                            <span class="inline-flex items-center gap-1">
                                                <x-campus-label :campus="$content->campus" size="sm" />
                                            </span>
                                            @if ($content->section)
                                                <span class="inline-flex items-center gap-1">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2"
                                                            d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4">
                                                        </path>
                                                    </svg>
                                                    {{ $content->section }}
                                                </span>
                                            @endif
                                            <span class="inline-flex items-center gap-1">
                                                <x-status-badge :status="$content->status" />
                                            </span>
                                        </div>
                                    </div>
                                    <div class="shrink-0 text-right">
                                        <div
                                            class="text-sm font-semibold {{ $content->production_deadline->lt(today()) ? 'text-red-600' : ($content->production_deadline->isToday() || $content->production_deadline->diffInDays(now()) <= 2 ? 'text-amber-600' : 'text-slate-900') }}">
                                            {{ $content->production_deadline->format('d M Y') }}
                                        </div>
                                        <div class="text-xs text-slate-500 mt-0.5">
                                            @if ($content->production_deadline->lt(today()))
                                                <span class="text-red-600 font-medium">Terlambat
                                                    {{ $content->production_deadline->diffForHumans() }}</span>
                                            @elseif ($content->production_deadline->isToday())
                                                <span class="text-amber-600 font-medium">Hari ini</span>
                                            @else
                                                {{ $content->production_deadline->diffForHumans() }}
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <p class="p-6 text-sm text-slate-500">Tidak ada deadline untuk filter ini.</p>
                        @endforelse
                    </div>
                    @if ($allDeadlines && $allDeadlines->count() > 5)
                        <div class="px-6 py-3 border-t border-gray-200 bg-gray-50">
                            <button type="button" onclick="openDeadlineModal()"
                                class="text-sm text-blue-600 hover:text-blue-700 font-semibold hover:underline">
                                Lihat semua deadline ({{ $allDeadlines->count() }})
                            </button>
                        </div>
                    @endif
                </div>
            @endif
        </div>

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
        @if (isset($dashboardData['recent']))
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm">
                <div class="flex items-start justify-between gap-4 px-6 py-4 border-b border-gray-200">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Monitoring Konten</h2>
                        <p class="text-sm text-slate-500 mt-1">Pratinjau 5 konten terakhir diperbarui sesuai filter laporan. Detail bersifat baca-saja.</p>
                    </div>
                    <button type="button" onclick="openChartModal({ title: '', type: 'monitoring', key: 'all', label: 'Monitoring Konten' })"
                        aria-haspopup="dialog" aria-controls="chartDetailModal"
                        class="shrink-0 rounded-lg border border-blue-200 px-3 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-blue-600">
                        Lihat Semua
                    </button>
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
                                    Bagian</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-slate-700">Content Pillar</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-slate-700">Jenis Konten</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-slate-700">Content Planner</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-slate-700">Editor</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">
                                    Status</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">
                                    Deadline Produksi</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-slate-700">Priority</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-slate-700">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse ($dashboardData['recent'] as $content)
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="px-6 py-4">
                                        <a href="{{ route('super-admin.content-planning.show', $content->id) }}"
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
                                    <td class="px-6 py-4 text-sm text-slate-600">{{ $content->section ?? '—' }}</td>
                                    <td class="px-6 py-4 text-sm text-slate-600">{{ $content->pillar->name ?? '—' }}</td>
                                    <td class="px-6 py-4 text-sm">{{ $content->type?->name ?? '—' }}</td>
                                    <td class="px-6 py-4 text-sm">{{ $content->planner?->name ?? '—' }}</td>
                                    <td class="px-6 py-4 text-sm">{{ $content->editor?->name ?? '—' }}</td>
                                    <td class="px-6 py-4">
                                        <x-status-badge :status="$content->status" />
                                    </td>
                                    <td class="px-6 py-4 text-sm text-slate-600">
                                        {{ $content->production_deadline?->format('d M Y') ?? '—' }}
                                    </td>
                                    <td class="px-6 py-4 text-xs text-amber-700">{{ $content->is_priority ? 'Priority' : '—' }}</td>
                                    <td class="px-6 py-4"><a class="text-sm font-semibold text-blue-600 hover:underline" href="{{ route('super-admin.content-planning.show', $content) }}">Lihat Detail</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="11" class="p-6 text-center text-sm text-slate-500">Tidak ada konten untuk filter ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- Recent Activities --}}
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

    {{-- Chart & Card Detail Modal --}}
        <div id="chartDetailModal" class="hidden fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true"
            aria-labelledby="chartModalTitle">
            <div class="flex min-h-screen items-center justify-center p-4">
                <div class="fixed inset-0 bg-slate-900/50" aria-hidden="true" onclick="closeChartModal()"></div>
                <div class="relative w-full max-w-4xl overflow-hidden rounded-2xl bg-white shadow-2xl">
                    {{-- Header --}}
                    <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-8 py-6">
                        <div class="min-w-0">
                            <h3 id="chartModalTitle" class="text-2xl font-bold text-slate-900"></h3>
                            <p id="chartModalSubtitle" class="mt-1 text-base text-slate-500"></p>
                        </div>
                        <button type="button" onclick="closeChartModal()"
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-slate-200 text-slate-600 transition-colors hover:bg-slate-50 focus:outline-none"
                            aria-label="Tutup">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>

                    {{-- Body --}}
                    <div class="px-8 py-6">
                        <div class="mb-4 flex items-center justify-between text-slate-500">
                            <span id="chartModalCount"></span>
                            <span class="text-sm">Klik "Lihat Detail" untuk membuka konten</span>
                        </div>
                        <div id="chartModalBody" class="max-h-[55vh] space-y-4 overflow-y-auto pr-1"></div>
                    </div>
                </div>
            </div>
        </div>

    <script>
            // ===== Chart detail modal =====
            const CHART_DETAIL_URL = @json(route('dashboard.chart-detail'));
            let chartModalRequestId = 0;
            let chartModalTrigger = null;

            const escapeHtml = (str) => String(str ?? '').replace(/[&<>"']/g, (c) => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            } [c]));

            const chip = (text, cls) =>
                `<span class="inline-flex items-center rounded-lg border px-3 py-1 text-sm font-semibold ${cls}">${escapeHtml(text)}</span>`;

            function renderChartItem(item) {
                const chips = [];
                if (item.campus) chips.push(chip(item.campus, 'bg-slate-100 text-slate-700 border-slate-200'));
                if (item.section) chips.push(chip(item.section, 'bg-blue-50 text-blue-700 border-blue-200'));
                if (item.pillar) chips.push(chip(item.pillar, 'bg-slate-100 text-slate-700 border-slate-200'));
                if (item.status) {
                    const statusSlug = item.status.toLowerCase().replace(/\s+/g, '-');
                    chips.push(`<span class="status-badge status-${escapeHtml(statusSlug)}">${escapeHtml(item.status)}</span>`);
                }

                return `
                    <div class="flex flex-col gap-4 rounded-2xl border border-slate-200 p-5 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0 flex-1">
                            <div class="mb-3 truncate text-lg font-bold text-blue-900">${escapeHtml(item.title)}</div>
                            <div class="flex flex-wrap items-center gap-2">${chips.join('')}</div>
                        </div>
                        <div class="flex shrink-0 flex-col items-start gap-3 sm:items-end">
                            <div class="text-sm text-slate-500">Deadline ${escapeHtml(item.deadline || '—')}</div>
                            <a href="${escapeHtml(item.url)}"
                                class="inline-flex items-center gap-2 rounded-xl border border-blue-200 px-5 py-2.5 text-sm font-semibold text-blue-700 transition-colors hover:bg-blue-50">
                                Lihat Detail <span aria-hidden="true">→</span>
                            </a>
                        </div>
                    </div>`;
            }

            function setChartModalState(html) {
                document.getElementById('chartModalBody').innerHTML = html;
            }

            async function openChartModal({
                title,
                type,
                key,
                label,
                series
            }) {
                const requestId = ++chartModalRequestId;

                document.getElementById('chartModalTitle').textContent = title ? `${title}: ${label}` : label;
                document.getElementById('chartModalSubtitle').textContent = series ? `Seri ${series}` : '';
                document.getElementById('chartModalCount').textContent = 'Memuat data...';
                setChartModalState(
                    '<div class="py-12 text-center text-slate-400">Memuat data...</div>'
                );
                chartModalTrigger = document.activeElement;
                document.getElementById('chartDetailModal').classList.remove('hidden');
                document.getElementById('chartDetailModal').querySelector('button').focus();
                document.body.style.overflow = 'hidden';

                try {
                    const params = new URLSearchParams({ type, key });
                    const dashboardFilters = {{ Illuminate\Support\Js::from($filters) }};
                    Object.entries(dashboardFilters).forEach(([name, value]) => {
                        if (value !== null) params.set(`filters[${name}]`, value);
                    });
                    if (series) params.set('series', series.toLowerCase());

                    const response = await fetch(`${CHART_DETAIL_URL}?${params.toString()}`, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                    });
                    if (!response.ok) throw new Error('HTTP ' + response.status);
                    const result = await response.json();

                    // Abaikan respons lama jika user sudah klik data lain
                    if (requestId !== chartModalRequestId) return;

                    document.getElementById('chartModalSubtitle').textContent = result.subtitle || '';
                    document.getElementById('chartModalCount').textContent =
                        result.total > result.items.length ?
                        `${result.items.length} dari ${result.total} record` :
                        `${result.items.length} record`;
                    setChartModalState(
                        result.items.length ?
                        result.items.map(renderChartItem).join('') :
                        '<div class="py-12 text-center text-slate-400">Tidak ada record pada data ini.</div>'
                    );
                } catch (error) {
                    if (requestId !== chartModalRequestId) return;
                    document.getElementById('chartModalCount').textContent = '';
                    setChartModalState(
                        '<div class="py-12 text-center text-red-500">Gagal memuat data. Silakan coba lagi.</div>'
                    );
                }
            }

            // Dipanggil dari kartu statistik (key = total, overdue, dst.)
            function openCardModal(key, label) {
                openChartModal({
                    title: '',
                    type: 'card',
                    key: key,
                    label: label,
                    series: null
                });
            }

            function closeChartModal() {
                if (document.getElementById('chartDetailModal').classList.contains('hidden')) return;
                chartModalRequestId++;
                document.getElementById('chartDetailModal').classList.add('hidden');
                document.body.style.overflow = '';
                chartModalTrigger?.focus();
            }

            document.addEventListener('keydown', function(e) {
                const modal = document.getElementById('chartDetailModal');
                if (modal.classList.contains('hidden')) return;
                if (e.key === 'Escape') closeChartModal();
                if (e.key === 'Tab') {
                    const controls = modal.querySelectorAll('button, a[href]');
                    const first = controls[0];
                    const last = controls[controls.length - 1];
                    if (e.shiftKey && document.activeElement === first) {
                        e.preventDefault();
                        last.focus();
                    } else if (!e.shiftKey && document.activeElement === last) {
                        e.preventDefault();
                        first.focus();
                    }
                }
            });

            // Handler klik dipakai ulang di semua chart.
            // Harus `function` (bukan arrow) agar `this` mengarah ke point Highcharts.
            // `keys` (opsional): nilai asli per kategori, misal tanggal ISO untuk chart harian.
            const chartClick = (title, type, keys = null) => function() {
                openChartModal({
                    title: title,
                    type: type,
                    key: keys ? keys[this.index] : this.category,
                    label: this.category ?? this.name,
                    series: this.series.name === 'Jumlah konten' || this.series.name === 'Konten dibuat' ? null : this.series.name,
                });
            };

    </script>

    @if (
        $contentChart !== null ||
            $contentStatusChart !== null ||
            $contentCampusChart !== null ||
            $contentSectionChart !== null ||
            $contentPillarChart !== null ||
            $publicationChart !== null)

        <script src="{{ asset('highcharts/highcharts.js') }}"></script>
        <script src="{{ asset('highcharts/exporting.js') }}"></script>
        <script src="{{ asset('highcharts/accessibility.js') }}"></script>
        <script src="{{ asset('highcharts/offline-exporting.js') }}"></script>
        <script src="{{ asset('highcharts/export-data.js') }}"></script>

        <script>
            document.addEventListener('DOMContentLoaded', function() {
                @if ($contentChart !== null)
                    const contentCategories = {{ Illuminate\Support\Js::from($contentChart['categories']) }};
                    const contentData = {{ Illuminate\Support\Js::from($contentChart['data']) }};
                    const contentKeys = {{ Illuminate\Support\Js::from($contentChart['keys'] ?? $contentChart['categories']) }};

                    Highcharts.chart('content-chart', {
                        chart: {
                            marginLeft: 70,
                            backgroundColor: 'transparent',
                            style: {
                                fontFamily: 'inherit'
                            },
                            spacingTop: 15,
                            spacingBottom: 15,
                        },
                        title: {
                            text: null
                        },
                        xAxis: {
                            categories: contentCategories,
                            title: {
                                text: null
                            },
                            lineColor: '#E2E8F0',
                            tickLength: 0,
                            labels: {
                                style: {
                                    fontSize: '12px',
                                    color: '#64748B',
                                    fontWeight: '500',
                                },
                            },
                        },
                        yAxis: {
                            min: 0,
                            allowDecimals: false,
                            title: {
                                text: null
                            },
                            gridLineColor: '#F1F5F9',
                            gridLineWidth: 1,
                            labels: {
                                style: {
                                    fontSize: '12px',
                                    color: '#94A3B8',
                                    fontWeight: '500',
                                },
                            },
                        },
                        legend: {
                            enabled: false
                        },
                        credits: {
                            enabled: false
                        },
                        tooltip: {
                            shared: true,
                            valueSuffix: ' konten',
                            valueDecimals: 0,
                            backgroundColor: 'rgba(15, 23, 42, 0.95)',
                            borderWidth: 0,
                            borderRadius: 8,
                            shadow: {
                                color: 'rgba(0, 0, 0, 0.15)',
                                offsetX: 0,
                                offsetY: 4,
                                opacity: 0.8,
                                width: 8
                            },
                            style: {
                                color: '#F8FAFC',
                                fontSize: '13px',
                                fontWeight: '500',
                            },
                        },
                        plotOptions: {
                            area: {
                                cursor: 'pointer',
                                point: {
                                    events: {
                                        click: chartClick('Konten', 'daily', contentKeys)
                                    }
                                },
                                lineWidth: 3,
                                marker: {
                                    radius: 4,
                                    lineWidth: 2,
                                    lineColor: '#FFFFFF',
                                    states: {
                                        hover: {
                                            radius: 7,
                                            lineWidth: 3,
                                        }
                                    }
                                },
                                states: {
                                    hover: {
                                        lineWidthPlus: 1,
                                    }
                                }
                            }
                        },
                        series: [{
                            type: 'area',
                            name: 'Konten dibuat',
                            data: contentData,
                            color: '#3B82F6',
                            fillColor: {
                                linearGradient: {
                                    x1: 0,
                                    y1: 0,
                                    x2: 0,
                                    y2: 1
                                },
                                stops: [
                                    [0, 'rgba(59, 130, 246, 0.3)'],
                                    [1, 'rgba(59, 130, 246, 0.01)']
                                ]
                            },
                        }],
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
                                        fontSize: '11px', fontWeight: '500'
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
                            }
                        ],
                        yAxis: {
                            min: 0,
                            max: maxValue,
                            allowDecimals: false,
                            visible: false,
                        },
                        tooltip: {
                            valueSuffix: ' konten',
                            valueDecimals: 0,
                            backgroundColor: 'rgba(15, 23, 42, 0.95)',
                            borderWidth: 0,
                            borderRadius: 8,
                            shadow: {
                                color: 'rgba(0, 0, 0, 0.15)',
                                offsetX: 0,
                                offsetY: 4,
                                opacity: 0.8,
                                width: 8
                            },
                            style: {
                                color: '#F8FAFC',
                                fontSize: '13px',
                                fontWeight: '500',
                            },
                        },
                        plotOptions: {
                            bar: {
                                grouping: false,
                                cursor: 'pointer',
                                point: {
                                    events: {
                                        click: chartClick('Status', 'status')
                                    }
                                },
                                borderWidth: 0,
                                borderRadius: '50%',
                                states: {
                                    hover: {
                                        brightness: 0.15,
                                    }
                                }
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
                            }
                        ]
                    });
                @endif

                @if ($contentCampusChart !== null)
                    const campusCategories = {{ Illuminate\Support\Js::from($contentCampusChart['categories']) }};
                    const campusData = {{ Illuminate\Support\Js::from($contentCampusChart['data']) }};

                    // Warna biru yang makin pudar untuk setiap batang
                    const baseColor = '#4F72DF';
                    const barColors = campusData.map((_, i) =>
                        Highcharts.color(baseColor).setOpacity(Math.max(1 - i * 0.2, 0.3)).get('rgba')
                    );

                    Highcharts.chart('content-campus-chart', {
                        chart: {
                            type: 'column',
                            backgroundColor: 'transparent',
                            style: {
                                fontFamily: 'inherit'
                            },
                        },
                        title: {
                            text: null
                        },
                        xAxis: {
                            categories: campusCategories,
                            title: {
                                text: null
                            },
                            lineColor: '#F1F5F9',
                            tickLength: 0,
                            labels: {
                                style: {
                                    fontSize: '14px',
                                    color: '#64748B',
                                },
                            },
                        },
                        yAxis: {
                            min: 0,
                            allowDecimals: false,
                            title: {
                                text: null
                            },
                            labels: {
                                enabled: false
                            },
                            gridLineColor: '#F1F5F9',
                            gridLineWidth: 1,
                        },
                        legend: {
                            enabled: false
                        },
                        credits: {
                            enabled: false
                        },
                        tooltip: {
                            valueSuffix: ' konten',
                            valueDecimals: 0,
                            backgroundColor: 'rgba(15, 23, 42, 0.95)',
                            borderWidth: 0,
                            borderRadius: 8,
                            shadow: {
                                color: 'rgba(0, 0, 0, 0.15)',
                                offsetX: 0,
                                offsetY: 4,
                                opacity: 0.8,
                                width: 8
                            },
                            style: {
                                color: '#F8FAFC',
                                fontSize: '13px',
                                fontWeight: '500',
                            },
                        },
                        plotOptions: {
                            column: {
                                cursor: 'pointer',
                                point: {
                                    events: {
                                        click: chartClick('Kampus', 'campus')
                                    }
                                },
                                borderWidth: 0,
                                borderRadius: 6,
                                groupPadding: 0.28,
                                pointPadding: 0,
                                colorByPoint: true,
                                colors: barColors,
                                dataLabels: {
                                    enabled: true,
                                    style: {
                                        fontSize: '13px',
                                        fontWeight: '700',
                                        color: '#1E293B',
                                        textOutline: 'none',
                                    },
                                },
                                states: {
                                    hover: {
                                        brightness: 0.1,
                                    }
                                }
                            },
                        },
                        series: [{
                            name: 'Jumlah konten',
                            data: campusData,
                        }],
                    });
                @endif

                function renderRankBarChart(containerId, categories, data, palette, title, type) {
                    const rowHeight = 30; // tinggi tiap baris
                    const trackWidth = 100; // lebar track (kotak kecil)
                    const rightSpace = 50; // ruang di kanan track untuk angka
                    const maxValue = Math.max(...data, 1);
                    const container = document.getElementById(containerId);

                    // Track ditaruh di sisi kanan, sisa lebar dipakai untuk label kategori
                    const getMarginLeft = () => Math.max(container.clientWidth - trackWidth - rightSpace, 0);

                    const points = data.map((value, i) => ({
                        y: value,
                        color: palette[i % palette.length],
                    }));

                    const chart = Highcharts.chart(containerId, {
                        chart: {
                            type: 'bar',
                            height: categories.length * rowHeight + 20,
                            marginTop: 10,
                            marginBottom: 10,
                            marginLeft: getMarginLeft(),
                            marginRight: rightSpace,
                            spacing: [0, 0, 0, 0],
                            backgroundColor: 'transparent',
                            style: {
                                fontFamily: 'inherit'
                            },
                        },
                        exporting: {
                            enabled: false
                        },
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
                                // Nama kategori, rata kiri
                                categories: categories,
                                lineWidth: 0,
                                tickLength: 0,
                                labels: {
                                    align: 'left',
                                    x: -getMarginLeft(),
                                    style: {
                                        color: '#475569',
                                        fontSize: '12px',
                                    },
                                },
                            },
                            {
                                // Angka, rata kanan
                                categories: data.map(String),
                                opposite: true,
                                linkedTo: 0,
                                lineWidth: 0,
                                tickLength: 0,
                                labels: {
                                    align: 'right',
                                    x: rightSpace - 4,
                                    style: {
                                        color: '#334155',
                                        fontSize: '12px',
                                        fontWeight: '700',
                                    },
                                },
                            },
                        ],
                        yAxis: {
                            min: 0,
                            max: maxValue,
                            allowDecimals: false,
                            visible: false,
                            gridLineWidth: 0,
                        },
                        tooltip: {
                            valueSuffix: ' konten',
                            valueDecimals: 0,
                        },
                        plotOptions: {
                            bar: {
                                grouping: false,
                                cursor: 'pointer',
                                point: {
                                    events: {
                                        click: chartClick(title, type)
                                    }
                                },
                                borderWidth: 0,
                                borderRadius: 6,
                                pointWidth: 15,
                                pointPadding: 0,
                                groupPadding: 0,
                                states: {
                                    hover: {
                                        enabled: false
                                    },
                                    inactive: {
                                        opacity: 1
                                    },
                                },
                            },
                        },
                        series: [{
                                name: 'Track',
                                data: data.map(() => maxValue),
                                color: '#F1F5F9',
                                enableMouseTracking: false,
                                animation: false,
                                dataLabels: {
                                    enabled: false
                                },
                                zIndex: 0,
                            },
                            {
                                name: 'Jumlah konten',
                                data: points,
                                dataLabels: {
                                    enabled: false
                                },
                                zIndex: 1,
                            },
                        ],
                    });

                    // Hitung ulang posisi track dan label saat ukuran layar berubah
                    window.addEventListener('resize', () => {
                        const marginLeft = getMarginLeft();
                        chart.update({
                            chart: {
                                marginLeft: marginLeft
                            },
                            xAxis: [{
                                labels: {
                                    x: -marginLeft
                                }
                            }],
                        }, true, false);
                    });
                }

                @if ($contentSectionChart !== null)
                    renderRankBarChart(
                        'content-section-chart',
                        {{ Illuminate\Support\Js::from($contentSectionChart['categories']) }},
                        {{ Illuminate\Support\Js::from($contentSectionChart['data']) }},
                        ['#4668DB', '#6EA5F5', '#9CC3F8'],
                        'Bagian',
                        'section'
                    );
                @endif

                @if ($contentPillarChart !== null)
                    renderRankBarChart(
                        'content-pillar-chart',
                        {{ Illuminate\Support\Js::from($contentPillarChart['categories']) }},
                        {{ Illuminate\Support\Js::from($contentPillarChart['data']) }},
                        ['#4668DB', '#4F86F0', '#6EA5F5', '#9CC3F8', '#2B52CF'],
                        'Pillar',
                        'pillar'
                    );
                @endif

                @if ($publicationChart !== null)
                    Highcharts.chart('publication-chart', {
                        chart: {
                            type: 'column',
                            backgroundColor: 'transparent',
                            style: {
                                fontFamily: 'inherit'
                            },
                            spacingLeft: 24,
                            spacingRight: 24,
                        },
                        title: {
                            text: null
                        },
                        xAxis: {
                            categories: {{ Illuminate\Support\Js::from($publicationChart['categories']) }},
                            title: {
                                text: null
                            },
                            lineColor: '#CBD5E1',
                            lineWidth: 2,
                            tickLength: 0,
                            labels: {
                                style: {
                                    fontSize: '14px',
                                    color: '#64748B',
                                },
                            },
                        },
                        yAxis: {
                            min: 0,
                            allowDecimals: false,
                            title: {
                                text: null
                            },
                            labels: {
                                enabled: false
                            },
                            gridLineColor: '#F1F5F9',
                            gridLineWidth: 1,
                        },
                        legend: {
                            enabled: true,
                            align: 'left',
                            verticalAlign: 'top',
                            symbolRadius: 3,
                            symbolWidth: 14,
                            symbolHeight: 14,
                            itemDistance: 20,
                            margin: 24,
                            itemStyle: {
                                fontSize: '16px',
                                fontWeight: 'normal',
                                color: '#475569',
                            },
                            itemHoverStyle: {
                                color: '#1E293B'
                            },
                        },
                        credits: {
                            enabled: false
                        },
                        exporting: {
                            enabled: false
                        },
                        tooltip: {
                            shared: true,
                            valueSuffix: ' konten',
                            valueDecimals: 0,
                            backgroundColor: 'rgba(15, 23, 42, 0.95)',
                            borderWidth: 0,
                            borderRadius: 8,
                            shadow: {
                                color: 'rgba(0, 0, 0, 0.15)',
                                offsetX: 0,
                                offsetY: 4,
                                opacity: 0.8,
                                width: 8
                            },
                            style: {
                                color: '#F8FAFC',
                                fontSize: '13px',
                                fontWeight: '500',
                            },
                        },
                        plotOptions: {
                            column: {
                                cursor: 'pointer',
                                point: {
                                    events: {
                                        click: chartClick('Publikasi', 'publication', {{ Illuminate\Support\Js::from($publicationChart['keys'] ?? $publicationChart['categories']) }})
                                    }
                                },
                                grouping: false,
                                pointWidth: 22,
                                borderWidth: 0,
                                borderRadius: 4,
                                dataLabels: {
                                    enabled: false
                                },
                                states: {
                                    inactive: {
                                        opacity: 1
                                    },
                                    hover: {
                                        brightness: 0.1,
                                    }
                                },
                            },
                        },
                        series: [{
                            name: 'Scheduled',
                            data: {{ Illuminate\Support\Js::from($publicationChart['scheduled']) }},
                            color: '#8B63F0',
                        }, {
                            name: 'Uploaded',
                            data: {{ Illuminate\Support\Js::from($publicationChart['uploaded']) }},
                            color: '#52B5A8',
                        }],
                    });
                @endif
            });
        </script>
    @endif

    {{-- Deadline Modal --}}
    @if ($allDeadlines && $allDeadlines->count() > 5)
        <div id="deadlineModal" class="hidden fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title"
            role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true"
                    onclick="closeDeadlineModal()"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
                <div
                    class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-4xl sm:w-full">
                    <div class="bg-white px-6 py-4 border-b border-gray-200">
                        <div class="flex items-center justify-between">
                            <h3 class="text-sm font-bold text-slate-900" id="modal-title">Semua Deadline Produksi</h3>
                            <button type="button" onclick="closeDeadlineModal()"
                                class="text-gray-400 hover:text-gray-500 focus:outline-none">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M6 18L18 6M6 6l12 12"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <div class="bg-white max-h-[600px] overflow-y-auto">
                        <div class="divide-y divide-gray-200">
                            @foreach ($allDeadlines as $content)
                                <div class="px-6 py-4 hover:bg-gray-50 transition-colors">
                                    <div class="flex items-start justify-between gap-4">
                                        <div class="flex-1 min-w-0">
                                            <a href="{{ route('super-admin.content-planning.show', $content->id) }}"
                                                class="text-blue-600 hover:text-blue-700 font-medium hover:underline block mb-1"
                                                onclick="closeDeadlineModal()">
                                                {{ Str::limit($content->title, 80) }}
                                                <x-content-origin :content="$content" />
                                            </a>
                                            <div
                                                class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-slate-600">
                                                <span class="inline-flex items-center gap-1">
                                                    <x-campus-label :campus="$content->campus" size="sm" />
                                                </span>
                                                @if ($content->section)
                                                    <span class="inline-flex items-center gap-1">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                            viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4">
                                                            </path>
                                                        </svg>
                                                        {{ $content->section }}
                                                    </span>
                                                @endif
                                                <span class="inline-flex items-center gap-1">
                                                    <x-status-badge :status="$content->status" />
                                                </span>
                                                @if ($content->pillar)
                                                    <span class="text-xs">{{ $content->pillar->name }}</span>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="shrink-0 text-right">
                                            <div
                                                class="text-sm font-semibold {{ $content->production_deadline->lt(today()) ? 'text-red-600' : ($content->production_deadline->isToday() || $content->production_deadline->diffInDays(now()) <= 2 ? 'text-amber-600' : 'text-slate-900') }}">
                                                {{ $content->production_deadline->format('d M Y') }}
                                            </div>
                                            <div class="text-xs text-slate-500 mt-0.5">
                                                @if ($content->production_deadline->lt(today()))
                                                    <span class="text-red-600 font-medium">Terlambat
                                                        {{ $content->production_deadline->diffForHumans() }}</span>
                                                @elseif ($content->production_deadline->isToday())
                                                    <span class="text-amber-600 font-medium">Hari ini</span>
                                                @else
                                                    {{ $content->production_deadline->diffForHumans() }}
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="bg-gray-50 px-6 py-4 border-t border-gray-200">
                        <button type="button" onclick="closeDeadlineModal()"
                            class="w-full sm:w-auto px-6 py-2 bg-white border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <script>
            function openDeadlineModal() {
                document.getElementById('deadlineModal').classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            }

            function closeDeadlineModal() {
                document.getElementById('deadlineModal').classList.add('hidden');
                document.body.style.overflow = '';
            }

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    closeDeadlineModal();
                }
            });
        </script>
    @endif
@endsection