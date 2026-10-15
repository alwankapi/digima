@extends('layouts.app')
@section('description', 'Kalender publikasi konten dengan tanggal yang sudah dijadwalkan.')
@section('content')
    <section class="panel publish-calendar">
        <div class="panel-head">
            <h2>{{ $date->locale('id')->translatedFormat('F Y') }}</h2>
        </div>

        <div style="margin:20px">
            <form method="GET" class="filter-bar" style="display:flex;gap:12px;flex-wrap:wrap" id="filterForm">
                <input type="search" name="search" placeholder="Cari konten atau kode..." value="{{ request('search') }}"
                    style="flex:1;min-width:150px" oninput="document.getElementById('filterForm').submit()">
                <select name="campus_id" style="min-width:150px" onchange="document.getElementById('filterForm').submit()">
                    <option value="">Semua Kampus</option>
                    @foreach ($campuses as $campus)
                        <option value="{{ $campus->id }}" @selected(request('campus_id', request('campus')) == $campus->id)>{{ $campus->code }}</option>
                    @endforeach
                </select>
                <select name="status" style="min-width:150px" onchange="document.getElementById('filterForm').submit()">
                    <option value="">Semua Status</option>
                    <option value="done" @selected(request('status') === 'done')>Done</option>
                    <option value="scheduled" @selected(request('status') === 'scheduled')>Scheduled</option>
                    <option value="uploaded" @selected(request('status') === 'uploaded')>Uploaded</option>
                </select>
                <select name="section" style="min-width:150px" onchange="document.getElementById('filterForm').submit()">
                    <option value="">Semua Bagian</option>
                    <option value="DIGIMA" @selected(request('section') === 'DIGIMA')>DIGIMA</option>
                    <option value="Task Force" @selected(request('section') === 'Task Force')>Task Force</option>
                    <option value="Marcom" @selected(request('section') === 'Marcom')>Marcom</option>
                </select>
                @if (request()->anyFilled(['search', 'campus', 'campus_id', 'status', 'section', 'month', 'year']))
                    <a href="{{ route('publish-calendar.index', ['year' => now()->year, 'month' => now()->month]) }}"
                        class="btn">Reset</a>
                @endif
                <!-- Hidden inputs untuk preserve filter saat month/year berubah -->
                <input type="hidden" name="month" id="monthInput" value="{{ request('month', $date->month) }}">
                <input type="hidden" name="year" id="yearInput" value="{{ request('year', $date->year) }}">
            </form>

            @if (auth()->user()->role === \App\UserRole::AdminSocialMedia && $campuses->isEmpty())
                <p class="empty-state" role="status">Belum ada kampus yang ditugaskan. Hubungi Super Admin.</p>
            @elseif($contents->isEmpty())
                <p class="empty-state" role="status">Belum ada jadwal publikasi pada periode ini.</p>
            @endif
            @if (auth()->user()->role === \App\UserRole::TaskForce)
                <div class="page-actions"><a class="btn btn-primary" href="{{ route('task-force.index') }}">Konten
                        Jadi</a><a class="btn" href="{{ route('task-force.create') }}">Kirim Konten Jadi</a></div>
            @endif
            <div class="pc-legend" style="flex-wrap:wrap; justify-content: space-between; margin-top: 30px"
                aria-label="Legenda status publikasi">
                <div>
                    <span>Status:</span>
                    <span class="badge pc-status-badge pc-status-done">Done</span>
                    <span class="badge pc-status-badge pc-status-scheduled">Scheduled</span>
                    <span class="badge pc-status-badge pc-status-uploaded">Uploaded</span>
                </div>
                <div class="actions" style="flex-wrap:wrap">
                    <a href="{{ route('publish-calendar.index', request()->except(['year', 'month'])) }}"
                        class="btn">Bulan ini</a>
                    <a href="{{ route('publish-calendar.index', array_merge(request()->except(['year', 'month']), ['year' => $date->copy()->subMonth()->year, 'month' => $date->copy()->subMonth()->month])) }}"
                        class="btn btn-secondary">‹</a>
                    <select style="appearance: none;" class="btn" name="monthSelect" id="monthSelect"
                        onchange="document.getElementById('monthInput').value = this.value; document.getElementById('filterForm').submit()">
                        <option style="padding: 10px 0px;" value="">Pilih Bulan</option>
                        @php
                            $months = [
                                1 => 'Januari',
                                2 => 'Februari',
                                3 => 'Maret',
                                4 => 'April',
                                5 => 'Mei',
                                6 => 'Juni',
                                7 => 'Juli',
                                8 => 'Agustus',
                                9 => 'September',
                                10 => 'Oktober',
                                11 => 'November',
                                12 => 'Desember',
                            ];
                        @endphp
                        @foreach ($months as $monthNum => $monthName)
                            <option style="padding: 10px 0px;" value="{{ $monthNum }}" @selected($date->month == $monthNum)>{{ $monthName }}</option>
                        @endforeach
                    </select>
                    <select style="appearance: none;" class="btn" name="yearSelect" id="yearSelect"
                        onchange="document.getElementById('yearInput').value = this.value; document.getElementById('filterForm').submit()">
                        <option style="padding: 10px 0px;" value="">Pilih Tahun</option>
                        @php
                            $currentYear = now()->year;
                            $yearRange = range($currentYear - 5, $currentYear + 5);
                        @endphp
                        @foreach ($yearRange as $yearNum)
                            <option style="padding: 10px 0px;" value="{{ $yearNum }}" @selected($date->year == $yearNum)>{{ $yearNum }}</option>
                        @endforeach
                    </select>
                    <a href="{{ route('publish-calendar.index', array_merge(request()->except(['year', 'month']), ['year' => $date->copy()->addMonth()->year, 'month' => $date->copy()->addMonth()->month])) }}"
                        class="btn btn-secondary">›</a>
                </div>
            </div>
        </div>

        <div class="pc-scroll" role="region" aria-label="Kalender publikasi, geser horizontal pada layar kecil"
            tabindex="0">
            <div class="pc-grid" style="margin: 0px 20px 0px 20px">
                <div class="pc-header">Senin</div>
                <div class="pc-header">Selasa</div>
                <div class="pc-header">Rabu</div>
                <div class="pc-header">Kamis</div>
                <div class="pc-header">Jumat</div>
                <div class="pc-header">Sabtu</div>
                <div class="pc-header">Minggu</div>

                @php
                    $current = $startOfCalendar->copy();
                    $eventsByDate = $contents->groupBy(fn($c) => $c->publication_date->format('Y-m-d'));
                @endphp

                @while ($current <= $endOfCalendar)
                    <div
                        class="pc-cell {{ $current->month !== $date->month ? 'pc-other' : '' }} {{ $current->isToday() ? 'pc-today' : '' }}">
                        <div class="pc-date">{{ $current->day }}</div>
                        @php $dateKey = $current->format('Y-m-d'); @endphp
                        @if (isset($eventsByDate[$dateKey]))
                            <div class="pc-events">
                                @foreach ($eventsByDate[$dateKey]->take(3) as $content)
                                    @include('publish-calendar.event', ['content' => $content])
                                @endforeach
                                @if ($eventsByDate[$dateKey]->count() > 3)
                                    <details class="pc-more">
                                        <summary>+{{ $eventsByDate[$dateKey]->count() - 3 }} lainnya</summary>
                                        @foreach ($eventsByDate[$dateKey]->skip(3) as $extra)
                                            @include('publish-calendar.event', ['content' => $extra])
                                        @endforeach
                                    </details>
                                @endif
                            </div>
                        @endif
                    </div>
                    @php $current->addDay(); @endphp
                @endwhile
            </div>
        </div>
    </section>

@endsection
