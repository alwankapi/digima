<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><title>Dashboard {{ $reportTitle }}</title>
<style>@page { margin: 25px; } body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #243247; } h1 { color: #1e40af; } table { width: 100%; border-collapse: collapse; } td, th { padding: 7px; text-align: left; border-bottom: 1px solid #ddd; } th { background: #eff6ff; }</style>
</head>
<body>
<h1>Dashboard {{ $reportTitle }}</h1>
<p>{{ auth()->user()->name }} · {{ now()->format('d/m/Y H:i') }}</p>
<p>Periode tanggal draft: {{ $filters['period'] }} @if($filters['period'] === 'custom') · {{ $filters['start_date'] }} s.d. {{ $filters['end_date'] }} @endif</p>
<p>Kampus: {{ $campuses->firstWhere('id', $filters['campus'] ?? null)?->name ?? ($reportTitle === 'Admin Social Media' ? $campuses->pluck('name')->join(', ') : 'Semua') }}</p>
<p>Bagian: {{ $filters['section'] ?? 'Semua' }} · Pilar: {{ $pillars->firstWhere('id', $filters['pillar'] ?? null)?->name ?? 'Semua' }} · Jenis: {{ $types->firstWhere('id', $filters['type'] ?? null)?->name ?? 'Semua' }} · Status: {{ $filters['status'] ?? 'Semua' }}</p>
<p>Platform: {{ $platforms->firstWhere('id', $filters['platform'] ?? null)?->name ?? 'Semua' }} · Editor: {{ $editors->firstWhere('id', $filters['editor'] ?? null)?->name ?? 'Semua' }} · Prioritas: {{ isset($filters['priority']) ? ($filters['priority'] ? 'Ya' : 'Tidak') : 'Semua' }}</p>
<table><tr><th>Ringkasan</th><th>Jumlah</th></tr>
@if(isset($dashboard))
<tr><td>Total Tugas Saya</td><td>{{ $dashboard['total'] }}</td></tr>
@foreach($dashboard['counts'] as $label => $count)<tr><td>{{ $label }}</td><td>{{ $count }}</td></tr>@endforeach
@else
@foreach($dashboardData['counts'] as $label => $count)<tr><td>{{ ['total' => 'Total Konten', 'in_production' => 'Produksi Berjalan', 'for_review' => 'Menunggu Review', 'uploaded' => 'Uploaded', 'scheduled' => 'Scheduled', 'overdue' => 'Overdue', 'ready' => 'Siap Publikasi'][$label] ?? $label }}</td><td>{{ $count }}</td></tr>@endforeach
@endif
</table>
<h2>Ringkasan Konten</h2>
<table><tr><th>Judul</th><th>Status</th></tr>
@if(isset($dashboard))
@forelse($dashboard['summary'] as $record)<tr><td>{{ Str::limit($record['title'], 100) }}</td><td>{{ $record['status'] }}</td></tr>@empty<tr><td colspan="2">Tidak ada konten sesuai filter.</td></tr>@endforelse
@else
@forelse($dashboardData['recent'] ?? $dashboardData['queue'] as $content)<tr><td>{{ Str::limit($content->title, 100) }}</td><td>{{ $content->status->label() }}</td></tr>@empty<tr><td colspan="2">Tidak ada konten sesuai filter.</td></tr>@endforelse
@endif
</table>
</body>
</html>
