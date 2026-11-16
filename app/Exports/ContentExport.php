<?php

namespace App\Exports;

use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ContentExport implements FromQuery, WithHeadings, WithMapping
{
    public function __construct(protected Builder $query) {}

    public function query(): Builder
    {
        return $this->query->with(['campus', 'pillar', 'type', 'planner', 'editor']);
    }

    public function headings(): array
    {
        return [
            'Kode Konten',
            'Tema Konten',
            'Kampus',
            'Bagian',
            'Content Pillar',
            'Jenis Konten',
            'Planner',
            'Editor',
            'Status',
            'Prioritas',
            'Tanggal Draft',
            'Deadline Produksi',
            'Tanggal Syuting',
            'Tanggal Publikasi',
        ];
    }

    public function map($content): array
    {
        return [
            $content->content_code,
            $content->title,
            $content->campus?->code ?? '—',
            $content->section ?? '—',
            $content->pillar?->name ?? '—',
            $content->type?->name ?? '—',
            $content->planner?->name ?? '—',
            $content->editor?->name ?? '—',
            $content->status->label(),
            $content->is_priority ? 'Ya' : 'Tidak',
            $content->draft_date?->format('d M Y') ?? '—',
            $content->production_deadline ? $content->production_deadline->format('d M Y, H:i').' WIB' : '—',
            $content->shooting_date?->format('d M Y') ?? '—',
            $content->publication_date ? $content->publication_date->format('d M Y, H:i').' WIB' : '—',
        ];
    }
}
