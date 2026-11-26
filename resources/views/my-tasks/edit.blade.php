@extends('layouts.app')
@section('description', 'Kirim link hasil konten untuk direview Content Planner.')
@section('content')
    <div data-workspace-region="detail" data-workspace-content="{{ $content->id }}">
    <section class="editor-form bg-white border border-gray-200 rounded-xl shadow-sm max-w-4xl mx-auto">
        <div class="form-header px-6 py-4 border-b border-gray-200 flex items-center justify-between">
            <h2 class="text-xl font-bold text-slate-900">{{ $title }}</h2>
            <a class="px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors"
                href="{{ route('my-tasks.show', $content) }}">Batal</a>
        </div>
        <form method="POST" class="p-6" action="{{ route('my-tasks.update', $content) }}">
            @csrf
            @method('PATCH')
            <div class="space-y-6">
                <div class="space-y-2">
                    <label for="production_result_url" class="block text-sm font-semibold text-slate-700">Link Hasil Konten (File atau Folder)</label>
                    <input id="production_result_url" type="url" name="production_result_url"
                        value="{{ old('production_result_url', $content->production_result_url) }}"
                        placeholder="https://drive.google.com/file/d/... atau https://drive.google.com/drive/folders/..." required maxlength="4096"
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    @error('production_result_url')
                        <span class="text-sm text-red-600 mt-1">{{ $message }}</span>
                    @enderror
                    <p class="text-xs text-slate-500 mt-1">Tempel link file atau folder Google Drive yang dapat diakses Content Planner. Klik Kirim untuk Review: status otomatis menjadi For Review.</p>
                </div>

                <div class="space-y-2">
                    <label for="comment" class="block text-sm font-semibold text-slate-700">Komentar untuk Content Planner (opsional)</label>
                    <textarea id="comment" name="comment" rows="4" maxlength="5000"
                        placeholder="Tambahkan catatan hasil edit atau revisi untuk Content Planner."
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">{{ old('comment') }}</textarea>
                    @error('comment')
                        <span class="text-sm text-red-600 mt-1">{{ $message }}</span>
                    @enderror
                    <p class="text-xs text-slate-500">Maksimal 5.000 karakter. Komentar tersimpan bersama riwayat pengiriman review.</p>
                </div>

                @include('content-planning.review-history')
            </div>

            <div class="form-actions flex items-center justify-end gap-3 pt-6 border-t border-gray-200 mt-6">
                <a class="px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors"
                    href="{{ route('my-tasks.show', $content) }}">Batal</a>
                <button type="submit"
                    class="px-6 py-2 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-colors">Kirim
                    untuk Review</button>
            </div>
        </form>
    </section>
    </div>
@endsection
