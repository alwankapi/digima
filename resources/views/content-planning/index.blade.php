@extends('layouts.app')
@section('description', 'Kelola perencanaan konten, penugasan Editor, prioritas syuting, dan progres produksi.')
@section('content')
    <div class="flex justify-end mb-6">
        <a class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-colors"
            href="{{ route('content-planning.create') }}">
            <x-icon name="plus" /> Buat Konten
        </a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4 mb-6">
        <a class="block bg-white border {{ request('status') ? 'border-gray-200' : 'border-blue-500' }} rounded-xl p-5 shadow-sm hover:shadow-md transition-shadow"
            href="{{ route('content-planning.index') }}">
            <div class="text-sm font-medium text-slate-600 mb-1">Total Konten</div>
            <div class="text-3xl font-bold text-blue-600">{{ $counts->sum() }}</div>
        </a>
        @foreach ([\App\ContentStatus::ToDo, \App\ContentStatus::Filmed, \App\ContentStatus::OnProgress, \App\ContentStatus::ForReview, \App\ContentStatus::Revision] as $status)
            <a class="block bg-white border {{ request('status') === $status->value ? 'border-blue-500' : 'border-gray-200' }} rounded-xl p-5 shadow-sm hover:shadow-md transition-shadow"
                href="{{ route('content-planning.index', ['status' => $status->value]) }}">
                <div class="mb-2"><x-status-badge :status="$status" /></div>
                <div class="text-3xl font-bold text-slate-900">{{ $counts[$status->value] ?? 0 }}</div>
            </a>
        @endforeach
    </div>
    <section class="bg-white border border-gray-200 rounded-xl shadow-sm">
        <div class="px-6 py-4 border-b border-gray-200">
            <h2 class="text-lg font-bold text-slate-900">Daftar Konten</h2>
            <p class="text-sm text-slate-500 mt-1">{{ $contents->total() }} konten sesuai kriteria saat ini.</p>
        </div>
        <div class="p-6">
            <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-4 mb-6">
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
                <select name="pillar"
                    class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option value="">Semua Content Pillar</option>
                    @foreach ($pillars as $pillar)
                        <option value="{{ $pillar->id }}" @selected(request('pillar') == $pillar->id)>{{ $pillar->name }}</option>
                    @endforeach
                </select>
                <select name="type"
                    class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option value="">Semua Jenis Konten</option>
                    @foreach ($types as $type)
                        <option value="{{ $type->id }}" @selected(request('type') == $type->id)>{{ $type->name }}</option>
                    @endforeach
                </select>
                <select name="status"
                    class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option value="">Semua status</option>
                    @foreach (\App\ContentStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
                <div class="flex gap-3 col-span-full">
                    <button
                        class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-colors">
                        <x-icon name="search" /> Terapkan Filter
                    </button>
                    <a class="px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors"
                        href="{{ route('content-planning.index') }}">Reset</a>
                </div>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">Tema
                            Konten</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">Kampus
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">Pillar
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">Jenis</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">Platform
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">Deadline
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">Status
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($contents as $content)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-6 py-4">
                                <a href="{{ route('content-planning.show', $content) }}" class="block">
                                    <div class="flex items-center gap-2">
                                        <x-priority-badge :content="$content" />
                                        <strong class="text-slate-900">{{ $content->title }}</strong>
                                    </div>
                                    <small class="block text-slate-500 mt-1">{{ $content->content_code }}</small>
                                </a>
                            </td>
                            <td class="px-6 py-4 text-sm text-slate-600">{{ $content->campus->code }}</td>
                            <td class="px-6 py-4 text-sm text-slate-600">{{ $content->pillar->name }}</td>
                            <td class="px-6 py-4 text-sm text-slate-600">{{ $content->type->name }}</td>
                            <td class="px-6 py-4 text-sm text-slate-600">
                                {{ $content->platforms->pluck('name')->join(', ') }}</td>
                            <td class="px-6 py-4 text-sm text-slate-600">
                                {{ $content->production_deadline->format('d M Y') }}</td>
                            <td class="px-6 py-4"><x-status-badge :status="$content->status" /></td>
                            <td class="px-6 py-4">
                                <div class="flex gap-3">
                                    <a href="{{ route('content-planning.show', $content) }}"
                                        class="text-blue-600 hover:text-blue-700 text-sm font-medium">Detail</a>
                                    <a href="{{ route('content-planning.edit', $content) }}"
                                        class="text-blue-600 hover:text-blue-700 text-sm font-medium">Edit</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-16">
                                <div class="text-center">
                                    <h2 class="text-xl font-bold text-slate-900 mb-2">Belum ada konten yang sesuai.</h2>
                                    <a class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-colors mt-4"
                                        href="{{ route('content-planning.create') }}">Buat Konten</a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
