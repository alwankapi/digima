@extends('layouts.app')
@section('description', 'Daftar konten jadi yang Anda kirimkan untuk publikasi.')
@section('content')
    <div class="flex justify-end mb-6">
        <a class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-colors"
            href="{{ route('task-force.create') }}">+ Kirim Konten Jadi</a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <a class="block bg-white border {{ request('status') ? 'border-gray-200' : 'border-blue-500' }} rounded-xl p-5 shadow-sm hover:shadow-md transition-shadow"
            href="{{ route('task-force.index') }}">
            <div class="text-sm font-medium text-slate-600 mb-1">Total Konten</div>
            <div class="text-3xl font-bold text-blue-600">{{ $counts->sum() }}</div>
        </a>
        @foreach ([\App\ContentStatus::Done, \App\ContentStatus::Scheduled, \App\ContentStatus::Uploaded] as $status)
            <a class="block bg-white border {{ request('status') === $status->value ? 'border-blue-500' : 'border-gray-200' }} rounded-xl p-5 shadow-sm hover:shadow-md transition-shadow"
                href="{{ route('task-force.index', ['status' => $status->value]) }}">
                <div class="mb-2"><x-status-badge :status="$status" /></div>
                <div class="text-3xl font-bold text-slate-900">{{ $counts[$status->value] ?? 0 }}</div>
            </a>
        @endforeach
    </div>

    <section class="bg-white border border-gray-200 rounded-xl shadow-sm">
        <div class="px-6 py-4 border-b border-gray-200">
            <h2 class="text-lg font-bold text-slate-900">Daftar Konten Jadi</h2>
            <p class="text-sm text-slate-500 mt-1">{{ $contents->total() }} konten sesuai kriteria saat ini.</p>
        </div>
        <div class="p-6">
            <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                <input name="search" value="{{ request('search') }}" placeholder="Cari tema konten..."
                    aria-label="Cari tema konten"
                    class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                <select name="campus"
                    class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option value="">Semua kampus</option>
                    @foreach ($campuses as $campus)
                        <option value="{{ $campus->id }}" @selected(request('campus') == $campus->id)>{{ $campus->code }}</option>
                    @endforeach
                </select>
                <select name="status"
                    class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option value="">Semua status</option>
                    @foreach ([\App\ContentStatus::Done, \App\ContentStatus::Scheduled, \App\ContentStatus::Uploaded] as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
                <button type="submit"
                    class="px-6 py-2 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-colors">Filter</button>
            </form>
            @if ($contents->isEmpty())
                <div class="text-center py-16">
                    <p class="text-slate-500">Belum ada konten jadi yang dikirim. Klik tombol "+ Kirim Konten Jadi" untuk
                        memulai.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b border-gray-200">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">
                                    Kode</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">
                                    Tema Konten</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">
                                    Kampus</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">
                                    Platform</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">
                                    Tanggal Publikasi</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">
                                    Status</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach ($contents as $content)
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="px-6 py-4 text-sm text-slate-600">{{ $content->content_code }}</td>
                                    <td class="px-6 py-4"><strong class="text-slate-900">{{ $content->title }}</strong>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-slate-600">{{ $content->campus->code }}</td>
                                    <td class="px-6 py-4 text-sm text-slate-600">
                                        {{ $content->platforms->pluck('name')->join(', ') ?: 'Belum dipilih' }}</td>
                                    <td class="px-6 py-4 text-sm text-slate-600">
                                        {{ $content->publication_date->translatedFormat('d M Y') }}</td>
                                    <td class="px-6 py-4"><x-status-badge :status="$content->status" /></td>
                                    <td class="px-6 py-4">
                                        <a href="{{ route('task-force.show', $content) }}"
                                            class="inline-flex items-center gap-2 px-3 py-1.5 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700 transition-colors">Detail</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-6">
                    {{ $contents->links() }}
                </div>
            @endif
        </div>
    </section>
@endsection
