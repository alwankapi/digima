@extends('layouts.app')
@section('description', 'Kelola pengguna, role, dan akses kampus dalam sistem DIGIMA.')
@section('content')

    <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6 gap-4 mb-6" aria-label="Ringkasan pengguna">
        <a class="block bg-white border {{ request('role') ? 'border-gray-200' : 'border-blue-500' }} rounded-xl text-xs p-5 shadow-sm hover:shadow-md transition-shadow"
            href="{{ route('users.index') }}">
            <div class="text-sm font-medium text-slate-600 mb-1">Total Pengguna</div>
            <div class="text-3xl font-bold text-blue-600">{{ $counts->sum() }}</div>
        </a>
        @foreach (\App\UserRole::cases() as $role)
            <a class="block bg-white border {{ request('role') === $role->value ? 'border-blue-500' : 'border-gray-200' }} rounded-xl text-xs p-5 shadow-sm hover:shadow-md transition-shadow"
                href="{{ route('users.index', array_filter(['role' => $role->value, 'search' => request('search'), 'campus' => request('campus'), 'affiliation' => request('affiliation')])) }}">
                <div class="text-sm font-medium text-slate-600 mb-1">{{ $role->label() }}</div>
                <div class="text-3xl font-bold text-slate-900">{{ $counts[$role->value] ?? 0 }}</div>
            </a>
        @endforeach
    </div>

    <section class="bg-white border border-gray-200 rounded-xl shadow-sm">
        <div class="px-6 py-4 border-b border-gray-200 flex justify-between align-items-center">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Daftar Pengguna</h2>
                <p class="text-sm text-slate-500 mt-1">{{ $users->total() }} pengguna sesuai kriteria saat ini.</p>
            </div>
            <div>
                <a href="{{ route('users.create') }}"
                    class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-colors">+
                    Tambah Pengguna</a>
            </div>
        </div>
        <div class="p-6">
            <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2 mb-6">
                <label class="sr-only" for="search">Cari pengguna</label>
                <input id="search" name="search" value="{{ request('search') }}"
                    placeholder="Cari nama atau email pengguna..."
                    class="px-4 text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                <select name="role" aria-label="Role"
                    class="px-4 text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option value="">Semua role</option>
                    @foreach (\App\UserRole::cases() as $role)
                        <option value="{{ $role->value }}" @selected(request('role') === $role->value)>{{ $role->label() }}</option>
                    @endforeach
                </select>
                <select name="campus" aria-label="Kampus"
                    class="px-4 text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option value="">Semua kampus</option>
                    @foreach ($campuses as $campus)
                        <option value="{{ $campus->id }}" @selected((string) request('campus') === (string) $campus->id)>{{ $campus->code }}</option>
                    @endforeach
                </select>
                <select name="affiliation" aria-label="Afiliasi"
                    class="px-4 text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option value="">Semua afiliasi</option>
                    <option value="Rankpillar" @selected(request('affiliation') === 'Rankpillar')>Rankpillar</option>
                </select>
                <div class="flex gap-2">
                    <button
                        class="flex-1 inline-flex items-center justify-center gap-2 px-4 text-xs py-2 border border-blue-500 text-blue-500 rounded-lg font-semibold hover:bg-blue-100 transition-colors">
                        Terapkan Filter
                    </button>
                    <a class="px-4 text-xs py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors"
                        href="{{ route('users.index') }}">Reset</a>
                </div>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">
                                Pengguna</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">Role
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">Akses
                                Kampus</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">
                                Afiliasi</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">Status
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($users as $managedUser)
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="px-6 py-4">
                                    <a class="flex items-center gap-3" href="{{ route('users.show', $managedUser) }}">
                                        <span
                                            class="flex items-center justify-center w-10 h-10 rounded-full bg-blue-100 text-blue-700 font-semibold text-sm">{{ $managedUser->initials() }}</span>
                                        <span>
                                            <div class="font-semibold text-slate-900">{{ $managedUser->name }}</div>
                                            <div class="text-sm text-slate-500">{{ $managedUser->email }}</div>
                                        </span>
                                    </a>
                                </td>
                                <td class="px-6 py-4">
                                    <span
                                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                        {{ $managedUser->role?->label() ?? 'Belum diatur' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm text-slate-600">
                                    {{ $managedUser->role === \App\UserRole::AdminSocialMedia ? ($managedUser->campuses->pluck('code')->join(', ') ?: 'Belum diatur') : 'Lintas kampus' }}
                                </td>
                                <td class="px-6 py-4 text-sm text-slate-600">{{ $managedUser->affiliation ?? '—' }}</td>
                                <td class="px-6 py-4">
                                    <span
                                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $managedUser->is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                        {{ $managedUser->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <a href="{{ route('users.show', $managedUser) }}"
                                        class="inline-flex items-center gap-2 px-3 py-1.5 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700 transition-colors">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-16 text-center text-slate-500">
                                    Tidak ada pengguna yang sesuai dengan kriteria filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-6">
                {{ $users->links() }}
            </div>
        </div>
    </section>
@endsection
