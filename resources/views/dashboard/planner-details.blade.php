<section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
    <h2 class="text-sm font-bold text-slate-900">Tren Deadline Produksi</h2>
    <p class="mt-1 text-xs text-slate-500">Jumlah konten per tanggal deadline, bukan tanggal publikasi.</p>
    <div id="planner-deadline-chart" class="mt-5 h-64 w-full" aria-label="Grafik deadline produksi"></div>
    <div class="sr-only">
        @forelse ($dashboardData['deadlineTrend'] as $date => $contents)
            <div class="flex min-w-20 flex-col items-center gap-2">
                <span class="text-sm font-bold text-slate-900">{{ $contents->count() }}</span>
                <meter class="h-8 w-20" min="0" max="{{ max(1, $dashboardData['deadlineTrend']->map->count()->max()) }}" value="{{ $contents->count() }}" aria-label="Deadline {{ $date }}">{{ $contents->count() }}</meter>
                <span class="whitespace-nowrap text-xs text-slate-500">{{ $contents->first()->production_deadline->translatedFormat('d M Y') }}</span>
            </div>
        @empty
            <p class="w-full py-8 text-center text-sm text-slate-500">Belum ada deadline produksi.</p>
        @endforelse
    </div>
</section>
<section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-5 py-4">
        <div><h2 class="text-sm font-bold text-slate-900">Konten Saya</h2><p class="mt-1 text-xs text-slate-500">Konten Terbaru · 5 konten terakhir diperbarui.</p></div>
        <a href="{{ route('content-planning.index', $filters) }}" class="text-xs font-semibold text-blue-600 hover:underline">Lihat semua konten</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full whitespace-nowrap text-left text-xs">
            <thead class="border-b border-gray-200 bg-gray-50 text-slate-500"><tr>
                @foreach (['Tema Konten', 'Kampus', 'Content Pillar', 'Jenis Konten', 'Editor', 'Deadline Produksi', 'Status', 'Priority', 'Aksi'] as $heading)
                    <th class="px-4 py-3 font-semibold">{{ $heading }}</th>
                @endforeach
            </tr></thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($dashboardData['recent'] as $content)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-4"><a class="font-semibold text-slate-900 hover:text-blue-600 hover:underline" href="{{ route('content-planning.show', $content) }}">{{ Str::limit($content->title, 45) }}</a><x-content-origin :content="$content" /></td>
                        <td class="px-4 py-4"><x-campus-label :campus="$content->campus" size="sm" /></td>
                        <td class="px-4 py-4">{{ $content->pillar?->name ?? '—' }}</td>
                        <td class="px-4 py-4">{{ $content->type?->name ?? '—' }}</td>
                        <td class="px-4 py-4">{{ $content->editor?->name ?? 'Belum ditugaskan' }}</td>
                        <td class="px-4 py-4">{{ $content->production_deadline?->translatedFormat('d M Y') ?? '—' }}</td>
                        <td class="px-4 py-4"><x-status-badge :status="$content->status" /></td>
                        <td class="px-4 py-4"><x-priority-badge :content="$content" /></td>
                        <td class="px-4 py-4"><a href="{{ route('content-planning.show', $content) }}" class="rounded-lg border border-gray-200 px-3 py-2 text-blue-600 hover:bg-blue-50">Lihat Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="px-4 py-10 text-center text-slate-500">Belum ada konten. <a href="{{ route('content-planning.create') }}" class="text-blue-600 hover:underline">Buat konten baru</a></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>


<div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
    <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <h2 class="text-sm font-bold text-slate-900">Deadline Produksi Mendatang</h2>
        <p class="mt-1 text-xs text-slate-500">Deadline terlambat dan tujuh hari ke depan, maksimal 5 konten.</p>
        <div class="mt-3 divide-y divide-gray-100">
            @forelse ($dashboardData['plannerDeadlines'] as $content)
                <div class="flex items-start justify-between gap-4 py-4">
                    <div class="min-w-0 border-l-4 border-blue-500 pl-3"><a href="{{ route('content-planning.show', $content) }}" class="block truncate text-sm font-semibold text-blue-600 hover:underline">{{ $content->title }}</a><p class="mt-1 text-xs text-slate-500">{{ $content->editor?->name ?? 'Belum ada Editor' }}</p></div>
                    <div class="shrink-0 text-right text-xs"><p class="font-semibold text-slate-700">{{ $content->production_deadline->translatedFormat('d M Y') }}</p><p class="mt-1 {{ $content->production_deadline->lt(today()) ? 'text-red-600' : 'text-slate-500' }}">{{ $content->production_deadline->lt(today()) ? 'Overdue' : ($content->production_deadline->isToday() ? 'Hari ini' : $content->production_deadline->diffForHumans()) }}</p></div>
                </div>
            @empty
                <p class="py-8 text-center text-sm text-slate-500">Tidak ada deadline yang mendesak.</p>
            @endforelse
        </div>
    </section>
    <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <h2 class="text-sm font-bold text-slate-900">Ringkasan Beban Editor</h2>
        <p class="mt-1 text-xs text-slate-500">Jumlah record dengan Editor aktif.</p>
        <div class="mt-4 space-y-3">
            @forelse ($dashboardData['editorWorkloads'] as $contents)
                @php
                    $editorName = $contents->first()->editor?->name ?? 'Editor tidak tersedia';
                    $editorInitials = collect(explode(' ', $editorName))->filter()->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('');
                    $activeStatuses = ['On Progress', 'For Review', 'Revision', 'Filmed'];
                    $activeCount = $contents->filter(fn ($c) => in_array($c->status->label(), $activeStatuses))->count();
                @endphp
                <button class="flex w-full items-center justify-between gap-3 rounded-lg p-3 text-left transition-colors hover:bg-gray-50">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-blue-200 bg-blue-100 text-xs font-bold uppercase text-blue-800">{{ $editorInitials }}</span>
                        <div class="min-w-0">
                            <strong class="block truncate text-sm text-slate-900">{{ $editorName }}</strong>
                            <small class="block text-xs text-slate-500">{{ $activeCount }} pekerjaan aktif · {{ $contents->count() }} total</small>
                        </div>
                    </div>
                    <span class="shrink-0 rounded-lg bg-blue-50 px-2 py-1 text-xs font-bold text-blue-600">{{ $contents->count() }}</span>
                </button>
            @empty
                <p class="py-8 text-center text-sm text-slate-500">Belum ada penugasan.</p>
            @endforelse
        </div>
    </section>
</div>
