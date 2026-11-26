@extends('layouts.app')

@section('description', 'Atur informasi akun, peran, dan akses pengguna sesuai ketentuan DIGIMA.')

@section('content')
    <section class="editor-form bg-white border border-gray-200 rounded-xl shadow-sm">
        <div class="form-header px-6 py-4 border-b border-gray-200 flex items-center justify-between">
            <h2 class="text-xl font-bold text-slate-900">{{ $title }}</h2>
            <a class="px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors"
                href="{{ $managedUser->exists ? route('users.show', $managedUser) : route('users.index') }}">Batal</a>
        </div>

        <form method="POST" action="{{ $managedUser->exists ? route('users.update', $managedUser) : route('users.store') }}"
            class="p-6">
            @csrf

            @if ($managedUser->exists)
                @method('PATCH')
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Nama Pengguna -->
                <div class="space-y-2">
                    <label for="name" class="block text-sm font-semibold text-slate-700">Nama Pengguna</label>
                    <input id="name" name="name" value="{{ old('name', $managedUser->name) }}" required
                        aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    @error('name')
                        <span class="text-sm text-red-600 mt-1 block">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Email -->
                <div class="space-y-2">
                    <label for="email" class="block text-sm font-semibold text-slate-700">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $managedUser->email) }}"
                        required aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    @error('email')
                        <span class="text-sm text-red-600 mt-1 block">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Role -->
                <div class="space-y-2">
                    <label for="role" class="block text-sm font-semibold text-slate-700">Role</label>
                    <select id="role" name="role" required data-role-select
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        @foreach ($roles as $role)
                            <option value="{{ $role->value }}" @selected(old('role', $managedUser->role?->value) === $role->value)>
                                {{ $role->label() }}
                            </option>
                        @endforeach
                    </select>
                    @error('role')
                        <span class="text-sm text-red-600 mt-1 block">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Afiliasi -->
                <div class="space-y-2">
                    <label for="affiliation" class="block text-sm font-semibold text-slate-700">Afiliasi</label>
                    <select id="affiliation" name="affiliation" data-affiliation-field
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Tidak ada</option>
                        <option value="Rankpillar" @selected(old('affiliation', $managedUser->affiliation) === 'Rankpillar')>
                            Rankpillar
                        </option>
                    </select>
                    <small class="text-xs text-slate-500">Hanya untuk Content Planner atau Editor.</small>
                    @error('affiliation')
                        <span class="text-sm text-red-600 mt-1 block">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Akses Kampus -->
                <div class="space-y-2" data-campus-field>
                    <label class="block text-sm font-semibold text-slate-700">Akses Kampus</label>
                    <x-campus-dropdown :campuses="$campuses" name="campus" :selected="$managedUser->campuses->first()?->id" />
                    <small class="text-xs text-slate-500">Wajib untuk Admin Social Media.</small>
                    @error('campus')
                        <span class="text-sm text-red-600 mt-1 block">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Status Akun -->
                <div class="space-y-2">
                    <label for="is_active" class="block text-sm font-semibold text-slate-700">Status Akun</label>
                    <input type="hidden" name="is_active" value="0">
                    <select id="is_active" name="is_active"
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="1" @selected(old('is_active', $managedUser->is_active) == 1)>Aktif</option>
                        <option value="0" @selected(old('is_active', $managedUser->is_active) == 0)>Nonaktif</option>
                    </select>
                </div>

                <!-- Password -->
                <div class="space-y-2">
                    <label for="password" class="block text-sm font-semibold text-slate-700">
                        {{ $managedUser->exists ? 'Kata Sandi Baru (opsional)' : 'Kata Sandi' }}
                    </label>
                    <div class="relative">
                        <input id="password" type="password" name="password" {{ $managedUser->exists ? '' : 'required' }}
                            class="w-full px-4 py-2 pr-12 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <button type="button"
                            class="absolute right-2 top-1/2 -translate-y-1/2 w-9 h-9 border-0 rounded-md bg-transparent text-slate-400 flex items-center justify-center hover:bg-slate-50 hover:text-slate-600 cursor-pointer transition-colors"
                            data-toggle-password="password" aria-label="Tampilkan kata sandi" aria-pressed="false"
                            title="Tampilkan kata sandi">
                            <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M2.5 12s3.3-6 9.5-6 9.5 6 9.5 6-3.3 6-9.5 6-9.5-6-9.5-6Z"
                                    stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
                                <circle cx="12" cy="12" r="2.5" stroke="currentColor" stroke-width="1.6" />
                            </svg>
                        </button>
                    </div>
                    <small class="text-xs text-slate-500">
                        {{ $managedUser->exists ? 'Kosongkan jika tidak ingin mengganti kata sandi.' : 'Minimal 8 karakter.' }}
                    </small>
                    @error('password')
                        <span class="text-sm text-red-600 mt-1 block">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Konfirmasi Password -->
                <div class="space-y-2">
                    <label for="password_confirmation" class="block text-sm font-semibold text-slate-700">
                        Konfirmasi Kata Sandi{{ $managedUser->exists ? ' (opsional)' : '' }}
                    </label>
                    <div class="relative">
                        <input id="password_confirmation" type="password" name="password_confirmation"
                            {{ $managedUser->exists ? '' : 'required' }}
                            class="w-full px-4 py-2 pr-12 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <button type="button"
                            class="absolute right-2 top-1/2 -translate-y-1/2 w-9 h-9 border-0 rounded-md bg-transparent text-slate-400 flex items-center justify-center hover:bg-slate-50 hover:text-slate-600 cursor-pointer transition-colors"
                            data-toggle-password="password_confirmation" aria-label="Tampilkan kata sandi"
                            aria-pressed="false" title="Tampilkan kata sandi">
                            <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M2.5 12s3.3-6 9.5-6 9.5 6 9.5 6-3.3 6-9.5 6-9.5-6-9.5-6Z"
                                    stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
                                <circle cx="12" cy="12" r="2.5" stroke="currentColor" stroke-width="1.6" />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="form-actions flex items-center justify-end gap-3 pt-6 border-t border-gray-200 mt-6">
                <a class="px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors"
                    href="{{ $managedUser->exists ? route('users.show', $managedUser) : route('users.index') }}">
                    Batal
                </a>
                <button
                    class="px-6 py-2 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-colors">
                    {{ $managedUser->exists ? 'Simpan Perubahan' : 'Simpan Pengguna' }}
                </button>
            </div>
        </form>
    </section>
@endsection
