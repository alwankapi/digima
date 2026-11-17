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
            'comment' => ['nullable', 'string', 'max:5000'],
            'production_result_url' => ['bail', 'required', 'string', 'max:4096', function (string $attribute, mixed $value, \Closure $fail): void {
                if (GoogleDriveFile::id($value) === null && GoogleDriveFile::folderUrl($value) === null) {
                    $fail('Link Hasil Produksi harus berupa URL file atau folder Google Drive yang valid.');
                }
            }],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'asset_link.prohibited' => 'Link Asset milik Planner tidak boleh diubah oleh Editor.',
            'comment.string' => 'Komentar harus berupa teks.',
            'comment.max' => 'Komentar maksimal 5.000 karakter.',
            'production_result_url.required' => 'Masukkan Link Hasil Produksi (file atau folder) untuk dikirim ke Content Planner.',
            'production_result_url.string' => 'Link Hasil Produksi harus berupa teks URL.',
            'production_result_url.max' => 'Link Hasil Produksi maksimal 4096 karakter.',
        ];
    }
}
