@extends('layouts.app')
@section('description', 'Kelola data referensi yang digunakan dalam perencanaan, produksi, dan publikasi konten
    DIGIMA.')
@section('content')
    <section class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4 mb-6">
        @foreach ($categories as $key => $item)
            <a class="bg-white border-2 rounded-xl p-4 hover:border-blue-500 transition-colors {{ $category === $key ? 'border-blue-500 bg-blue-50' : 'border-gray-200' }}"
                href="{{ route('master-data.index', ['category' => $key]) }}">
                <span class="block text-sm text-slate-600 mb-1">{{ $item['label'] }}</span>
                <strong class="block text-2xl font-bold text-slate-900">{{ $counts[$key] }}</strong>
            </a>
        @endforeach
    </section>

    <section class="bg-white border border-gray-200 rounded-xl shadow-sm">
        <div class="px-6 py-4 border-b border-gray-200 flex items-start justify-between">
            <div>
                <h2 class="text-xl font-bold text-slate-900">{{ $definition['label'] }}</h2>
                <p class="text-sm text-slate-600 mt-1">Data referensi untuk konfigurasi konten.</p>
            </div>
            <a class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-colors"
                href="{{ route('master-data.create', $category) }}">+ Tambah {{ $definition['singular'] }}</a>
        </div>

        <div class="p-6 border-b border-gray-200">
            <nav class="flex gap-2 mb-6 overflow-x-auto" aria-label="Kategori Master Data">
                @foreach ($categories as $key => $item)
                    <a role="tab" aria-selected="{{ $category === $key ? 'true' : 'false' }}"
                        href="{{ route('master-data.index', ['category' => $key]) }}"
                        class="px-4 py-2 rounded-lg font-semibold whitespace-nowrap transition-colors {{ $category === $key ? 'bg-blue-100 text-blue-700' : 'text-slate-600 hover:bg-gray-100' }}">{{ $item['label'] }}</a>
                @endforeach
            </nav>

            <form method="GET" class="grid grid-cols-1 md:grid-cols-{{ $category === 'talents' ? '4' : '3' }} gap-3">
                <input type="hidden" name="category" value="{{ $category }}">
                <label class="sr-only" for="search">{{ $definition['placeholder'] }}</label>
                <input id="search" name="search" value="{{ request('search') }}"
                    placeholder="{{ $definition['placeholder'] }}"
                    class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                @if ($category === 'talents')
                    <select name="campus" aria-label="Kampus"
                        class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Semua kampus</option>
                        @foreach ($campuses as $campus)
                            <option value="{{ $campus->id }}" @selected((string) request('campus') === (string) $campus->id)>{{ $campus->code }}</option>
                        @endforeach
                    </select>
                @endif
                <div class="flex gap-2">
                    <button
                        class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-colors"><x-icon
                            name="search" /> Terapkan Filter</button>
                    <a class="px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors"
                        href="{{ route('master-data.index', ['category' => $category]) }}">Reset Filter</a>
                </div>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase">Nama
                            {{ $definition['singular'] }}</th>
                        @if ($category === 'talents')
                            <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase">Kampus</th>
                        @endif
                        <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase">Jumlah Konten Menggunakan
                            Data</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($records as $record)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4"><strong class="text-slate-900">{{ $record->name }}</strong></td>
                            @if ($category === 'talents')
                                <td class="px-6 py-4"><span
                                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">{{ $record->campus->code }}</span>
                                </td>
                            @endif
                            <td class="px-6 py-4"><span class="text-slate-500">0</span></td>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <a href="{{ route('master-data.edit', [$category, $record]) }}"
                                        class="text-blue-600 hover:underline font-semibold">Edit</a>
                                    <form method="POST" action="{{ route('master-data.destroy', [$category, $record]) }}"
                                        data-confirm-delete class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="text-red-600 hover:underline font-semibold">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $category === 'talents' ? 4 : 3 }}" class="px-6 py-16 text-center">
                                <div class="space-y-4">
                                    <h2 class="text-lg font-semibold text-slate-900">Tidak ada data yang sesuai.</h2>
                                    <a href="{{ route('master-data.create', $category) }}"
                                        class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-colors">Tambah
                                        {{ $definition['singular'] }}</a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-6 py-4 border-t border-gray-200 flex items-center justify-between">
            <span class="text-sm text-slate-600">Menampilkan
                {{ $records->firstItem() ?? 0 }}–{{ $records->lastItem() ?? 0 }} dari {{ $records->total() }}</span>
            <div class="flex gap-2">
                @if ($records->previousPageUrl())
                    <a href="{{ $records->previousPageUrl() }}"
                        class="px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors">Sebelumnya</a>
                @endif
                @if ($records->nextPageUrl())
                    <a href="{{ $records->nextPageUrl() }}"
                        class="px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors">Berikutnya</a>
                @endif
            </div>
        </div>
    </section>

    <dialog id="deleteDialog"
        class="fixed top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 p-6 bg-white border border-gray-300 rounded-xl shadow-xl max-w-md w-full"
        aria-labelledby="deleteTitle">
        <h2 id="deleteTitle" class="text-xl font-bold text-slate-900 mb-4">Hapus Data Master?</h2>
        <p class="text-slate-700 mb-6">Apakah Anda yakin? Data yang dihapus tidak akan tersedia untuk pilihan konten baru.
        </p>
        <div class="flex gap-3 justify-end">
            <button type="button"
                class="px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors"
                data-close-dialog>Batal</button>
            <button type="button"
                class="px-4 py-2 bg-red-600 text-white rounded-lg font-semibold hover:bg-red-700 transition-colors"
                id="confirmDelete">Ya, Hapus Data</button>
        </div>
    </dialog>
@endsection
