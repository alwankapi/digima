@extends('layouts.app')
@section('description', 'Kelola perencanaan konten, penugasan Editor, prioritas syuting, dan progres produksi.')
@section('content')
    @php
        $statusColors = [
            'To Do' => '#97A3B6',
            'Filmed' => '#6FA6F4',
            'On Progress' => '#49A4E3',
            'For Review' => '#EAA13B',
        ];
        $kpiCardFilters = \Illuminate\Support\Arr::except(array_merge($filters, ['search' => request('search')]), ['status', 'scope', 'page']);
        if (! filled($kpiCardFilters['search'])) {
            unset($kpiCardFilters['search']);
        }
        if (($kpiCardFilters['period'] ?? null) === 'all') {
            unset($kpiCardFilters['period']);
        }
    @endphp

    <div data-workspace-region="planner-counts" class="mb-6 grid grid-cols-2 gap-3 md:grid-cols-3 2xl:grid-cols-6">
        <a aria-label="Total Konten: {{ $kpiCounts['Total Konten'] }} konten" class="block rounded-xl border {{ !request('status') && !request('scope') ? 'border-blue-500' : 'border-gray-200' }} bg-white p-3 shadow-sm transition-shadow hover:shadow-md focus-visible:ring-2 focus-visible:ring-blue-600 sm:p-4"
            href="{{ route('content-planning.index', $kpiCardFilters) }}">
            <span class="inline-flex rounded-lg bg-blue-50 p-2 text-blue-600"><x-icon name="content-planning" /></span>
            <p class="mt-3 text-xs font-semibold text-slate-500">Total Konten</p>
            <p class="mt-1 text-3xl font-bold text-slate-900">{{ $kpiCounts['Total Konten'] }}</p>
            <p class="mt-2 text-xs text-slate-500">Konten sesuai filter</p>
        </a>
        @foreach (['To Do', 'Filmed', 'On Progress', 'For Review'] as $statusLabel)
            @php
                $status = match($statusLabel) {
                    'To Do' => \App\ContentStatus::ToDo,
                    'Filmed' => \App\ContentStatus::Filmed,
                    'On Progress' => \App\ContentStatus::OnProgress,
                    'For Review' => \App\ContentStatus::ForReview,
                };
            @endphp
            <a aria-label="{{ $statusLabel }}: {{ $kpiCounts[$statusLabel] }} konten" class="block rounded-xl border {{ request('status') === $status->value ? 'border-blue-500' : 'border-gray-200' }} bg-white p-3 shadow-sm transition-shadow hover:shadow-md focus-visible:ring-2 focus-visible:ring-blue-600 sm:p-4"
                href="{{ route('content-planning.index', array_merge($kpiCardFilters, ['status' => $status->value])) }}">
                <span class="inline-flex rounded-lg bg-[var(--status-color)]/10 p-2 text-[var(--status-color)]" style="--status-color: {{ $statusColors[$statusLabel] }}"><x-icon name="content-planning" /></span>
                <p class="mt-3 text-xs font-semibold text-slate-500">{{ $statusLabel }}</p>
                <p class="mt-1 text-3xl font-bold text-slate-900">{{ $kpiCounts[$statusLabel] }}</p>
                <p class="mt-2 text-xs text-slate-500">Status {{ $status->label() }}</p>
            </a>
        @endforeach
        <a aria-label="Overdue: {{ $kpiCounts['Overdue'] }} konten" class="block rounded-xl border {{ request('scope') === 'overdue' ? 'border-blue-500' : 'border-gray-200' }} bg-white p-3 shadow-sm transition-shadow hover:shadow-md focus-visible:ring-2 focus-visible:ring-blue-600 sm:p-4"
            href="{{ route('content-planning.index', array_merge($kpiCardFilters, ['scope' => 'overdue'])) }}">
            <span class="inline-flex rounded-lg bg-red-100 p-2 text-red-600"><x-icon name="overdue" /></span>
            <p class="mt-3 text-xs font-semibold text-slate-500">Overdue</p>
            <p class="mt-1 text-3xl font-bold text-slate-900">{{ $kpiCounts['Overdue'] }}</p>
            <p class="mt-2 text-xs text-slate-500">Deadline lewat, belum selesai</p>
        </a>
    </div>
    <section class="bg-white border border-gray-200 rounded-xl shadow-sm">
        <div class="flex flex-col gap-4 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between px-6 py-4 border-b border-gray-200">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Daftar Konten</h2>
                <p class="text-sm text-slate-500 mt-1"><span data-workspace-region="planner-total">{{ $contents->total() }} konten sesuai kriteria saat ini.</span></p>
            </div>
            <div class="flex flex-wrap gap-2.5">
                <button type="button" popovertarget="import-dialog" aria-label="Import data"
                    class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-gray-300 text-slate-700 rounded-lg font-semibold hover:bg-gray-50 transition-colors min-h-11">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                        <polyline points="17 8 12 3 7 8" />
                        <line x1="12" y1="3" x2="12" y2="15" />
                    </svg>
                    Import
                </button>
                <div class="relative">
                    <button type="button" popovertarget="export-menu" aria-label="Export data"
                        class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-gray-300 text-slate-700 rounded-lg font-semibold hover:bg-gray-50 transition-colors min-h-11">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                            <polyline points="7 10 12 15 17 10" />
                            <line x1="12" y1="15" x2="12" y2="3" />
                        </svg>
                        Export
                    </button>
                    <div id="export-menu" popover data-action-menu class="fixed m-0 w-48 rounded-xl border border-gray-200 bg-white p-1.5 text-sm shadow-lg">
                        <a href="{{ route('content-planning.export.excel', request()->query()) }}" class="flex items-center gap-2 rounded-lg px-3 py-2 text-slate-700 hover:bg-gray-50">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                                <polyline points="14 2 14 8 20 8" />
                                <line x1="16" y1="13" x2="8" y2="13" />
                                <line x1="16" y1="17" x2="8" y2="17" />
                                <polyline points="10 9 9 9 8 9" />
                            </svg>
                            Export Excel
                        </a>
                        <a href="{{ route('content-planning.export.pdf', request()->query()) }}" class="flex items-center gap-2 rounded-lg px-3 py-2 text-slate-700 hover:bg-gray-50">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                                <polyline points="14 2 14 8 20 8" />
                                <line x1="16" y1="13" x2="8" y2="13" />
                                <line x1="16" y1="17" x2="8" y2="17" />
                            </svg>
                            Export PDF
                        </a>
                    </div>
                </div>
                <a class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-colors min-h-11"
                    href="{{ route('content-planning.create') }}">
                    <x-icon name="plus" /> Buat Konten
                </a>
            </div>
        </div>
        <div class="p-6">
            <form method="GET" data-filter-popover class="mb-6">
                @if (request('scope') === 'overdue')
                    <input type="hidden" name="scope" value="overdue" data-filter-label="KPI">
                @endif
                <div class="flex items-center gap-3">
                    <input name="search" value="{{ request('search') }}" placeholder="Cari tema konten..."
                        aria-label="Cari tema konten"
                        class="min-w-0 flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <div class="relative shrink-0" data-filter-container>
                        <button type="button" data-filter-toggle aria-expanded="false" aria-controls="content-filter-panel"
                            class="inline-flex items-center gap-2 rounded-lg border border-gray-300 px-4 py-2 font-semibold text-slate-700 transition-colors hover:bg-blue-50 focus-visible:ring-2 focus-visible:ring-blue-500 aria-expanded:border-blue-200 aria-expanded:bg-blue-50 aria-expanded:text-blue-700">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true">
                                <path d="M3 6h3m4 0h11M3 12h11m4 0h3M3 18h3m4 0h11" />
                                <path d="M6 3v6m12 0v6M6 15v6" />
                            </svg>
                            Filter
                            <span data-filter-count hidden class="inline-flex min-w-5 items-center justify-center rounded-full bg-blue-600 px-1.5 text-xs leading-5 text-white"></span>
                        </button>
                        <div id="content-filter-panel" data-filter-panel hidden role="region" aria-label="Filter konten"
                            class="absolute right-0 top-full z-30 mt-2 w-full min-w-[300px] max-w-[600px] rounded-xl border border-blue-500 bg-white p-4 shadow-lg">
                            <div class="grid max-h-[60vh] grid-cols-2 gap-3 overflow-y-auto sm:grid-cols-3">
                                <label for="filter-period" class="grid gap-1.5 text-sm font-medium text-slate-700">
                                    <span>Periode (Tanggal Draft)</span>
                                    <select data-filter-label="Periode" id="filter-period" name="period" class="w-full min-w-0 rounded-lg border border-gray-300 px-3 py-2 text-sm">
                                        <option value="" @selected(! request()->filled('period') || request('period') === 'all')>Semua periode</option>
                                        <option value="weekly" @selected(request('period') === 'weekly')>Mingguan</option>
                                        <option value="monthly" @selected(request('period') === 'monthly')>Bulanan</option>
                                        <option value="yearly" @selected(request('period') === 'yearly')>Tahunan</option>
                                        <option value="custom" @selected(request('period') === 'custom')>Custom</option>
                                    </select>
                                </label>
                                <div data-custom-period class="order-last col-span-full grid grid-cols-2 gap-3" @if(request('period') !== 'custom') hidden @endif>
                                    <label for="filter-start-date" class="grid gap-1.5 text-sm font-medium text-slate-700">
                                        <span>Tanggal Awal</span>
                                        <input type="date" data-filter-label="Tanggal Awal" id="filter-start-date" name="start_date" value="{{ request('start_date') }}" @disabled(request('period') !== 'custom') class="w-full min-w-0 rounded-lg border border-gray-300 px-3 py-2 text-sm">
                                    </label>
                                    <label for="filter-end-date" class="grid gap-1.5 text-sm font-medium text-slate-700">
                                        <span>Tanggal Akhir</span>
                                        <input type="date" data-filter-label="Tanggal Akhir" id="filter-end-date" name="end_date" value="{{ request('end_date') }}" @disabled(request('period') !== 'custom') class="w-full min-w-0 rounded-lg border border-gray-300 px-3 py-2 text-sm">
                                    </label>
                                </div>
                                <label for="filter-campus" class="grid gap-1.5 text-sm font-medium text-slate-700">
                                    <span>Kampus</span>
                                    <select data-filter-label="Kampus" id="filter-campus" name="campus"
                                        class="w-full min-w-0 text-sm px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                        <option value="">Semua kampus</option>
                                        @foreach ($campuses as $campus)
                                            <option value="{{ $campus->id }}" @selected(request('campus') == $campus->id)>{{ $campus->code }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label for="filter-section" class="grid gap-1.5 text-sm font-medium text-slate-700">
                                    <span>Bagian</span>
                                    <select data-filter-label="Bagian" id="filter-section" name="section" class="w-full min-w-0 rounded-lg border border-gray-300 px-3 py-2 text-sm">
                                        <option value="">Semua bagian</option>
                                        @foreach (['DIGIMA', 'Task Force', 'Marcom'] as $section)
                                            <option value="{{ $section }}" @selected(request('section') === $section)>{{ $section }}</option>
                                        @endforeach
                                        <option value="none" @selected(request('section') === 'none')>Tanpa bagian</option>
                                    </select>
                                </label>
                                <label for="filter-pillar" class="grid gap-1.5 text-sm font-medium text-slate-700">
                                    <span>Content Pillar</span>
                                    <select data-filter-label="Content Pillar" id="filter-pillar" name="pillar"
                                        class="w-full min-w-0 text-sm px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                        <option value="">Semua Content Pillar</option>
                                        @foreach ($pillars as $pillar)
                                            <option value="{{ $pillar->id }}" @selected(request('pillar') == $pillar->id)>{{ $pillar->name }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label for="filter-type" class="grid gap-1.5 text-sm font-medium text-slate-700">
                                    <span>Jenis Konten</span>
                                    <select data-filter-label="Jenis Konten" id="filter-type" name="type"
                                        class="w-full min-w-0 text-sm px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                        <option value="">Semua Jenis Konten</option>
                                        @foreach ($types as $type)
                                            <option value="{{ $type->id }}" @selected(request('type') == $type->id)>{{ $type->name }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label for="filter-platform" class="grid gap-1.5 text-sm font-medium text-slate-700">
                                    <span>Platform</span>
                                    <select data-filter-label="Platform" id="filter-platform" name="platform" class="w-full min-w-0 rounded-lg border border-gray-300 px-3 py-2 text-sm">
                                        <option value="">Semua platform</option>
                                        @foreach ($platforms as $platform)
                                            <option value="{{ $platform->id }}" @selected(request('platform') == $platform->id)>{{ $platform->name }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label for="filter-status" class="grid gap-1.5 text-sm font-medium text-slate-700">
                                    <span>Status</span>
                                    <select data-filter-label="Status" id="filter-status" name="status"
                                        class="w-full min-w-0 text-sm px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                        <option value="">Semua status</option>
                                        @foreach (\App\ContentStatus::cases() as $status)
                                            <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label for="filter-editor" class="grid gap-1.5 text-sm font-medium text-slate-700">
                                    <span>Editor</span>
                                    <select data-filter-label="Editor" id="filter-editor" name="editor" class="w-full min-w-0 rounded-lg border border-gray-300 px-3 py-2 text-sm">
                                        <option value="">Semua editor</option>
                                        @foreach ($editors as $editor)
                                            <option value="{{ $editor->id }}" @selected(request('editor') == $editor->id)>{{ $editor->name }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label for="filter-priority" class="grid gap-1.5 text-sm font-medium text-slate-700">
                                    <span>Priority</span>
                                    <select data-filter-label="Priority" id="filter-priority" name="priority" class="w-full min-w-0 rounded-lg border border-gray-300 px-3 py-2 text-sm">
                                        <option value="">Semua priority</option>
                                        <option value="1" @selected(request('priority') === '1')>Prioritas</option>
                                        <option value="0" @selected(request('priority') === '0')>Non-prioritas</option>
                                    </select>
                                </label>
                            </div>
                            <div class="mt-4 flex items-center justify-between border-t border-gray-100 pt-3">
                                <button type="button" data-filter-reset class="rounded-lg px-2 py-2 text-sm font-medium text-slate-500 hover:text-slate-900">Reset</button>
                                <button type="submit" data-filter-done class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:ring-2 focus-visible:ring-blue-500">Selesai</button>
                            </div>
                        </div>
                    </div>
                </div>
                <div data-filter-chips hidden class="mt-3 flex flex-wrap items-center gap-2" aria-label="Filter aktif"></div>
            </form>
            <p class="flex items-center gap-2.5 text-sm text-slate-600">
                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-amber-500/15" aria-hidden="true">
                    <svg class="h-[15px] w-[15px] fill-amber-400 stroke-amber-600" viewBox="0 0 24 24"
                        stroke-width="1.6" stroke-linejoin="round">
                        <polygon points="12,2.5 15,8.8 21.8,9.6 16.8,14.3 18.1,21 12,17.7 5.9,21 7.2,14.3 2.2,9.6 9,8.8" />
                    </svg>
                </span>
                <span>Badge bintang menandakan konten prioritas.</span>
            </p>
        </div>

        <div data-workspace-region="planner-table" class="overflow-x-auto">
            <table class="responsive-list w-full text-center align-top [&_th]:text-center">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-3 whitespace-nowrap text-left text-xs font-bold text-slate-700 uppercase tracking-wider">Tema Konten</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">Kampus
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">Bagian</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">Pillar</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">Jenis</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">Deadline</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($contents as $content)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td data-label="Tema Konten" class="px-4 py-3 whitespace-nowrap text-left">
                                <a href="{{ route('content-planning.show', $content) }}" class="block">
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex h-6 w-6 shrink-0 items-center justify-center">
                                            @if ($content->is_priority)
                                                <span class="flex h-6 w-6 items-center justify-center rounded-md bg-amber-500/15"
                                                    title="Prioritas">
                                                    <svg class="h-[15px] w-[15px] fill-amber-400 stroke-amber-600"
                                                        viewBox="0 0 24 24" stroke-width="1.6" stroke-linejoin="round"
                                                        role="img" aria-label="Prioritas">
                                                        <polygon points="12,2.5 15,8.8 21.8,9.6 16.8,14.3 18.1,21 12,17.7 5.9,21 7.2,14.3 2.2,9.6 9,8.8" />
                                                    </svg>
                                                </span>
                                            @endif
                                        </span>
                                        <span class="font-semibold text-slate-900">{{ $content->title }}</span>
                                        <x-content-origin :content="$content" />
                                    </div>
                                </a>
                            </td>
                            <td data-label="Kampus" class="px-6 py-4 text-sm text-slate-600"><x-campus-label :campus="$content->campus" size="sm" /></td>
                            <td data-label="Bagian" class="px-6 py-4"><x-section-badge :section="$content->section" /></td>
                            <td data-label="Pillar" class="px-6 py-4 text-sm text-slate-600">{{ $content->pillar?->name ?? '—' }}</td>
                            <td data-label="Jenis" class="px-6 py-4 text-sm text-slate-600">{{ $content->type?->name ?? '—' }}</td>
                            <td data-label="Status" class="px-6 py-4"><x-status-badge :status="$content->status" /></td>
                            <td data-label="Deadline" class="px-6 py-4 whitespace-nowrap text-sm text-slate-600">
                                {{ $content->production_deadline?->timezone('Asia/Jakarta')->format('d M Y H:i \W\I\B') ?? '—' }}</td>
                            <td data-label="Aksi" class="list-menu-cell px-6 py-4">
                                <button type="button" popovertarget="content-actions-{{ $content->id }}"
                                    aria-label="Aksi konten {{ $content->title }}"
                                    class="inline-flex size-9 items-center justify-center rounded-lg border border-gray-200 text-slate-600 hover:bg-gray-100 focus-visible:ring-2 focus-visible:ring-blue-500">
                                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="2" /><circle cx="12" cy="12" r="2" /><circle cx="12" cy="19" r="2" /></svg>
                                </button>
                                <div id="content-actions-{{ $content->id }}" popover data-action-menu
                                    class="fixed m-0 w-52 rounded-xl border border-gray-200 bg-white p-1.5 text-left text-sm shadow-lg">
                                    <a href="{{ route('content-planning.show', $content) }}" class="block rounded-lg px-3 py-2 text-slate-700 hover:bg-gray-50">Detail Konten</a>
                                    <a href="{{ route('content-planning.edit', $content) }}" class="block rounded-lg px-3 py-2 text-slate-700 hover:bg-gray-50">Edit Konten</a>
                                    @if ($content->section !== 'Marcom' && $content->status === \App\ContentStatus::ToDo)
                                        <form method="POST" action="{{ route('content-planning.priority', $content) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="is_priority" value="{{ $content->is_priority ? '0' : '1' }}">
                                            <button type="submit" class="w-full rounded-lg px-3 py-2 text-left text-slate-700 hover:bg-gray-50">{{ $content->is_priority ? 'Hapus Prioritas' : 'Jadikan Prioritas' }}</button>
                                        </form>
                                    @else
                                        <button type="button" disabled class="w-full cursor-not-allowed rounded-lg px-3 py-2 text-left text-slate-400" title="Prioritas hanya tersedia untuk konten To Do selain Marcom">Jadikan Prioritas</button>
                                    @endif
                                    @if ($content->status !== \App\ContentStatus::Canceled)
                                        <button type="button" onclick="this.closest('[popover]').hidePopover(); document.getElementById('cancel-content-{{ $content->id }}').showModal()" class="w-full rounded-lg px-3 py-2 text-left text-red-600 hover:bg-red-50">Batalkan Konten</button>
                                    @else
                                        <form method="POST" action="{{ route('content-planning.reactivate', $content) }}" onsubmit="return confirm('Aktifkan kembali konten ke status sebelum dibatalkan?')">
                                            @csrf
                                            <button type="submit" class="w-full rounded-lg px-3 py-2 text-left text-blue-600 hover:bg-blue-50">Reaktivasi Konten</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-16">
                                <div class="text-center">
                                    <h2 class="text-xl font-bold text-slate-900 mb-2">Belum ada konten yang sesuai.</h2>
                                    <a class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-colors mt-4"
                                        href="{{ route('content-planning.create') }}">Buat Konten</a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div data-workspace-region="planner-pagination">
        @if ($contents->hasPages())
            <div class="content-planning-pagination px-6 py-4 border-t border-gray-200">
                @include('content-planning._compact-pagination', ['paginator' => $contents])
            </div>
        @endif
        </div>
    </section>

    <div data-workspace-region="planner-dialogs">
    @foreach ($contents as $content)
        @if ($content->status !== \App\ContentStatus::Canceled)
            @include('content-planning._cancel-dialog')
        @endif
    @endforeach
    </div>
    @include('content-planning._import-dialog')
@endsection
