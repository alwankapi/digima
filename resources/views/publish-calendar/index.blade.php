@extends('layouts.app')
@section('description', 'Kalender publikasi konten dengan tanggal yang sudah dijadwalkan.')
@section('content')
    <section class="publication-calendar min-w-0 bg-white border border-gray-200 rounded-xl shadow-sm">
        <div class="px-6 py-4 border-b border-gray-200">
            <h2 class="text-2xl font-bold text-slate-900">{{ $date->locale('id')->translatedFormat('F Y') }}</h2>
        </div>

        <div class="p-6">
            <form method="GET" data-auto-filter class="flex flex-wrap gap-3 mb-6" id="filterForm">
                <input type="search" name="search" placeholder="Cari konten atau kode..." value="{{ request('search') }}"
                    class="flex-1 min-w-[150px] px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                <select name="campus_id"
                    class="min-w-[150px] px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option value="">Semua Kampus</option>
                    @foreach ($campuses as $campus)
                        <option value="{{ $campus->id }}" @selected(request('campus_id', request('campus')) == $campus->id)>{{ $campus->code }}</option>
                    @endforeach
                </select>
                <select name="status"
                    class="min-w-[150px] px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option value="">Semua Status</option>
                    <option value="done" @selected(request('status') === 'done')>Done</option>
                    <option value="scheduled" @selected(request('status') === 'scheduled')>Scheduled</option>
                    <option value="uploaded" @selected(request('status') === 'uploaded')>Uploaded</option>
                </select>
                <select name="section"
                    class="min-w-[150px] px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option value="">Semua Bagian</option>
                    <option value="DIGIMA" @selected(request('section') === 'DIGIMA')>DIGIMA</option>
                    <option value="Task Force" @selected(request('section') === 'Task Force')>Task Force</option>
                    <option value="Marcom" @selected(request('section') === 'Marcom')>Marcom</option>
                </select>
                @if (request()->anyFilled(['search', 'campus', 'campus_id', 'status', 'section', 'month', 'year']))
                    <a href="{{ route('publish-calendar.index', ['year' => now()->year, 'month' => now()->month]) }}"
                        class="px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors">Reset</a>
                @endif
                <input type="hidden" name="month" id="monthInput" value="{{ request('month', $date->month) }}">
                <input type="hidden" name="year" id="yearInput" value="{{ request('year', $date->year) }}">
            </form>

            @if (auth()->user()->role === \App\UserRole::AdminSocialMedia && $campuses->isEmpty())
                <div class="text-center py-16">
                    <p class="text-slate-500" role="status">Belum ada kampus yang ditugaskan. Hubungi Super Admin.</p>
                </div>
            @elseif($contents->isEmpty())
                <div class="text-center py-16">
                    <p class="text-slate-500" role="status">Belum ada jadwal publikasi pada periode ini.</p>
                </div>
            @endif
            @if (auth()->user()->role === \App\UserRole::TaskForce)
                <div class="flex gap-3 mb-6">
                    <a class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-colors"
                        href="{{ route('task-force.index') }}">Konten Jadi</a>
                    <a class="inline-flex items-center gap-2 px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors"
                        href="{{ route('task-force.create') }}">Kirim Konten Jadi</a>
                </div>
            @endif
            <div class="flex flex-wrap items-center justify-between gap-4 mb-6" aria-label="Legenda status publikasi">
                <div class="flex items-center gap-3 flex-wrap">
                    <span class="text-sm font-semibold text-slate-700">Status:</span>
                    <x-status-badge :status="\App\ContentStatus::Done" />
                    <x-status-badge :status="\App\ContentStatus::Scheduled" />
                    <x-status-badge :status="\App\ContentStatus::Uploaded" />
                </div>
                <div class="calendar-navigation flex items-center gap-2 flex-wrap">
                    <a href="{{ route('publish-calendar.index', request()->except(['year', 'month'])) }}"
                        class="px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors">Bulan
                        ini</a>
                    <a href="{{ route('publish-calendar.index', array_merge(request()->except(['year', 'month']), ['year' => $date->copy()->subMonth()->year, 'month' => $date->copy()->subMonth()->month])) }}"
                        class="px-3 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors" aria-label="Bulan sebelumnya">‹</a>
                    <select
                        class="px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors appearance-none cursor-pointer"
                        name="monthSelect" id="monthSelect" aria-label="Bulan publikasi"
                        onchange="document.getElementById('monthInput').value = this.value; document.getElementById('filterForm').submit()">
                        <option value="">Pilih Bulan</option>
                        @php $months = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember']; @endphp
                        @foreach ($months as $monthNum => $monthName)
                            <option value="{{ $monthNum }}" @selected($date->month == $monthNum)>{{ $monthName }}</option>
                        @endforeach
                    </select>
                    <select
                        class="px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors appearance-none cursor-pointer"
                        name="yearSelect" id="yearSelect" aria-label="Tahun publikasi"
                        onchange="document.getElementById('yearInput').value = this.value; document.getElementById('filterForm').submit()">
                        <option value="">Pilih Tahun</option>
                        @php
                            $currentYear = now()->year;
                            $yearRange = range($currentYear - 5, $currentYear + 5);
                        @endphp
                        @foreach ($yearRange as $yearNum)
                            <option value="{{ $yearNum }}" @selected($date->year == $yearNum)>{{ $yearNum }}</option>
                        @endforeach
                    </select>
                    <a href="{{ route('publish-calendar.index', array_merge(request()->except(['year', 'month']), ['year' => $date->copy()->addMonth()->year, 'month' => $date->copy()->addMonth()->month])) }}"
                        class="px-3 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors" aria-label="Bulan berikutnya">›</a>
                </div>
            </div>
        </div>

        <div class="calendar-container px-6 py-4 border-gray-200" role="region"
            aria-label="Kalender publikasi">
            <div class="min-w-0">
                <!-- Calendar Header -->
                <div class="calendar-weekdays grid grid-cols-7 bg-slate-100 border-b-2 border-slate-300">
                    <div class="px-3 py-3 text-center text-xs font-bold text-slate-700 uppercase border-r border-slate-200">Senin</div>
                    <div class="px-3 py-3 text-center text-xs font-bold text-slate-700 uppercase border-r border-slate-200">Selasa</div>
                    <div class="px-3 py-3 text-center text-xs font-bold text-slate-700 uppercase border-r border-slate-200">Rabu</div>
                    <div class="px-3 py-3 text-center text-xs font-bold text-slate-700 uppercase border-r border-slate-200">Kamis</div>
                    <div class="px-3 py-3 text-center text-xs font-bold text-slate-700 uppercase border-r border-slate-200">Jumat</div>
                    <div class="px-3 py-3 text-center text-xs font-bold text-slate-700 uppercase border-r border-slate-200">Sabtu</div>
                    <div class="px-3 py-3 text-center text-xs font-bold text-slate-700 uppercase">Minggu</div>
                </div>

                <!-- Calendar Grid -->
                <div class="grid grid-cols-7 auto-rows-fr">
                @php
                    $current = $startOfCalendar->copy();
                    $eventsByDate = $contents->groupBy(fn($c) => $c->publication_date->format('Y-m-d'));
                @endphp

                @while ($current <= $endOfCalendar)
                    <div
                        class="calendar-day relative min-w-0 bg-white p-2 min-h-[140px] border-l border-b border-r border-gray-200 {{ $current->month !== $date->month ? 'bg-gray-50 opacity-60' : '' }} {{ $current->isToday() ? 'bg-blue-50 ring-2 ring-inset ring-blue-500' : '' }}">
                        @php
                            $dateKey = $current->format('Y-m-d');
                            $dayUrl = route('publish-calendar.index', array_merge(request()->only(['search', 'campus', 'campus_id', 'status', 'section']), ['date' => $dateKey]));
                        @endphp
                        <a href="{{ $dayUrl }}" aria-label="Lihat konten tanggal {{ $current->format('d-m-Y') }}"
                            class="calendar-date block text-sm font-bold rounded hover:underline focus:ring-2 focus:ring-blue-500 {{ isset($eventsByDate[$dateKey]) ? 'mb-2' : 'absolute inset-0 p-2 hover:bg-blue-50/50 focus:ring-inset' }} {{ $current->isToday() ? 'text-blue-600' : 'text-slate-700' }}">
                            {{ $current->day }}</a>
                        @if (isset($eventsByDate[$dateKey]))
                            <a href="{{ $dayUrl }}" class="calendar-count hidden text-center text-[10px] font-semibold text-blue-700" aria-label="{{ $eventsByDate[$dateKey]->count() }} konten tanggal {{ $current->format('d-m-Y') }}">
                                {{ $eventsByDate[$dateKey]->count() }}<span class="sr-only"> konten</span>
                            </a>
                            <div class="calendar-events space-y-1.5">
                                @foreach ($eventsByDate[$dateKey]->take(2) as $content)
                                    @include('publish-calendar.event', ['content' => $content])
                                @endforeach
                                @if ($eventsByDate[$dateKey]->count() > 2)
                                    <a href="{{ $dayUrl }}" class="block text-xs text-blue-600 font-semibold hover:underline">
                                        +{{ $eventsByDate[$dateKey]->count() - 2 }} more
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>
                    @php $current->addDay(); @endphp
                @endwhile
                </div>
            </div>
        </div>
    </section>

@endsection
