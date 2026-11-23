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
            'publication_date.date_format' => 'Tanggal publikasi harus valid dengan format YYYY-MM-DD HH:mm.',
            'production_deadline.date_format' => 'Deadline produksi harus valid dengan format YYYY-MM-DD HH:mm.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->user()?->role === UserRole::ContentPlanner && $this->user()->affiliation === 'Rankpillar') {
            $this->merge(['section' => $this->route('content')?->section]);
        }
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'campus_id' => ['required', 'integer', Rule::exists('campuses', 'id')],
            'section' => [$this->user()?->affiliation === 'Rankpillar' ? 'nullable' : 'required', Rule::in($this->user()?->affiliation === 'Rankpillar' ? ['DIGIMA', 'Task Force', 'Marcom'] : ['DIGIMA', 'Marcom'])],
            'content_pillar_id' => ['required', 'integer', Rule::exists('content_pillars', 'id')],
            'content_type_id' => ['required', 'integer', Rule::exists('content_types', 'id')],
            'platforms' => ['nullable', 'array'],
            'platforms.*' => ['integer', Rule::exists('platforms', 'id')],
            'talent_id' => ['exclude_if:section,Marcom', 'nullable', 'integer', Rule::exists('talents', 'id')->where('campus_id', $this->integer('campus_id'))],
            'talents' => ['exclude_if:section,Marcom', 'nullable', 'array'],
            'talents.*' => ['integer', 'distinct', Rule::exists('talents', 'id')->where('campus_id', $this->integer('campus_id'))],
            'editor_id' => [Rule::prohibitedIf($this->input('section') === 'Marcom'), 'nullable', 'integer', Rule::exists('users', 'id')],
            'status' => ['prohibited'],
            'draft_date' => ['exclude_if:section,Marcom', $this->input('section') === 'Marcom' ? 'nullable' : 'required', 'date'],
            'production_deadline' => ['exclude_if:section,Marcom', $this->input('section') === 'Marcom' ? 'nullable' : 'required', 'date_format:Y-m-d\TH:i', 'after_or_equal:draft_date'],
            'publication_date' => ['required_if:section,Marcom', 'nullable', 'date_format:Y-m-d\TH:i'],
            'brief' => ['exclude_if:section,Marcom', 'nullable', 'string'],
            'reference_links' => ['exclude_if:section,Marcom', 'nullable', 'string'],
            'asset_link' => ['required_if:section,Marcom', 'nullable', 'url:http,https', 'max:2048'],
            'production_notes' => ['nullable', 'string'],
            'is_priority' => ['exclude_if:section,Marcom', 'nullable', 'boolean'],
        ];
    }
}
