<?php

namespace App\Http\Requests;

use App\ContentStatus;
use App\GoogleDriveFile;
use App\Models\Content;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProductionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $content = $this->route('content');

        return $content instanceof Content
            && $content->editor_id === $this->user()->id
            && $content->section !== 'Marcom'
            && in_array($content->status, [ContentStatus::OnProgress, ContentStatus::Revision]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'asset_link' => ['prohibited'],
            'production_result_url' => ['bail', 'nullable', 'string', 'max:4096', function (string $attribute, mixed $value, \Closure $fail): void {
                if (GoogleDriveFile::id($value) === null) {
                    $fail('Link File Hasil Produksi harus berupa URL file Google Drive yang valid, bukan link folder.');
                }
            }],

            'production_location' => ['nullable', 'string', 'max:500', 'not_regex:/[\r\n]/'],
            'production_uploaded' => ['sometimes', 'boolean'],
            'shooting_date' => ['nullable', 'date'],
            'production_notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'asset_link.prohibited' => 'Link Asset milik Planner tidak boleh diubah oleh Editor.',
            'production_location.string' => 'Lokasi hasil harus berupa teks.',
            'production_location.max' => 'Lokasi hasil maksimal 500 karakter.',
            'production_location.not_regex' => 'Lokasi hasil harus ditulis dalam satu baris.',
            'production_uploaded.boolean' => 'Konfirmasi unggahan tidak valid.',
            'production_result_url.string' => 'Link File Hasil Produksi harus berupa teks URL.',
            'production_result_url.max' => 'Link File Hasil Produksi maksimal 4096 karakter.',

            'production_notes.string' => 'Catatan produksi harus berupa teks.',
            'shooting_date.date' => 'Tanggal syuting tidak valid.',
            'production_notes.max' => 'Catatan produksi terlalu panjang.',
        ];
    }
}
