<?php

namespace App\Http\Requests;

use App\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === UserRole::SuperAdmin;
    }

    public function rules(): array
    {
        return $this->accountRules(['required', 'string', 'min:12', 'confirmed']);
    }

    protected function accountRules(array $passwordRules): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'lowercase', Rule::unique('users')],
            'password' => $passwordRules,
            'role' => ['required', Rule::enum(UserRole::class)],
            'is_active' => ['required', 'boolean'],
            'campuses' => ['nullable', 'array', 'required_if:role,'.UserRole::AdminSocialMedia->value],
            'campuses.*' => ['integer', Rule::exists('campuses', 'id')],
            'affiliation' => ['nullable', 'string', Rule::in(['Rankpillar']), 'prohibited_unless:role,'.UserRole::ContentPlanner->value.','.UserRole::Editor->value],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }

    public function messages(): array
    {
        return ['campuses.required_if' => 'Pilih minimal satu kampus untuk Admin Social Media.', 'password.min' => 'Kata sandi minimal 12 karakter.', 'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.', 'affiliation.prohibited_unless' => 'Afiliasi hanya tersedia untuk Content Planner atau Editor.'];
    }
}
