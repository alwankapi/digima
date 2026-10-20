<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Brief Konten - {{ $content->content_code }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11pt;
            line-height: 1.6;
            color: #333;
        }
        .header {
            background-color: #1e40af;
            color: white;
            padding: 20px;
            margin-bottom: 20px;
        }
        .header h1 {
            font-size: 18pt;
            margin-bottom: 5px;
        }
        .header .code {
            font-size: 10pt;
            opacity: 0.9;
        }
        .section {
            margin-bottom: 20px;
        }
        .section-title {
            background-color: #dbeafe;
            color: #1e40af;
            padding: 8px 12px;
            font-weight: bold;
            font-size: 12pt;
            margin-bottom: 10px;
            border-left: 4px solid #1e40af;
        }
        .info-grid {
            display: table;
            width: 100%;
            margin-bottom: 15px;
        }
        .info-row {
            display: table-row;
        }
        .info-label {
            display: table-cell;
            font-weight: bold;
            width: 35%;
            padding: 6px 0;
            vertical-align: top;
        }
        .info-value {
            display: table-cell;
            padding: 6px 0;
            vertical-align: top;
        }
        .badge {
            display: inline-block;
            padding: 4px 10px;
            background-color: #1e40af;
            color: white;
            border-radius: 4px;
            font-size: 10pt;
        }
        .badge.priority {
            background-color: #ef4444;
        }
        .brief-content {
            padding: 12px;
            background-color: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 4px;
            white-space: pre-wrap;
            word-wrap: break-word;
        }
        .reference-list {
            list-style: none;
            padding-left: 0;
        }
        .reference-list li {
            padding: 4px 0;
            word-break: break-all;
        }
        .footer {
            margin-top: 30px;
            padding-top: 15px;
            border-top: 2px solid #e5e7eb;
            text-align: center;
            font-size: 9pt;
            color: #6b7280;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $content->title }}</h1>
        <div class="code">{{ $content->content_code }}</div>
    </div>

    <div class="section">
        <div class="section-title">Informasi Konten</div>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-label">Kampus</div>
                <div class="info-value">{{ $content->campus->name }} ({{ $content->campus->code }})</div>
            </div>
            <div class="info-row">
                <div class="info-label">Bagian</div>
                <div class="info-value">{{ $content->section }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Content Pillar</div>
                <div class="info-value">{{ $content->pillar->name }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Jenis Konten</div>
                <div class="info-value">{{ $content->type->name }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Platform</div>
                <div class="info-value">{{ $content->platforms->pluck('name')->join(', ') }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Status</div>
                <div class="info-value"><span class="badge">{{ $content->status->label() }}</span></div>
            </div>
            @if($content->status === \App\ContentStatus::ToDo && $content->is_priority)
            <div class="info-row">
                <div class="info-label">Priority</div>
                <div class="info-value"><span class="badge priority">To Do</span></div>
            </div>
            @endif
        </div>
    </div>

    <div class="section">
        <div class="section-title">Tim Produksi</div>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-label">Content Planner</div>
                <div class="info-value">{{ $content->planner->name }}</div>
            </div>
            @if($content->editor)
            <div class="info-row">
                <div class="info-label">Editor</div>
                <div class="info-value">{{ $content->editor->name }}</div>
            </div>
            @endif
            @if($content->talent)
            <div class="info-row">
                <div class="info-label">Talent</div>
                <div class="info-value">{{ $content->talent->name }}</div>
            </div>
            @endif
        </div>
    </div>

    <div class="section">
        <div class="section-title">Jadwal</div>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-label">Tanggal Draft</div>
                <div class="info-value">{{ $content->draft_date->translatedFormat('d F Y') }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Deadline Produksi</div>
                <div class="info-value">{{ $content->production_deadline->translatedFormat('d F Y') }}</div>
            </div>
            @if($content->shooting_date)
            <div class="info-row">
                <div class="info-label">Tanggal Syuting</div>
                <div class="info-value">{{ $content->shooting_date->translatedFormat('d F Y') }}</div>
            </div>
            @endif
            @if($content->publication_date)
            <div class="info-row">
                <div class="info-label">Tanggal Publikasi</div>
                <div class="info-value">{{ $content->publication_date->translatedFormat('d F Y') }}</div>
            </div>
            @endif
        </div>
    </div>

    <div class="section">
        <div class="section-title">Brief Konten</div>
        <div class="brief-content">{{ $content->brief ?: 'Belum ada brief.' }}</div>
    </div>

    @if($content->reference_links && count($content->reference_links) > 0)
    <div class="section">
        <div class="section-title">Link Referensi</div>
        <ul class="reference-list">
            @foreach($content->reference_links as $link)
            <li>• {{ $link }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    @if($content->production_notes)
    <div class="section">
        <div class="section-title">Catatan Produksi</div>
        <div class="brief-content">{{ $content->production_notes }}</div>
    </div>
    @endif

    <div class="footer">
        <p>DIGIMA - Digital Marketing Content Management System</p>
        <p>Dicetak: {{ now()->translatedFormat('d F Y H:i') }} WIB</p>
    </div>
</body>
</html>

