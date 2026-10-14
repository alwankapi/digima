<?php

namespace App\Http\Requests;

use App\ContentStatus;
use Illuminate\Validation\Validator;

class UpdateContentRequest extends StoreContentRequest
{
    public function authorize(): bool
    {
        return parent::authorize() && $this->route('content')->planner_id === $this->user()->id;
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            $content = $this->route('content');
            if ($this->input('section') === 'Marcom' && $content->section !== 'Marcom' &&
                ($content->editor_id !== null || ! in_array($content->status, [ContentStatus::ToDo, ContentStatus::Done, ContentStatus::Scheduled], true))) {
                $validator->errors()->add('section', 'Konten dengan Editor atau status produksi/review tidak dapat diubah menjadi Marcom.');
            }
            if ($content->section === 'Marcom' && $this->input('section') !== 'Marcom') {
                $validator->errors()->add('section', 'Konten Marcom tidak dapat dialihkan ke workflow internal.');
            }
            if ($content->publication_date && $this->exists('publication_date') && ! $this->filled('publication_date')) {
                $validator->errors()->add('publication_date', 'Tanggal publikasi yang sudah tersimpan tidak boleh dihapus.');
            }
        }];
    }
}
