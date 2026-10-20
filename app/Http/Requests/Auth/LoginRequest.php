<?php

namespace App\Http\Requests\Auth;

use App\Models\LoginActivity;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }

    public function rules(): array
    {
        return ['email' => ['required', 'string', 'email', 'max:255'], 'password' => ['required', 'string', 'max:4096']];
    }

    public function messages(): array
    {
        return ['email.string' => 'Email harus berupa teks.', 'email.required' => 'Email wajib diisi.', 'email.email' => 'Masukkan alamat email yang valid.', 'email.max' => 'Email terlalu panjang.', 'password.string' => 'Kata sandi harus berupa teks.', 'password.required' => 'Kata sandi wajib diisi.', 'password.max' => 'Kata sandi terlalu panjang.'];
    }

    public function authenticate(): void
    {
        $key = Str::transliterate($this->string('email').'|'.$this->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($key).' detik.']);
        }
        $credentials = [...$this->only('email', 'password'), 'is_active' => true, 'archived_at' => null];
        $success = Auth::attemptWhen($credentials, fn (User $user): bool => $user->role !== null);
        $user = $success ? $this->user() : User::query()->where('email', $this->string('email')->toString())->first();
        LoginActivity::create(['user_id' => $user?->id, 'user_name' => $user?->name ?? 'Pengguna tidak dikenal', 'role' => $user?->role?->value, 'campuses' => $user?->campuses()->pluck('code')->all() ?? [], 'successful' => $success, 'logged_in_at' => now()]);
        if (! $success) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi salah, atau akun belum aktif.']);
        }
        RateLimiter::clear($key);
    }
}
