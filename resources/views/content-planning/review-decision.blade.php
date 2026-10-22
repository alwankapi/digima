@if ($content->section !== 'Marcom' && $content->status === App\ContentStatus::ForReview)
    <section class="bg-white border border-gray-200 rounded-xl shadow-sm mt-6" id="review-decision">
        <div class="px-6 py-4 border-b border-gray-200">
            <h2 class="text-lg font-bold text-slate-900">Keputusan Review</h2>
        </div>
        <div class="p-6">
            <form method="POST" action="{{ route('content-planning.review.decision', $content) }}" id="reviewForm">
                @csrf
                <div class="space-y-2 mb-6">
                    <label for="revision_notes" class="block text-sm font-semibold text-slate-700">Komentar Review /
                        Revisi</label>
                    <textarea id="revision_notes" name="revision_notes" rows="6"
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">{{ old('revision_notes') }}</textarea>
                    @error('revision_notes')
                        <span class="text-sm text-red-600 mt-1">{{ $message }}</span>
                    @enderror
                    <p class="text-xs text-slate-500 mt-1">Minta Revisi wajib memiliki komentar; Approve boleh tanpa
                        komentar. Foto/poster: sebutkan bagian seperti judul bagian atas atau logo kanan bawah.</p>
                </div>
                <div class="space-y-2 mb-6">
                    <label for="review_timestamp" class="block text-sm font-semibold text-slate-700">Timestamp Video
                        (opsional)</label>
                    <input id="review_timestamp" name="review_timestamp" type="text"
                        value="{{ old('review_timestamp') }}" placeholder="01:25 atau 00:01:25" maxlength="8"
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <p class="text-xs text-slate-500 mt-1">Timestamp sebagai rujukan komentar, bukan seek otomatis
                        player.</p>
                    @error('review_timestamp')
                        <span class="text-sm text-red-600 mt-1">{{ $message }}</span>
                    @enderror
                </div>
                @error('decision')
                    <span class="text-sm text-red-600 mb-4 block">{{ $message }}</span>
                @enderror
                <div class="flex items-center justify-end gap-3">
                    <button type="submit" name="decision" value="revise"
                        class="px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors">Minta
                        Revisi</button>
                    <button type="submit" name="decision" value="approve"
                        class="px-6 py-2 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-colors">Approve</button>
                </div>
            </form>
        </div>
    </section>
@elseif($content->section !== 'Marcom' && $content->status === App\ContentStatus::Revision)
    <section class="bg-white border border-gray-200 rounded-xl shadow-sm mt-6">
        <div class="px-6 py-4 border-b border-gray-200">
            <h2 class="text-lg font-bold text-slate-900">Menunggu Hasil Revisi</h2>
        </div>
        <div class="p-6">
            <p class="text-sm text-slate-600">Revisi sudah diminta. Komentar, timestamp, dan tombol keputusan tersedia
                kembali setelah Editor mengirim hasil revisi melalui Kirim untuk Review.</p>
        </div>
    </section>
@endif
