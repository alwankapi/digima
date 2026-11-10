<?php

namespace App\Imports;

use App\ContentStatus;
use App\Models\Campus;
use App\Models\Content;
use App\Models\ContentPillar;
use App\Models\ContentType;
use App\Models\Talent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class ContentImport implements ToCollection, WithHeadingRow
{
    protected array $errors = [];

    protected int $successCount = 0;

    public function __construct(protected User $planner) {}

    public function collection(Collection $rows): void
    {
        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2; // +2 karena index 0-based dan row 1 adalah header

            try {
                $validator = Validator::make($row->toArray(), [
                    'tema_konten' => 'required|string|max:255',
                    'kampus' => 'required|string',
                    'bagian' => 'required|string|in:DIGIMA,Task Force,Marcom',
                    'content_pillar' => 'required|string',
                    'jenis_konten' => 'required|string',
                    'deadline_produksi' => 'required',
                    'draft_date' => 'nullable',
                    'talent' => 'nullable|string',
                    'shooting_date' => 'nullable',
                    'brief' => 'nullable|string',
                ], [
                    'tema_konten.required' => 'Tema konten wajib diisi',
                    'kampus.required' => 'Kampus wajib diisi',
                    'bagian.required' => 'Bagian wajib diisi',
                    'bagian.in' => 'Bagian harus salah satu dari: DIGIMA, Task Force, Marcom',
                    'content_pillar.required' => 'Content Pillar wajib diisi',
                    'jenis_konten.required' => 'Jenis Konten wajib diisi',
                    'deadline_produksi.required' => 'Deadline Produksi wajib diisi',
                ]);

                if ($validator->fails()) {
                    $this->errors[] = "Baris {$rowNumber}: ".$validator->errors()->first();

                    continue;
                }

                $campus = Campus::where('code', trim($row['kampus']))->first();
                if (! $campus) {
                    $this->errors[] = "Baris {$rowNumber}: Kampus '{$row['kampus']}' tidak ditemukan";

                    continue;
                }

                $pillar = ContentPillar::where('name', trim($row['content_pillar']))->first();
                if (! $pillar) {
                    $this->errors[] = "Baris {$rowNumber}: Content Pillar '{$row['content_pillar']}' tidak ditemukan";

                    continue;
                }

                $type = ContentType::where('name', trim($row['jenis_konten']))->first();
                if (! $type) {
                    $this->errors[] = "Baris {$rowNumber}: Jenis Konten '{$row['jenis_konten']}' tidak ditemukan";

                    continue;
                }

                $talent = null;
                if (! empty($row['talent'])) {
                    $talent = Talent::where('name', trim($row['talent']))->first();
                    if (! $talent) {
                        $this->errors[] = "Baris {$rowNumber}: Talent '{$row['talent']}' tidak ditemukan";

                        continue;
                    }
                }

                try {
                    $deadline = Carbon::parse($row['deadline_produksi']);
                } catch (\Exception $e) {
                    $this->errors[] = "Baris {$rowNumber}: Format tanggal deadline tidak valid";

                    continue;
                }

                $draftDate = null;
                if (! empty($row['draft_date'])) {
                    try {
                        $draftDate = Carbon::parse($row['draft_date']);
                    } catch (\Exception $e) {
                        $this->errors[] = "Baris {$rowNumber}: Format tanggal draft tidak valid";

                        continue;
                    }
                }

                $shootingDate = null;
                if (! empty($row['shooting_date'])) {
                    try {
                        $shootingDate = Carbon::parse($row['shooting_date']);
                    } catch (\Exception $e) {
                        $this->errors[] = "Baris {$rowNumber}: Format tanggal shooting tidak valid";

                        continue;
                    }
                }

                // Generate unique content_code
                $dateCode = now()->format('Ymd');
                $lastContent = Content::query()
                    ->where('content_code', 'like', "CNT-{$dateCode}-%")
                    ->orderByDesc('id')
                    ->first();

                if ($lastContent) {
                    $lastNumber = (int) substr($lastContent->content_code, -4);
                    $newNumber = $lastNumber + 1;
                } else {
                    $newNumber = 1;
                }

                $contentCode = 'CNT-'.$dateCode.'-'.str_pad((string) $newNumber, 4, '0', STR_PAD_LEFT);

                $content = new Content;
                $content->content_code = $contentCode;
                $content->title = trim($row['tema_konten']);
                $content->campus_id = $campus->id;
                $content->section = trim($row['bagian']);
                $content->content_pillar_id = $pillar->id;
                $content->content_type_id = $type->id;
                $content->planner_id = $this->planner->id;
                $content->talent_id = $talent?->id;
                $content->draft_date = $draftDate ?? now();
                $content->production_deadline = $deadline;
                $content->shooting_date = $shootingDate;
                $content->brief = ! empty($row['brief']) ? trim($row['brief']) : null;
                $content->status = ContentStatus::ToDo;
                $content->is_priority = false;
                $content->save();

                $this->successCount++;
            } catch (\Exception $e) {
                $this->errors[] = "Baris {$rowNumber}: ".$e->getMessage();
            }
        }
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    public function getSuccessCount(): int
    {
        return $this->successCount;
    }
}
