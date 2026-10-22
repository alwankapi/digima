@extends('layouts.app')
@section('description', 'Review konten yang telah selesai diproduksi oleh Editor.')
@section('content')
    <div class="grid grid-cols-1 gap-4 mb-6">
        <a class="block bg-white border border-blue-500 rounded-xl p-5 shadow-sm hover:shadow-md transition-shadow"
            href="{{ route('content-planning.review') }}">
            <div class="text-sm font-medium text-slate-600 mb-1">Total Review</div>
            <div class="text-3xl font-bold text-blue-600">{{ $contents->total() }}</div>
        </a>
    </div>

    <section class="bg-white border border-gray-200 rounded-xl shadow-sm">
        <div class="px-6 py-4 border-b border-gray-200">
            <h2 class="text-lg font-bold text-slate-900">Konten untuk Review</h2>
            <p class="text-sm text-slate-500 mt-1">Konten dengan status For Review dan Revision milik Anda.</p>
        </div>
        <div class="p-6">
            <form method="GET" class="flex gap-3 mb-6">
                <input name="search" value="{{ request('search') }}" placeholder="Cari tema konten..."
                    aria-label="Cari tema konten"
                    class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                <button type="submit"
                    class="px-6 py-2 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-colors">Cari</button>
            </form>

            @if ($contents->isEmpty())
                <div class="text-center py-16">
                    <p class="text-slate-500">Tidak ada konten yang perlu direview saat ini.</p>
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
                                    <td class="px-6 py-4 text-sm text-slate-600">{{ $content->content_code }}</td>
                                    <td class="px-6 py-4">
                                        <strong class="text-slate-900">{{ $content->title }}</strong>
                                        <br><span class="text-sm text-slate-500">{{ $content->campus->code }} ·
                                            {{ $content->type->name }}</span>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-slate-600"><x-person :user="$content->editor"
                                            fallback="—" /></td>
                                    <td class="px-6 py-4">
                                        <x-status-badge :status="$content->status" />
                                    </td>
                                    <td class="px-6 py-4">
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
    </section>
@endsection
