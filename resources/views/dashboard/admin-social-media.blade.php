@extends('layouts.app')

@section('description', 'Kelola workspace kampus, antrean publikasi, dan jadwal unggah sosial media.')

@section('content')
    @php
        $campuses = $dashboardData['campuses'];
        $identityCampus = $campuses->count() === 1 ? $campuses->first() : null;
        $campusThemes = [
            'UBSI' => ['banner' => 'from-blue-950 via-blue-900 to-blue-700', 'accent' => 'border-t-blue-600', 'badge' => 'bg-blue-50 text-blue-700', 'link' => 'text-blue-700', 'hover' => 'hover:border-blue-300 hover:bg-blue-50/50'],
            'UNM' => ['banner' => 'from-gray-800 via-gray-700 via-70% to-[#323294]', 'accent' => 'border-t-[#f79316]', 'badge' => 'bg-gray-100 text-[#323294]', 'link' => 'text-[#323294]', 'hover' => 'hover:border-[#f79316] hover:bg-gray-50', 'glow' => 'bg-orange-400/20'],
            'CU' => ['banner' => 'from-orange-950 via-orange-800 to-orange-600', 'accent' => 'border-t-[#fa751b]', 'badge' => 'bg-indigo-50 text-indigo-800', 'link' => 'text-indigo-800', 'hover' => 'hover:border-[#fa751b] hover:bg-sky-50/50', 'glow' => 'bg-orange-400/20'],
        ];
        $defaultTheme = $campusThemes['UBSI'];
        $theme = $campusThemes[strtoupper($identityCampus?->code ?? '')] ?? $defaultTheme;
    @endphp
    <div class="space-y-4">
        @if(auth()->user()->role !== \App\UserRole::TaskForce)
            @include('dashboard.planner-filters')
        @endif
        <section class="relative isolate overflow-hidden rounded-2xl bg-linear-to-br {{ $theme['banner'] }} p-5 text-white shadow-sm sm:p-7" aria-labelledby="workspace-heading">
            <div aria-hidden="true" class="pointer-events-none absolute -top-24 -right-16 size-72 rounded-full border-[40px] border-white/5"></div>
            @if (isset($theme['glow']))
                <div aria-hidden="true" class="pointer-events-none absolute -right-12 -bottom-20 size-64 rounded-full {{ $theme['glow'] }} blur-3xl"></div>
            @endif
            <div class="relative flex flex-col gap-6 xl:flex-row xl:items-center xl:justify-between">
                <div class="min-w-0">
                    <p class="text-xs font-bold uppercase tracking-widest text-white/70">DIGIMA · Admin Sosial Media</p>
                    @if ($identityCampus)
                        <div class="mt-4 flex flex-wrap items-center gap-4">
                            <div class="rounded-xl bg-white p-3 text-slate-900 shadow-sm">
                                <x-campus-label :campus="$identityCampus" size="lg" class="font-extrabold [&_img]:size-12" />
                            </div>
                            <div class="min-w-0 flex-1 basis-48">
                                <h2 id="workspace-heading" class="text-xl font-bold tracking-tight sm:text-2xl">{{ $identityCampus->name }}</h2>
                                <p class="mt-1 text-sm text-white/75">Workspace publikasi kampus Anda</p>
                            </div>
                        </div>
                    @else
                        <h2 id="workspace-heading" class="mt-3 text-2xl font-bold tracking-tight sm:text-3xl">{{ $campuses->isNotEmpty() ? 'Satu ruang, semua kampus Anda.' : 'Workspace Admin Sosial Media' }}</h2>
                        <p class="mt-2 max-w-xl text-sm text-white/75">{{ $campuses->isEmpty() ? 'Belum ada kampus ditugaskan. Hubungi Super Admin untuk mengatur akses workspace.' : 'Pantau konten siap tayang dan publikasi kampus yang Anda kelola.' }}</p>
                    @endif
                    <div class="mt-5 flex flex-wrap items-center gap-2 text-xs font-semibold">
                        <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5"><x-icon name="publication" class="size-3.5" /> {{ $campuses->count() }} kampus penugasan</span>
                        <span class="rounded-full border border-white/20 bg-white/10 px-3 py-1.5">{{ now()->translatedFormat('d F Y') }}</span>
                    </div>
                </div>
                <a href="{{ route('publish-calendar.index') }}" class="inline-flex shrink-0 items-center justify-center gap-2 self-start rounded-xl border border-white/30 bg-white px-4 py-3 text-sm font-bold text-slate-900 shadow-sm transition hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white xl:self-center"><x-icon name="publish-calendar" /> Kalender Publikasi</a>
            </div>
        </section>


        <header class="flex flex-col justify-between gap-4 lg:flex-row lg:items-start">
            <div>
                <p class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-widest text-slate-500"><span class="size-1.5 rounded-full bg-blue-600"></span>Publication Operations</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-blue-950">Dashboard</h1>
                <p class="mt-2 text-sm text-slate-500">Pantau jadwal publikasi, antrean unggah, dan konten yang memerlukan tindak lanjut.</p>
            </div>
            <div class="flex items-center gap-3 rounded-xl border border-gray-200 bg-white px-4 py-3">
                <span class="rounded-lg bg-blue-50 p-2 text-blue-600"><x-icon name="publish-calendar" /></span>
                <div><p class="text-[10px] text-slate-500">Ringkasan publikasi · seluruh periode</p><p class="mt-1 text-xs font-bold text-blue-950">{{ now()->translatedFormat('d F Y') }}</p></div>
            </div>
        </header>

        <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
            @foreach ([
                'ready' => ['Siap Publikasi', 'Konten Done, siap ditindaklanjuti', 'done', 'bg-blue-50 text-blue-600'],
                'scheduled' => ['Terjadwal', 'Konten berstatus Scheduled', 'publish-calendar', 'bg-violet-50 text-violet-600'],
                'uploaded' => ['Sudah Diunggah', 'Konten Uploaded, seluruh periode', 'publication', 'bg-teal-50 text-teal-600'],
                'overdue' => ['Lewat Jadwal', 'Tanggal publikasi lewat, belum Uploaded', 'overdue', 'bg-red-50 text-red-600'],
            ] as $key => [$label, $description, $icon, $color])
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                    <span class="inline-flex rounded-lg p-2 {{ $color }}"><x-icon :name="$icon" /></span>
                    <p class="mt-3 text-xs font-semibold text-slate-500">{{ $label }}</p>
                    <p class="mt-1 text-3xl font-extrabold tracking-tight text-blue-950">{{ $dashboardData['counts'][$key] }}</p>
                    <p class="mt-2 text-xs text-slate-500">{{ $description }}</p>
                </div>
            @endforeach
        </div>

        @if ($dashboardData['counts']['overdue'] > 0)
        <aside class="flex items-start gap-3 rounded-xl border border-orange-200 bg-orange-50 p-4">
            <span class="rounded-lg bg-orange-100 p-2 text-orange-700"><x-icon name="overdue" /></span>
            <div>
                <h2 class="text-xs font-bold text-orange-900">Perlu Tindakan — Publikasi Konten</h2>
                <p class="mt-1 text-xs text-orange-900">{{ $dashboardData['counts']['overdue'] }} konten melewati tanggal publikasi. Periksa jadwal dan lengkapi Link Upload setelah konten diunggah.</p>
                <div class="mt-3 flex flex-wrap gap-4 text-xs font-semibold"><a href="{{ route('admin-social-media.index', ['status' => 'scheduled', 'missing_upload' => 1]) }}" class="hover:underline">Periksa Link Upload</a><a href="{{ route('publish-calendar.index') }}" class="hover:underline">Buka Publish Calendar ↗</a></div>
            </div>
        </aside>
        @endif

        @include('dashboard.social-media-publications')
    </div>
@endsection
