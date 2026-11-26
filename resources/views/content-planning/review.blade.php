@extends('layouts.app')
@section('description', 'Review konten yang telah selesai diproduksi oleh Editor.')
@section('content')
    <div class="mobile-kpi-grid grid grid-cols-1 gap-4 mb-6">
        <a class="block bg-white border border-blue-500 rounded-xl p-5 shadow-sm hover:shadow-md transition-shadow"
            href="{{ route('content-planning.review') }}">
            <div class="text-sm font-medium text-slate-600 mb-1">Total Review</div>
            <div class="text-3xl font-bold text-blue-600" data-review-count data-workspace-region="review-count">{{ $contents->total() }}</div>
        </a>
    </div>

    <section class="bg-white border border-gray-200 rounded-xl shadow-sm" data-review-queue>
        <div class="px-6 py-4 border-b border-gray-200">
            <h2 class="text-lg font-bold text-slate-900">Konten untuk Review</h2>
            <p class="text-sm text-slate-500 mt-1">Konten dengan status For Review dan Revision milik Anda.</p>
        </div>
        <div class="p-6">
            <form method="GET" data-auto-filter class="flex gap-3 mb-6">
                <input name="search" value="{{ request('search') }}" placeholder="Cari tema konten..."
                    aria-label="Cari tema konten"
                    class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
            </form>

            <div data-workspace-region="review-results">
            @if ($contents->isEmpty())
                <div class="text-center py-16">
                    <p class="text-slate-500">Tidak ada konten yang perlu direview saat ini.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="responsive-list w-full text-left align-top">
                        <thead class="bg-gray-50 border-b border-gray-200">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">
                                    Tema Konten</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">
                                    Editor</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">
                                    Status</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase tracking-wider">
                                    Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach ($contents as $content)
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td data-label="Tema Konten" class="px-6 py-4">
                                        <div class="flex flex-wrap items-center gap-2"><strong class="text-slate-900">{{ $content->title }}</strong> <x-content-origin :content="$content" /></div>
                                        <br><span class="text-sm text-slate-500"><x-campus-label :campus="$content->campus" size="sm" /> ·
                                            {{ $content->type->name }}</span>
                                    </td>
                                    <td data-label="Editor" class="px-6 py-4 text-sm text-slate-600"><x-person :user="$content->editor"
                                            fallback="—" /></td>
                                    <td data-label="Status" class="px-6 py-4">
                                        <x-status-badge :status="$content->status" />
                                    </td>
                                    <td data-label="Aksi" class="px-6 py-4">
                                        <a class="inline-flex items-center gap-2 px-3 py-1.5 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700 transition-colors"
                                            href="{{ route('content-planning.review.show', $content) }}">Review</a>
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
        </div>
    </section>
@endsection
