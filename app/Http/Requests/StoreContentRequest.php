<?php

namespace App\Http\Requests;

use App\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === UserRole::ContentPlanner;
    }

    public function messages(): array
    {
        return [
            'editor_id.prohibited' => 'Konten Marcom tidak boleh memiliki Editor.',
            'asset_link.required_if' => 'Link Content/Asset wajib untuk Marcom.',
            'asset_link.url' => 'Link Content/Asset harus berupa URL HTTP atau HTTPS yang valid.',
            'status.prohibited' => 'Status ditentukan workflow, bukan input form.',
            'brief.required_if' => 'Brief wajib untuk Marcom.',
            'publication_date.date_format' => 'Tanggal publikasi harus valid dengan format YYYY-MM-DD.',
        ];
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'campus_id' => ['required', 'integer', Rule::exists('campuses', 'id')],
            'section' => ['required', Rule::in(['DIGIMA', 'Task Force', 'Marcom'])],
            'content_pillar_id' => ['required', 'integer', Rule::exists('content_pillars', 'id')],
            'content_type_id' => ['required', 'integer', Rule::exists('content_types', 'id')],
            'platforms' => ['required', 'array', 'min:1'],
            'platforms.*' => ['integer', Rule::exists('platforms', 'id')],
            'talent_id' => ['nullable', 'integer', Rule::exists('talents', 'id')],
            'editor_id' => [Rule::prohibitedIf($this->input('section') === 'Marcom'), 'nullable', 'integer', Rule::exists('users', 'id')],
            'status' => ['prohibited'],
            'draft_date' => [$this->input('section') === 'Marcom' ? 'nullable' : 'required', 'date'],
            'production_deadline' => [$this->input('section') === 'Marcom' ? 'nullable' : 'required', 'date', 'after_or_equal:draft_date'],
            'publication_date' => ['nullable', 'date_format:Y-m-d'],
            'brief' => ['required_if:section,Marcom', 'nullable', 'string'],
            'reference_links' => ['nullable', 'string'],
            'asset_link' => ['required_if:section,Marcom', 'nullable', 'url:http,https', 'max:2048'],
            'production_notes' => ['nullable', 'string'],
            'is_priority' => ['nullable', 'boolean'],
        ];
    }
}
