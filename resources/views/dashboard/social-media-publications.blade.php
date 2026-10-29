<div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
    <section class="min-w-0 rounded-xl border border-gray-200 bg-white shadow-sm xl:col-span-2">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-5 py-4">
            <div><h2 class="text-sm font-bold text-slate-900">Antrean Publikasi</h2><p class="mt-1 text-xs text-slate-500">Maksimal 6 konten; prioritas dahulu, lalu tanggal publikasi terdekat.</p></div>
            <a href="{{ route('admin-social-media.index') }}" class="text-xs font-semibold text-blue-600 hover:underline">Lihat semua konten</a>
        </div>
        <div class="divide-y divide-gray-100">
            @forelse ($dashboardData['queue'] as $content)
                <a href="{{ route('admin-social-media.show', $content) }}" class="flex flex-col gap-3 px-5 py-4 transition hover:bg-slate-50 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500"><span>{{ $content->campus->code }}</span><span>·</span><span>{{ $content->section }}</span>@if ($content->is_priority)<span class="rounded bg-amber-50 px-2 py-1 font-semibold text-amber-700">Prioritas</span>@endif</div>
                        <p class="mt-2 break-words text-sm font-semibold text-slate-900">{{ $content->title }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $content->platforms->pluck('name')->join(', ') ?: 'Platform belum ditentukan' }}</p>
                    </div>
                    <div class="flex shrink-0 flex-wrap items-center gap-2 sm:flex-col sm:items-end">
                        <x-status-badge :status="$content->status" />
                        <span class="text-xs {{ $content->publication_date?->lt(today()) ? 'font-semibold text-red-600' : 'text-slate-500' }}">{{ $content->publication_date?->translatedFormat('d M Y') ?? 'Belum dijadwalkan' }}</span>
                    </div>
                </a>
            @empty
                <div class="px-5 py-12 text-center"><span class="inline-flex rounded-xl bg-teal-50 p-3 text-teal-600"><x-icon name="done" /></span><p class="mt-3 text-sm font-semibold text-slate-900">Tidak ada antrean publikasi</p><p class="mt-1 text-xs text-slate-500">Konten Done dan Scheduled akan tampil di sini.</p></div>
            @endforelse
        </div>
    </section>
    <section class="min-w-0 rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-100 px-5 py-4"><h2 class="text-sm font-bold text-slate-900">Jadwal Terdekat</h2><p class="mt-1 text-xs text-slate-500">Hari ini hingga 7 hari ke depan · maksimal 5 konten.</p></div>
        <div class="space-y-4 p-5">
            @forelse ($dashboardData['upcoming'] as $content)
                <a href="{{ route('admin-social-media.show', $content) }}" class="flex items-start gap-3 rounded-lg p-2 transition hover:bg-blue-50">
                    <div class="w-12 shrink-0 rounded-lg bg-blue-50 p-2 text-center text-blue-600"><p class="text-lg font-bold">{{ $content->publication_date->format('d') }}</p><p class="text-xs">{{ $content->publication_date->translatedFormat('M') }}</p></div>
                    <div class="min-w-0"><p class="break-words text-sm font-semibold text-slate-900">{{ $content->title }}</p><p class="mt-1 text-xs text-slate-500">{{ $content->campus->code }} · {{ $content->status->label() }}</p></div>
                </a>
            @empty
                <p class="rounded-lg border border-dashed border-gray-200 p-6 text-center text-sm text-slate-500">Belum ada publikasi dalam 7 hari ke depan.</p>
            @endforelse
        </div>
    </section>
</div>
