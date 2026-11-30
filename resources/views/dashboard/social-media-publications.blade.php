<div class="grid grid-cols-1 items-start gap-4 min-[901px]:grid-cols-[minmax(0,1.22fr)_minmax(280px,.78fr)]">
    <section id="publication-queue" class="min-w-0 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-5 py-4">
            <div><h2 class="text-sm font-bold text-slate-900">Monitoring Publikasi</h2><p class="mt-1 text-xs text-slate-500">Maksimal 6 konten; prioritas dahulu, lalu tanggal publikasi terdekat.</p></div>
            <a href="{{ route('admin-social-media.index') }}" class="text-xs font-semibold text-blue-600 hover:underline">Lihat semua konten</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[650px] text-center text-xs">
                <thead class="whitespace-nowrap border-b border-gray-200 bg-slate-50 text-[10px] uppercase tracking-wider text-slate-500 [&_th]:text-center">
                    <tr>
                        <th class="px-5 py-3 font-bold">Tema Konten</th>
                        <th class="px-4 py-3 font-bold">Kampus / Bagian</th>
                        <th class="px-4 py-3 font-bold">Tanggal Publikasi</th>
                        <th class="px-4 py-3 font-bold">Status</th>
                        <th class="px-4 py-3 font-bold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
            @forelse ($dashboardData['queue'] as $content)
                <tr class="hover:bg-blue-50/30">
                    <td class="whitespace-nowrap px-5 py-4 text-left"><a href="{{ route('admin-social-media.show', $content) }}" class="font-bold text-blue-950 hover:underline">{{ $content->title }}</a><p class="mt-1 text-[10px] text-slate-500">{{ $content->platforms->pluck('name')->join(', ') ?: 'Platform belum ditentukan' }}</p></td>
                    <td class="px-4 py-4"><span class="rounded-md bg-blue-50 px-2 py-1 font-bold text-blue-700">{{ $content->campus->code }}</span><p class="mt-2 whitespace-nowrap text-[10px] text-slate-500"><x-section-badge :section="$content->section" class="text-[10px] px-1.5 py-0.5" /></p></td>
                    <td class="whitespace-nowrap px-4 py-4 {{ $content->publication_date?->lt(today()) ? 'font-semibold text-red-600' : 'text-slate-500' }}">{{ $content->publication_date?->translatedFormat('d M Y') ?? 'Belum dijadwalkan' }}</td>
                    <td class="px-4 py-4"><x-status-badge :status="$content->status" /></td>
                    <td class="px-4 py-4"><a href="{{ route('admin-social-media.show', $content) }}" class="inline-flex whitespace-nowrap rounded-lg border border-gray-200 px-3 py-2 font-semibold hover:bg-blue-50">Lihat Detail</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-5 py-12 text-center"><span class="inline-flex rounded-xl bg-teal-50 p-3 text-teal-600"><x-icon name="done" /></span><p class="mt-3 text-sm font-semibold text-slate-900">Tidak ada antrean publikasi</p><p class="mt-1 text-xs text-slate-500">Konten Done dan Scheduled akan tampil di sini.</p></td></tr>
            @endforelse
                </tbody>
            </table>
        </div>
    </section>
    <section class="min-w-0 rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-gray-100 px-5 py-4">
            <div><h2 class="text-sm font-bold text-slate-900">Jadwal Mendatang</h2><p class="mt-1 text-xs text-slate-500">Hari ini hingga 7 hari ke depan · maksimal 5 konten.</p></div>
            <a href="{{ route('publish-calendar.index') }}" class="text-xs font-semibold text-blue-600 hover:underline">Lihat Kalender ↗</a>
        </div>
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
