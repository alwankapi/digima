@extends('layouts.app')
@section('description', 'Kelola nama dan email yang digunakan untuk akun DIGIMA Anda.')
@section('content')
    <div class="editor-form mx-auto max-w-5xl space-y-6">
        <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <div class="flex flex-col items-center gap-5 text-center sm:flex-row sm:text-left">
                <span class="flex h-20 w-20 shrink-0 items-center justify-center rounded-full bg-blue-100 text-2xl font-bold text-blue-700 ring-4 ring-blue-50" aria-hidden="true">{{ $user->initials() }}</span>
                <div class="min-w-0 space-y-2">
                    <h2 class="break-words text-xl font-bold text-slate-900">{{ $user->name }}</h2>
                    <p class="break-all text-sm text-slate-500">{{ $user->email }}</p>
                    <x-role-badge :role="$user->role" />
                </div>
            </div>
            <p class="mt-5 text-xs text-slate-500">Avatar menggunakan inisial nama dan diperbarui setelah perubahan nama disimpan.</p>
        </section>
        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
        <section class="rounded-xl border border-gray-200 bg-white shadow-sm lg:col-span-2">
            <div class="border-b border-gray-200 px-6 py-4">
                <h2 class="text-lg font-bold text-slate-900">Informasi Pengguna</h2>
                <p class="mt-1 text-sm text-slate-500">Perbarui nama dan email akun Anda.</p>
            </div>
            <form class="space-y-5 p-6" method="POST" action="{{ route('profile.update') }}">
                @csrf
                @method('PATCH')
                <div class="space-y-2">
                    <label for="name" class="block text-sm font-semibold text-slate-700">Nama Pengguna</label>
                    <input id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="255" autocomplete="name"
                        class="w-full rounded-lg border border-gray-300 px-4 py-2 text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                        aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}" @error('name') aria-describedby="name-error" @enderror>
                    @error('name')
                        <p id="name-error" class="text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div class="space-y-2">
                    <label for="email" class="block text-sm font-semibold text-slate-700">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required maxlength="255" autocomplete="email"
                        class="w-full rounded-lg border border-gray-300 px-4 py-2 text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                        aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" aria-describedby="email-help{{ $errors->has('email') ? ' email-error' : '' }}">
                    <p id="email-help" class="text-xs text-slate-500">Email ini digunakan untuk masuk ke DIGIMA.</p>
                    @error('email')
                        <p id="email-error" class="text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                @if ($errors->any())
                    <p class="rounded-lg bg-red-50 p-3 text-sm text-red-700" role="alert">Periksa data sebelum menyimpan.</p>
                @endif
                <div class="form-actions flex flex-col-reverse gap-3 border-t border-gray-200 pt-5 sm:flex-row sm:justify-end">
                    <a href="{{ route($user->role->value . '.dashboard') }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 px-4 py-2 font-semibold text-slate-700 transition-colors hover:bg-gray-50">Batal</a>
                    <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-5 py-2 font-semibold text-white transition-colors hover:bg-blue-700" data-saving>Simpan Perubahan</button>
                </div>
            </form>
        </section>
        <section class="rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="flex items-center justify-between gap-3 border-b border-gray-200 px-6 py-4">
                <h2 class="text-lg font-bold text-slate-900">Akses dan Peran</h2>
                <span class="text-slate-400"><x-icon name="lock" /></span>
            </div>
            <div class="space-y-5 p-6">
                <dl class="space-y-4">
                    <div class="space-y-2">
                        <dt class="text-sm font-semibold text-slate-700">Role</dt>
                        <dd><x-role-badge :role="$user->role" /></dd>
                    </div>
                    <div class="space-y-2 border-t border-gray-100 pt-4">
                        <dt class="text-sm font-semibold text-slate-700">Status akun</dt>
                        <dd><span class="inline-flex items-center rounded-full bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-800">Aktif</span></dd>
                    </div>
                    @if ($user->role === \App\UserRole::AdminSocialMedia)
                        <div class="space-y-2 border-t border-gray-100 pt-4">
                            <dt class="text-sm font-semibold text-slate-700">Akses kampus</dt>
                            <dd><x-campus-labels :campuses="$user->campuses" empty="Belum ditetapkan" /></dd>
                        </div>
                    @endif
                    @if ($user->affiliation)
                        <div class="space-y-2 border-t border-gray-100 pt-4">
                            <dt class="text-sm font-semibold text-slate-700">Afiliasi</dt>
                            <dd class="break-words text-sm text-slate-600">{{ $user->affiliation }}</dd>
                        </div>
                    @endif
                </dl>
                <p class="rounded-lg bg-blue-50 p-3 text-xs leading-relaxed text-blue-800">Perubahan role dan akses kampus dikelola oleh Super Admin.</p>
            </div>
        </section>
        </div>
    </div>
@endsection
