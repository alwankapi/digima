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
    <div class="space-y-6">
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
                        <p class="mt-2 max-w-xl text-sm text-white/75">Pantau konten siap tayang dan publikasi kampus yang Anda kelola.</p>
                    @endif
                    <div class="mt-5 flex flex-wrap items-center gap-2 text-xs font-semibold">
                        <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5"><x-icon name="publication" class="size-3.5" /> {{ $campuses->count() }} kampus penugasan</span>
                        <span class="rounded-full border border-white/20 bg-white/10 px-3 py-1.5">{{ now()->translatedFormat('d F Y') }}</span>
                    </div>
                </div>
                <a href="{{ route('publish-calendar.index') }}" class="inline-flex shrink-0 items-center justify-center gap-2 self-start rounded-xl border border-white/30 bg-white px-4 py-3 text-sm font-bold text-slate-900 shadow-sm transition hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white xl:self-center"><x-icon name="publish-calendar" /> Kalender Publikasi</a>
            </div>
        </section>

        <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
            @foreach ([
                'ready' => ['Siap Publikasi', 'Konten Done, siap ditindaklanjuti', 'done', 'bg-blue-50 text-blue-600'],
                'scheduled' => ['Terjadwal', 'Konten berstatus Scheduled', 'publish-calendar', 'bg-violet-50 text-violet-600'],
                'uploaded' => ['Sudah Diunggah', 'Konten Uploaded, seluruh periode', 'publication', 'bg-teal-50 text-teal-600'],
                'overdue' => ['Lewat Jadwal', 'Tanggal publikasi lewat, belum Uploaded', 'overdue', 'bg-red-50 text-red-600'],
            ] as $key => [$label, $description, $icon, $color])
                <div class="rounded-xl border border-gray-200 border-t-4 {{ $theme['accent'] }} bg-white p-4 shadow-sm sm:p-5">
                    <span class="inline-flex rounded-lg p-2 {{ $color }}"><x-icon :name="$icon" /></span>
                    <p class="mt-3 text-xs font-semibold text-slate-500">{{ $label }}</p>
                    <p class="mt-1 text-3xl font-bold text-slate-900">{{ $dashboardData['counts'][$key] }}</p>
                    <p class="mt-2 text-xs text-slate-500">{{ $description }}</p>
                </div>
            @endforeach
        </div>

        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div><h2 class="text-sm font-bold text-slate-900">Workspace Kampus</h2><p class="mt-1 text-xs text-slate-500">Akses publikasi sesuai kampus penugasan Anda.</p></div>
                <span class="rounded-lg bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">{{ $dashboardData['campuses']->count() }} kampus</span>
            </div>
            <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
                @forelse ($dashboardData['campuses'] as $campus)
                    @php $campusTheme = $campusThemes[strtoupper($campus->code)] ?? $defaultTheme; @endphp
                    <a href="{{ route('admin-social-media.index', ['campus' => $campus->id]) }}" class="group flex flex-col gap-4 rounded-xl border border-gray-200 border-t-4 {{ $campusTheme['accent'] }} p-4 transition {{ $campusTheme['hover'] }} focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-700">
                        <div class="flex items-center justify-between gap-3">
                            <span class="rounded-lg border border-gray-100 bg-white p-2 font-bold text-slate-900"><x-campus-label :campus="$campus" size="lg" /></span>
                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $campusTheme['badge'] }}">Kampus penugasan</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <h3 class="break-words text-sm font-bold text-slate-900">{{ $campus->name }}</h3>
                            <p class="mt-1 text-xs text-slate-500">{{ $dashboardData['campusCounts'][$campus->id] ?? 0 }} konten publikasi</p>
                        </div>
                        <span class="flex items-center justify-between gap-2 border-t border-gray-100 pt-3 text-xs font-bold {{ $campusTheme['link'] }}">Buka workspace <span aria-hidden="true" class="transition-transform group-hover:translate-x-1">&rarr;</span></span>
                    </a>
                @empty
                    <p class="col-span-full rounded-lg border border-dashed border-gray-200 p-6 text-center text-sm text-slate-500">Belum ada kampus ditugaskan. Hubungi Super Admin untuk mengatur akses workspace.</p>
                @endforelse
            </div>
        </section>

        @include('dashboard.social-media-publications')
    </div>
@endsection
