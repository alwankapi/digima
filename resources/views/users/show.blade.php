@extends('layouts.app')
@section('description', 'Informasi akun dan cakupan akses pengguna DIGIMA.')
@section('content')
    <div class="flex flex-wrap gap-3 mb-6">
        <a class="inline-flex items-center gap-2 px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors"
            href="{{ route('users.index') }}">← Kembali ke User Management</a>
        <a class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-colors"
            href="{{ route('users.edit', $managedUser) }}">Edit Pengguna</a>
    </div>

    <section class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <article class="bg-white border border-gray-200 rounded-xl shadow-sm">
            <div class="px-6 py-4 border-b border-gray-200">
                <div class="flex items-center gap-3">
                    <span
                        class="flex items-center justify-center w-16 h-16 rounded-full bg-blue-100 text-blue-700 font-bold text-xl">{{ $managedUser->initials() }}</span>
                    <div>
                        <h2 class="text-xl font-bold text-slate-900">{{ $managedUser->name }}</h2>
                        <p class="text-sm text-slate-500">{{ $managedUser->email }}</p>
                    </div>
                </div>
            </div>
            <dl class="p-6 space-y-4">
                <div class="flex justify-between py-2 border-b border-gray-100">
                    <dt class="text-sm font-semibold text-slate-700">Role</dt>
                    <dd>
                        <span
                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                            {{ $managedUser->role?->label() ?? 'Belum diatur' }}
                        </span>
                    </dd>
                </div>
                <div class="flex justify-between py-2 border-b border-gray-100">
                    <dt class="text-sm font-semibold text-slate-700">Status Akun</dt>
                    <dd>
                        <span
                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $managedUser->is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                            {{ $managedUser->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </dd>
                </div>
                <div class="flex justify-between py-2 border-b border-gray-100">
                    <dt class="text-sm font-semibold text-slate-700">Afiliasi</dt>
                    <dd class="text-sm text-slate-900">{{ $managedUser->affiliation ?? '—' }}</dd>
                </div>
                <div class="flex justify-between py-2 border-b border-gray-100">
                    <dt class="text-sm font-semibold text-slate-700">Akses Kampus</dt>
                    <dd class="text-sm text-slate-900">
                        {{ $managedUser->role === \App\UserRole::AdminSocialMedia ? ($managedUser->campuses->pluck('code')->join(', ') ?: 'Belum diatur') : 'Lintas kampus sesuai peran' }}
                    </dd>
                </div>
            </dl>
        </article>

        <article class="bg-white border border-gray-200 rounded-xl shadow-sm">
            <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                <h2 class="text-lg font-bold text-slate-900">Akses dan Peran</h2>
                <x-icon name="lock" />
            </div>
            <div class="p-6">
                <p class="text-sm text-slate-700">
                    {{ $managedUser->role?->description() ?? 'Role belum ditetapkan untuk akun ini.' }}</p>
                <p class="text-xs text-slate-500 mt-4">Hak akses mengikuti role dan konfigurasi kampus yang tersimpan.
                    Afiliasi tidak menambahkan permission baru.</p>
            </div>
        </article>
    </section>

    @if ($managedUser->id !== auth()->id() && !$managedUser->archived_at)
        <section class="bg-white border border-gray-200 rounded-xl shadow-sm">
            <div class="p-6">
                <h2 class="text-lg font-bold text-slate-900 mb-2">Arsipkan Pengguna</h2>
                <p class="text-sm text-slate-600 mb-4">Akun tidak bisa login dan hilang dari daftar pengguna. Konten serta
                    riwayat tetap tersimpan.</p>
                <form method="POST" action="{{ route('users.destroy', $managedUser) }}" data-confirm-delete>
                    @csrf
                    @method('DELETE')
                    <button
                        class="px-4 py-2 border border-red-300 text-red-700 rounded-lg font-semibold hover:bg-red-50 transition-colors">Arsipkan
                        Pengguna</button>
                </form>
            </div>
        </section>

        <dialog id="deleteDialog" aria-labelledby="archiveTitle" class="rounded-lg border border-gray-300 p-6 max-w-md">
            <h2 id="archiveTitle" class="text-xl font-bold text-slate-900 mb-2">Arsipkan pengguna ini?</h2>
            <p class="text-sm text-slate-600 mb-6">Akses akun akan ditutup. Konten dan riwayat tidak dihapus.</p>
            <div class="flex items-center justify-end gap-3">
                <button type="button"
                    class="px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors"
                    data-close-dialog>Batal</button>
                <button type="button"
                    class="px-6 py-2 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-colors"
                    id="confirmDelete">Ya, Arsipkan</button>
            </div>
        </dialog>
    @endif
@endsection
