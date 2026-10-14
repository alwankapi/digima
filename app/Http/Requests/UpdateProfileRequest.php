<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:255'], 'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($this->user()->id)], 'role' => ['prohibited'], 'is_active' => ['prohibited'], 'campuses' => ['prohibited'], 'affiliation' => ['prohibited'], 'password' => ['prohibited']];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }
    }

    public function messages(): array
    {
        return ['name.string' => 'Nama harus berupa teks.', 'name.max' => 'Nama maksimal 255 karakter.', 'email.max' => 'Email maksimal 255 karakter.', 'name.required' => 'Nama wajib diisi.', 'email.string' => 'Email harus berupa teks.', 'email.required' => 'Email wajib diisi.', 'email.email' => 'Masukkan alamat email yang valid.', 'email.unique' => 'Email sudah digunakan.', '*.prohibited' => 'Akses akun tidak dapat diubah melalui profil.'];
    }
}
