<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ContentTemplateExport implements FromArray, WithHeadings
{
    public function array(): array
    {
        return [];
    }

    public function headings(): array
    {
        return [
            'tema_konten',
            'kampus',
            'bagian',
            'content_pillar',
            'jenis_konten',
            'deadline_produksi',
            'draft_date',
            'talent',
            'shooting_date',
            'brief',
        ];
    }
}
