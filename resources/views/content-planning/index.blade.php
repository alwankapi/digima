@extends('layouts.app')
@section('description', 'Kelola perencanaan konten, penugasan Editor, prioritas syuting, dan progres produksi.')
@section('content')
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
        <div class="flex flex-wrap items-center justify-between px-6 py-4 border-b border-gray-200">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Daftar Konten</h2>
                <p class="text-sm text-slate-500 mt-1">{{ $contents->total() }} konten sesuai kriteria saat ini.</p>
            </div>
            <div>
                <a class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-colors"
                    href="{{ route('content-planning.create') }}">
                    <x-icon name="plus" /> Buat Konten
                </a>
            </div>
        </div>
        <div class="p-6">
            <form method="GET" data-auto-filter class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-4 mb-6">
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
                <select name="scope" aria-label="Filter deadline produksi"
                    class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option value="">Semua deadline</option>
                    <option value="due-soon" @selected(request('scope') === 'due-soon')>Deadline Mendekat</option>
                    <option value="overdue" @selected(request('scope') === 'overdue')>Overdue</option>
                </select>
                <select name="status"
                    class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option value="">Semua status</option>
                    @foreach (\App\ContentStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
                <div class="flex gap-3 col-span-full">
                    <a class="px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors"
                        href="{{ route('content-planning.index') }}">Reset</a>
                </div>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left align-top">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-3 whitespace-nowrap text-left text-xs font-bold text-slate-700 uppercase tracking-wider">Tema Konten</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">Kampus
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">Bagian</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">Pillar</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">Jenis</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">Deadline</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($contents as $content)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <a href="{{ route('content-planning.show', $content) }}" class="block">
                                    <div class="flex flex-nowrap items-center gap-2">
                                        <x-priority-badge :content="$content" />
                                        <strong class="text-slate-900">{{ $content->title }}</strong>
                                        <x-content-origin :content="$content" />
                                    </div>
                                </a>
                            </td>
                            <td class="px-6 py-4 text-sm text-slate-600"><x-campus-label :campus="$content->campus" size="sm" /></td>
                            <td class="px-6 py-4 text-sm text-slate-600">{{ $content->section ?? '—' }}</td>
                            <td class="px-6 py-4 text-sm text-slate-600">{{ $content->pillar?->name ?? '—' }}</td>
                            <td class="px-6 py-4 text-sm text-slate-600">{{ $content->type?->name ?? '—' }}</td>
                            <td class="px-6 py-4"><x-status-badge :status="$content->status" /></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-600">
                                {{ $content->production_deadline?->format('d M Y') ?? '—' }}</td>
                            <td class="px-6 py-4">
                                <button type="button" popovertarget="content-actions-{{ $content->id }}"
                                    aria-label="Aksi konten {{ $content->title }}"
                                    class="inline-flex size-9 items-center justify-center rounded-lg border border-gray-200 text-slate-600 hover:bg-gray-100 focus-visible:ring-2 focus-visible:ring-blue-500">
                                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="2" /><circle cx="12" cy="12" r="2" /><circle cx="12" cy="19" r="2" /></svg>
                                </button>
                                <div id="content-actions-{{ $content->id }}" popover data-action-menu
                                    class="fixed m-0 w-52 rounded-xl border border-gray-200 bg-white p-1.5 text-sm shadow-lg">
                                    <a href="{{ route('content-planning.show', $content) }}" class="block rounded-lg px-3 py-2 text-slate-700 hover:bg-gray-50">Detail Konten</a>
                                    <a href="{{ route('content-planning.edit', $content) }}" class="block rounded-lg px-3 py-2 text-slate-700 hover:bg-gray-50">Edit Konten</a>
                                    @if ($content->section !== 'Marcom' && $content->status === \App\ContentStatus::ToDo)
                                        <form method="POST" action="{{ route('content-planning.priority', $content) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="is_priority" value="{{ $content->is_priority ? '0' : '1' }}">
                                            <button type="submit" class="w-full rounded-lg px-3 py-2 text-left text-slate-700 hover:bg-gray-50">{{ $content->is_priority ? 'Hapus Prioritas' : 'Jadikan Prioritas' }}</button>
                                        </form>
                                    @else
                                        <button type="button" disabled class="w-full cursor-not-allowed rounded-lg px-3 py-2 text-left text-slate-400" title="Prioritas hanya tersedia untuk konten To Do selain Marcom">Jadikan Prioritas</button>
                                    @endif
                                    @if ($content->status !== \App\ContentStatus::Canceled)
                                        <form method="POST" action="{{ route('content-planning.cancel', $content) }}" onsubmit="return confirm('Batalkan konten ini?')">
                                            @csrf
                                            <button type="submit" class="w-full rounded-lg px-3 py-2 text-left text-red-600 hover:bg-red-50">Batalkan Konten</button>
                                        </form>
                                    @else
                                        <button type="button" disabled class="w-full cursor-not-allowed rounded-lg px-3 py-2 text-left text-slate-400">Batalkan Konten</button>
                                    @endif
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
