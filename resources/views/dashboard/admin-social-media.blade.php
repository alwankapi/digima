@extends('layouts.app')

@section('description', 'Kelola workspace kampus, antrean publikasi, dan jadwal unggah sosial media.')

@section('content')
    <div class="space-y-4">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Operational Workspace</p>
                <h2 class="mt-1 text-2xl font-bold text-slate-900">Admin Sosial Media</h2>
                <p class="mt-1 text-sm text-slate-500">Pantau konten siap tayang dan publikasi kampus yang Anda kelola.</p>
            </div>
            <a href="{{ route('publish-calendar.index') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-3 text-sm font-semibold text-blue-600 transition hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-blue-600"><x-icon name="publish-calendar" /> Kalender Publikasi</a>
        </div>

        <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
            @foreach ([
                'ready' => ['Siap Publikasi', 'Konten Done, siap ditindaklanjuti', 'done', 'bg-blue-50 text-blue-600'],
                'scheduled' => ['Terjadwal', 'Konten berstatus Scheduled', 'publish-calendar', 'bg-violet-50 text-violet-600'],
                'uploaded' => ['Sudah Diunggah', 'Konten Uploaded, seluruh periode', 'publication', 'bg-teal-50 text-teal-600'],
                'overdue' => ['Lewat Jadwal', 'Tanggal publikasi lewat, belum Uploaded', 'overdue', 'bg-red-50 text-red-600'],
            ] as $key => [$label, $description, $icon, $color])
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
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
                    <a href="{{ route('admin-social-media.index', ['campus' => $campus->id]) }}" class="flex items-center gap-3 rounded-xl border border-gray-200 p-4 transition hover:border-blue-300 hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-blue-600">
                        <div class="min-w-0 flex-1">
                            <p class="font-bold text-slate-900"><x-campus-label :campus="$campus" size="lg" /></p>
                            <p class="mt-2 truncate text-xs text-slate-500">{{ $campus->name }}</p>
                            <p class="mt-2 text-xs font-semibold text-blue-600">{{ $dashboardData['campusCounts'][$campus->id] ?? 0 }} konten publikasi · Buka workspace</p>
                        </div>
                    </a>
                @empty
                    <p class="col-span-full rounded-lg border border-dashed border-gray-200 p-6 text-center text-sm text-slate-500">Belum ada kampus ditugaskan. Hubungi Super Admin untuk mengatur akses workspace.</p>
                @endforelse
            </div>
        </section>

        @include('dashboard.social-media-publications')
    </div>
@endsection
