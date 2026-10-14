<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', 'string', Rule::in(['approve', 'revise'])],
            'revision_notes' => ['nullable', 'required_if:decision,revise', 'string', 'max:5000'],
            'review_timestamp' => ['nullable', 'string', 'regex:/\A(?:[0-9]{2}:)?[0-5][0-9]:[0-5][0-9]\z/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decision.required' => 'Keputusan review harus dipilih.',
            'decision.in' => 'Keputusan review tidak valid.',
            'decision.string' => 'Keputusan review harus berupa teks.',
            'revision_notes.string' => 'Komentar review harus berupa teks.',
            'review_timestamp.string' => 'Timestamp video harus berupa teks.',
            'review_timestamp.regex' => 'Timestamp video harus memakai format 01:25 atau 00:01:25.',
            'revision_notes.required_if' => 'Catatan revisi wajib diisi saat meminta revisi.',
            'revision_notes.max' => 'Catatan revisi terlalu panjang.',
        ];
    }
}
