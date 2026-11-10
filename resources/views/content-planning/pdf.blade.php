<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Content Planning Report</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 9px;
            color: #1e293b;
            line-height: 1.4;
        }
        .header {
            margin-bottom: 16px;
            padding-bottom: 12px;
            border-bottom: 2px solid #e2e8f0;
        }
        .header h1 {
            font-size: 18px;
            font-weight: bold;
            color: #0f172a;
            margin-bottom: 6px;
        }
        .header .meta {
            font-size: 9px;
            color: #64748b;
        }
        .filters {
            margin-bottom: 12px;
            padding: 8px;
            background-color: #f8fafc;
            border-radius: 4px;
        }
        .filters h3 {
            font-size: 10px;
            font-weight: bold;
            margin-bottom: 4px;
        }
        .filters ul {
            list-style: none;
            font-size: 8px;
            color: #475569;
        }
        .filters li {
            margin-bottom: 2px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }
        thead {
            background-color: #f1f5f9;
        }
        th {
            font-size: 8px;
            font-weight: bold;
            text-align: left;
            padding: 6px 4px;
            border: 1px solid #cbd5e1;
            text-transform: uppercase;
            color: #334155;
        }
        td {
            font-size: 8px;
            padding: 5px 4px;
            border: 1px solid #e2e8f0;
            vertical-align: top;
        }
        tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .status-badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 7px;
            font-weight: 600;
            white-space: nowrap;
        }
        .status-todo { background-color: #dbeafe; color: #1e40af; }
        .status-filmed { background-color: #fef3c7; color: #92400e; }
        .status-onprogress { background-color: #fed7aa; color: #9a3412; }
        .status-forreview { background-color: #e0e7ff; color: #3730a3; }
        .status-revision { background-color: #fecaca; color: #991b1b; }
        .status-approved { background-color: #d1fae5; color: #065f46; }
        .status-done { background-color: #d1fae5; color: #065f46; }
        .status-scheduled { background-color: #bfdbfe; color: #1e3a8a; }
        .status-uploaded { background-color: #c7d2fe; color: #3730a3; }
        .status-canceled { background-color: #f1f5f9; color: #475569; }
        .priority-yes {
            color: #d97706;
            font-weight: bold;
        }
        .text-center {
            text-align: center;
        }
        .footer {
            margin-top: 16px;
            padding-top: 8px;
            border-top: 1px solid #e2e8f0;
            text-align: center;
            font-size: 7px;
            color: #94a3b8;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Laporan Content Planning</h1>
        <div class="meta">
            Diekspor pada: {{ $exported_at->format('d M Y H:i') }} | Total: {{ $contents->count() }} konten
        </div>
    </div>

    @if(count($filters) > 0)
        <div class="filters">
            <h3>Filter Aktif:</h3>
            <ul>
                @foreach($filters as $filter)
                    <li>• {{ $filter }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <table>
        <thead>
            <tr>
                <th style="width: 8%;">Kode</th>
                <th style="width: 20%;">Tema Konten</th>
                <th style="width: 6%;">Kampus</th>
                <th style="width: 8%;">Bagian</th>
                <th style="width: 10%;">Pillar</th>
                <th style="width: 10%;">Jenis</th>
                <th style="width: 10%;">Status</th>
                <th style="width: 5%;">Prior.</th>
                <th style="width: 9%;">Deadline</th>
            </tr>
        </thead>
        <tbody>
            @forelse($contents as $content)
                <tr>
                    <td>{{ $content->content_code }}</td>
                    <td><strong>{{ $content->title }}</strong></td>
                    <td>{{ $content->campus?->code ?? '—' }}</td>
                    <td>{{ $content->section ?? '—' }}</td>
                    <td>{{ $content->pillar?->name ?? '—' }}</td>
                    <td>{{ $content->type?->name ?? '—' }}</td>
                    <td>
                        <span class="status-badge status-{{ strtolower(str_replace(['-', ' '], '', $content->status->value)) }}">
                            {{ $content->status->label() }}
                        </span>
                    </td>
                    <td class="text-center {{ $content->is_priority ? 'priority-yes' : '' }}">
                        {{ $content->is_priority ? '★' : '—' }}
                    </td>
                    <td>{{ $content->production_deadline?->format('d M Y') ?? '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center">Tidak ada data</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Generated by Digima Content Management System
    </div>
</body>
</html>
