<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Ringkasan Content Planner</title>
    <style>
        @page { margin: 24px 30px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #243247; }
        h1 { font-size: 23px; margin: 0 0 4px; color: #1e40af; }
        h2 { font-size: 11px; margin: 0 0 8px; }
        p { margin: 4px 0; }
        .muted { color: #64748b; }
        .filters { background: #eff6ff; padding: 9px; margin: 10px 0; line-height: 1.6; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        td, th { text-align: left; vertical-align: top; padding: 5px 6px; }
        th { background: #eff6ff; color: #1e40af; }
        .rows td { border-bottom: 1px solid #e2e8f0; }
        .kpi td { background: #f1f5f9; border: 3px solid white; }
        .number { font-size: 21px; font-weight: bold; color: #1e40af; }
        .panels > tbody > tr > td { padding: 12px 8px; }
        .bar { background: #dbeafe; height: 6px; margin-top: 4px; }
        .fill { background: #4169e1; height: 6px; }
        .footer { position: fixed; bottom: 0; left: 0; right: 0; border-top: 1px solid #cbd5e1; padding-top: 6px; font-size: 8px; }
    </style>
</head>
<body>
    <h1>Content Planner</h1>
    <p class="muted">Ringkasan operasional · {{ Str::limit($plannerName, 65) }} · Dicetak {{ now()->format('d/m/Y H:i') }}</p>
    <div class="filters">
        <strong>Filter tanggal draft:</strong>
        {{ ['all' => 'Semua periode', 'weekly' => 'Mingguan', 'monthly' => 'Bulanan', 'yearly' => 'Tahunan', 'custom' => 'Custom'][$filters['period']] }}
        @if ($filters['period'] === 'custom')
            · {{ $filters['start_date'] }} s.d. {{ $filters['end_date'] }}
        @endif
        <br>
        Kampus: {{ Str::limit($campuses->firstWhere('id', $filters['campus'] ?? null)?->name ?? 'Semua', 35) }} ·
        Bagian: {{ $filters['section'] ?? 'Semua' }} ·
        Pilar: {{ Str::limit($pillars->firstWhere('id', $filters['pillar'] ?? null)?->name ?? 'Semua', 35) }} ·
        Jenis: {{ Str::limit($types->firstWhere('id', $filters['type'] ?? null)?->name ?? 'Semua', 35) }} ·
        Status: {{ isset($filters['status']) ? App\ContentStatus::from($filters['status'])->label() : 'Semua' }}
        <br>Platform: {{ $platforms->firstWhere('id', $filters['platform'] ?? null)?->name ?? 'Semua' }} ·
        Editor: {{ $editors->firstWhere('id', $filters['editor'] ?? null)?->name ?? 'Semua' }} ·
        Prioritas: {{ isset($filters['priority']) ? ($filters['priority'] ? 'Ya' : 'Tidak') : 'Semua' }}
    </div>
    <table class="kpi"><tr>
        @foreach ($dashboardData['plannerCounts'] as $label => $count)
            <td>{{ $label }}<div class="number">{{ $count }}</div></td>
        @endforeach
    </tr></table>
    <table class="panels"><tr>
        <td style="width: 30%">
            <h2>Distribusi Status Konten</h2>
            <table class="rows">
                @foreach ($contentStatusChart['categories'] as $index => $status)
                    <tr><td>{{ $status }}</td><td style="width: 25%; text-align: right">{{ $contentStatusChart['data'][$index] }}</td></tr>
                @endforeach
            </table>
        </td>
        <td style="width: 34%">
            <h2>Beban Kerja Editor</h2>
            <table class="rows">
                @forelse ($dashboardData['editorWorkloads']->take(7) as $contents)
                    <tr><td>{{ Str::limit($contents->first()->editor?->name ?? 'Editor tidak tersedia', 30) }}</td><td style="width: 20%; text-align: right">{{ $contents->count() }}</td></tr>
                @empty
                    <tr><td>Belum ada penugasan.</td></tr>
                @endforelse
            </table>
            @if ($dashboardData['editorWorkloads']->count() > 7)
                <p class="muted">{{ $dashboardData['editorWorkloads']->count() - 7 }} editor lainnya · {{ $dashboardData['editorWorkloads']->slice(7)->sum->count() }} penugasan</p>
            @endif
        </td>
        <td>
            <h2>Tren Deadline Produksi</h2>
            @forelse ($dashboardData['deadlineTrend']->take(7) as $date => $contents)
                <p>{{ $date }} · <strong>{{ $contents->count() }} konten</strong></p>
                <div class="bar"><div class="fill" style="width: {{ $contents->count() / max(1, $dashboardData['deadlineTrend']->map->count()->max()) * 100 }}%"></div></div>
            @empty
                <p>Belum ada deadline produksi.</p>
            @endforelse
            @if ($dashboardData['deadlineTrend']->count() > 7)
                <p class="muted">{{ $dashboardData['deadlineTrend']->count() - 7 }} tanggal lainnya · {{ $dashboardData['deadlineTrend']->slice(7)->sum->count() }} konten</p>
            @endif
        </td>
    </tr></table>
    <h2>Konten Saya · 5 pembaruan terbaru</h2>
    <table class="rows">
        <thead><tr><th style="width: 30%">Tema Konten</th><th>Kampus</th><th>Editor</th><th>Deadline</th><th>Status</th></tr></thead>
        <tbody>
            @forelse ($dashboardData['recent'] as $content)
                <tr><td>{{ Str::limit($content->title, 48) }}</td><td>{{ Str::limit($content->campus?->name ?? '—', 23) }}</td><td>{{ Str::limit($content->editor?->name ?? 'Belum ditugaskan', 23) }}</td><td>{{ $content->production_deadline?->format('d/m/Y') ?? '—' }}</td><td>{{ $content->status->label() }}</td></tr>
            @empty
                <tr><td colspan="5">Tidak ada konten sesuai filter.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="footer">Ringkasan satu halaman · KPI mencakup seluruh hasil filter. Daftar editor dan tren menampilkan maksimal 7 baris. · 1 / 1</div>
</body>
</html>
