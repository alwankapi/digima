@php
    $isSocialMediaDashboard = auth()->user()->role === \App\UserRole::AdminSocialMedia;
@endphp
<div class="flex justify-end"><a href="{{ route(auth()->user()->role->value.'.dashboard.pdf', $filters) }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Export PDF</a></div>
<form method="GET" action="{{ route(auth()->user()->role->value.'.dashboard') }}" data-filter-popover data-dashboard-filters class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div><h2 class="text-sm font-bold text-slate-900">Filter Dashboard</h2><p class="mt-1 text-xs text-slate-500">Berdasarkan tanggal draft konten. Perubahan berlaku setelah Terapkan Filter.</p></div>
                    <div class="relative shrink-0" data-filter-container>
                        <button type="button" data-filter-toggle aria-expanded="false" aria-controls="content-filter-panel"
                            class="inline-flex items-center gap-2 rounded-lg border border-gray-300 px-4 py-2 font-semibold text-slate-700 transition-colors hover:bg-blue-50 focus-visible:ring-2 focus-visible:ring-blue-500 aria-expanded:border-blue-200 aria-expanded:bg-blue-50 aria-expanded:text-blue-700">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true">
                                <path d="M3 6h3m4 0h11M3 12h11m4 0h3M3 18h3m4 0h11" />
                                <path d="M6 3v6m12 0v6M6 15v6" />
                            </svg>
                            Filter Dashboard
                        </button>
                        <div id="content-filter-panel" data-filter-panel hidden role="region" aria-label="Filter konten"
                            class="absolute right-0 top-full z-30 mt-2 w-[600px] max-w-[calc(100vw-4rem)] rounded-xl border border-blue-500 bg-white p-4 shadow-lg">
                            <div class="grid max-h-[60vh] grid-cols-2 gap-3 overflow-y-auto sm:grid-cols-3">
                                <label for="filter-period" class="grid gap-1.5 text-sm font-medium text-slate-700">
                                    <span>Periode (Tanggal Draft)</span>
                                    <select data-filter-label="Periode" id="filter-period" name="period" class="w-full min-w-0 rounded-lg border border-gray-300 px-3 py-2 text-sm">
                                        <option value="all" @selected(($filters['period'] ?? null) === 'all')>Semua periode</option>
                                        <option value="weekly" @selected(($filters['period'] ?? null) === 'weekly')>Mingguan</option>
                                        <option value="monthly" @selected(($filters['period'] ?? null) === 'monthly')>Bulanan</option>
                                        <option value="yearly" @selected(($filters['period'] ?? null) === 'yearly')>Tahunan</option>
                                        <option value="custom" @selected(($filters['period'] ?? null) === 'custom')>Custom</option>
                                    </select>
                                </label>
                                <div data-custom-period class="order-last col-span-full grid grid-cols-2 gap-3" @if(($filters['period'] ?? null) !== 'custom') hidden @endif>
                                    <label for="filter-start-date" class="grid gap-1.5 text-sm font-medium text-slate-700">
                                        <span>Tanggal Awal</span>
                                        <input type="date" data-filter-label="Tanggal Awal" id="filter-start-date" name="start_date" value="{{ ($filters['start_date'] ?? null) }}" @disabled(($filters['period'] ?? null) !== 'custom') class="w-full min-w-0 rounded-lg border border-gray-300 px-3 py-2 text-sm">
                                    </label>
                                    <label for="filter-end-date" class="grid gap-1.5 text-sm font-medium text-slate-700">
                                        <span>Tanggal Akhir</span>
                                        <input type="date" data-filter-label="Tanggal Akhir" id="filter-end-date" name="end_date" value="{{ ($filters['end_date'] ?? null) }}" @disabled(($filters['period'] ?? null) !== 'custom') class="w-full min-w-0 rounded-lg border border-gray-300 px-3 py-2 text-sm">
                                    </label>
                                </div>
                                <label for="filter-campus" class="grid gap-1.5 text-sm font-medium text-slate-700">
                                    <span>Kampus</span>
                                    <select data-filter-label="Kampus" id="filter-campus" name="campus" @disabled($isSocialMediaDashboard && $campuses->count() === 1)
                                        class="w-full min-w-0 text-sm px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                        @unless ($isSocialMediaDashboard && $campuses->count() === 1)
                                            <option value="">Semua kampus</option>
                                        @endunless
                                        @foreach ($campuses as $campus)
                                            <option value="{{ $campus->id }}" @selected(($filters['campus'] ?? null) == $campus->id)>{{ $campus->code }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label for="filter-section" class="grid gap-1.5 text-sm font-medium text-slate-700">
                                    <span>Bagian</span>
                                    <select data-filter-label="Bagian" id="filter-section" name="section" class="w-full min-w-0 rounded-lg border border-gray-300 px-3 py-2 text-sm">
                                        <option value="">Semua bagian</option>
                                        @foreach (['DIGIMA', 'Task Force', 'Marcom'] as $section)
                                            <option value="{{ $section }}" @selected(($filters['section'] ?? null) === $section)>{{ $section }}</option>
                                        @endforeach
                                        @unless ($isSocialMediaDashboard)
                                            <option value="none" @selected(($filters['section'] ?? null) === 'none')>Tanpa bagian</option>
                                        @endunless
                                    </select>
                                </label>
                                @unless ($isSocialMediaDashboard)
                                <label for="filter-pillar" class="grid gap-1.5 text-sm font-medium text-slate-700">
                                    <span>Content Pillar</span>
                                    <select data-filter-label="Content Pillar" id="filter-pillar" name="pillar"
                                        class="w-full min-w-0 text-sm px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                        <option value="">Semua Content Pillar</option>
                                        @foreach ($pillars as $pillar)
                                            <option value="{{ $pillar->id }}" @selected(($filters['pillar'] ?? null) == $pillar->id)>{{ $pillar->name }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label for="filter-type" class="grid gap-1.5 text-sm font-medium text-slate-700">
                                    <span>Jenis Konten</span>
                                    <select data-filter-label="Jenis Konten" id="filter-type" name="type"
                                        class="w-full min-w-0 text-sm px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                        <option value="">Semua Jenis Konten</option>
                                        @foreach ($types as $type)
                                            <option value="{{ $type->id }}" @selected(($filters['type'] ?? null) == $type->id)>{{ $type->name }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                @endunless
                                <label for="filter-status" class="grid gap-1.5 text-sm font-medium text-slate-700">
                                    <span>Status</span>
                                    <select data-filter-label="Status" id="filter-status" name="status"
                                        class="w-full min-w-0 text-sm px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                        <option value="">Semua status</option>
                                        @foreach (\App\ContentStatus::cases() as $status)
                                            <option value="{{ $status->value }}" @selected(($filters['status'] ?? null) === $status->value)>{{ $status->label() }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                @unless ($isSocialMediaDashboard)
                                <label class="grid gap-1.5 text-sm font-medium text-slate-700"><span>Platform</span><select name="platform" data-filter-label="Platform" class="rounded-lg border border-gray-300 px-3 py-2 text-sm"><option value="">Semua</option>@foreach($platforms as $option)<option value="{{ $option->id }}" @selected(($filters['platform'] ?? null) == $option->id)>{{ $option->name }}</option>@endforeach</select></label>
                                <label class="grid gap-1.5 text-sm font-medium text-slate-700"><span>Editor</span><select name="editor" data-filter-label="Editor" class="rounded-lg border border-gray-300 px-3 py-2 text-sm"><option value="">Semua</option>@foreach($editors as $option)<option value="{{ $option->id }}" @selected(($filters['editor'] ?? null) == $option->id)>{{ $option->name }}</option>@endforeach</select></label>
                                <label class="grid gap-1.5 text-sm font-medium text-slate-700"><span>Prioritas</span><select name="priority" data-filter-label="Prioritas" class="rounded-lg border border-gray-300 px-3 py-2 text-sm"><option value="">Semua</option><option value="1" @selected(($filters['priority'] ?? null) === '1')>Ya</option><option value="0" @selected(($filters['priority'] ?? null) === '0')>Tidak</option></select></label>
                                @endunless
                            </div>
                            <div class="mt-4 flex items-center justify-between border-t border-gray-100 pt-3">
                                <a href="{{ route(auth()->user()->role->value.'.dashboard') }}" class="rounded-lg px-2 py-2 text-sm font-medium text-slate-500 hover:text-slate-900">Reset Filter</a>
                                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Terapkan Filter</button>
                            </div>
                        </div>
                    </div>
    </div>
    @if (request()->anyFilled(['period', 'campus', 'section', 'pillar', 'type', 'status', 'platform', 'editor', 'priority']))
        @php
            $filterLabels = [
                'period' => ['Periode', ['all' => 'Semua periode', 'monthly' => 'Bulanan', 'weekly' => 'Mingguan', 'yearly' => 'Tahunan', 'custom' => 'Custom'][$filters['period']]],
                'campus' => ['Kampus', $campuses->firstWhere('id', $filters['campus'] ?? null)?->code],
                'section' => ['Bagian', ($filters['section'] ?? null) === 'none' ? 'Tanpa bagian' : ($filters['section'] ?? null)],
                'pillar' => ['Content Pillar', $pillars->firstWhere('id', $filters['pillar'] ?? null)?->name],
                'type' => ['Jenis Konten', $types->firstWhere('id', $filters['type'] ?? null)?->name],
                'platform' => ['Platform', $platforms->firstWhere('id', $filters['platform'] ?? null)?->name],
                'editor' => ['Editor', $editors->firstWhere('id', $filters['editor'] ?? null)?->name],
                'priority' => ['Prioritas', isset($filters['priority']) ? ($filters['priority'] ? 'Ya' : 'Tidak') : null],
                'status' => ['Status', \App\ContentStatus::tryFrom($filters['status'] ?? '')?->label()],
                'start_date' => ['Tanggal Awal', $filters['start_date'] ?? null],
                'end_date' => ['Tanggal Akhir', $filters['end_date'] ?? null],
            ];
        @endphp
        <div class="mt-3 flex flex-wrap items-center gap-2" aria-label="Filter aktif">
            @foreach ($filterLabels as $key => [$label, $value])
                @if (request()->filled($key) && $value)
                    @php
                        $remainingFilters = \Illuminate\Support\Arr::except($filters, in_array($key, ['period', 'start_date', 'end_date'], true) ? ['period', 'start_date', 'end_date'] : [$key]);
                    @endphp
                    <a href="{{ route(auth()->user()->role->value.'.dashboard', $remainingFilters) }}" aria-label="Hapus filter {{ $label }}: {{ $value }}"
                        class="inline-flex items-center gap-2 rounded-full border border-blue-100 bg-blue-50 px-3 py-1 text-xs font-medium text-blue-700 hover:bg-blue-100">
                        {{ $label }}: {{ $value }} <span aria-hidden="true">×</span>
                    </a>
                @endif
            @endforeach
            <a href="{{ route(auth()->user()->role->value.'.dashboard') }}" class="rounded-lg px-2 py-1 text-xs font-medium text-slate-500 hover:text-slate-900">Hapus semua</a>
        </div>
    @endif
</form>
