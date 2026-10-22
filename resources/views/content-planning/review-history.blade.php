<div class="mt-6">
    <h3 class="text-lg font-bold text-slate-900 mb-4">Riwayat Review</h3>
    @forelse($content->reviewHistory as $review)
        <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-3">
            <p class="text-sm text-slate-900 mb-2">
                <strong
                    class="font-semibold">{{ $review->action === 'submitted_for_review' ? 'Dikirim untuk Review' : ($review->action === 'approved_content' ? 'Approve' : 'Minta Revisi') }}</strong>
                · {{ $review->actor?->name ?? 'Pengguna tidak tersedia' }} ·
                {{ $review->created_at->format('d/m/Y H:i') }}
            </p>
            @if ($review->properties['legacy'] ?? false)
                <p class="text-xs text-slate-500 mb-2">Catatan legacy milik Planner; waktu di atas adalah waktu arsip,
                    bukan waktu keputusan asli. Penulis dan waktu keputusan asli tidak tersedia pada data lama.</p>
            @endif
            @if ($historicalUrl = $review->properties['production_result_url'] ?? null)
                <p class="text-sm text-slate-900 mb-2 break-all"><strong class="font-semibold">File hasil saat
                        itu:</strong> {{ $historicalUrl }}</p>
                @if (\App\GoogleDriveFile::safeUrl($historicalUrl))
                    <a class="inline-flex items-center gap-2 px-3 py-1.5 bg-white border border-gray-300 rounded-lg text-sm font-medium text-slate-700 hover:bg-gray-50 transition-colors"
                        href="{{ $historicalUrl }}" target="_blank" rel="noopener noreferrer">Buka File Hasil
                        Sebelumnya</a>
                @endif
            @endif
            @if ($review->properties['timestamp'] ?? null)
                <p class="text-sm text-slate-900 mb-2"><strong class="font-semibold">Timestamp video:</strong>
                    {{ $review->properties['timestamp'] }}</p>
            @endif
            <p class="text-sm text-slate-600 whitespace-pre-wrap break-words">
                {{ $review->properties['comment'] ?? 'Tidak ada komentar tersimpan untuk keputusan ini.' }}</p>
        </div>
    @empty
        <p class="text-sm text-slate-500">Belum ada riwayat review.</p>
    @endforelse
    @if (
        $content->revision_notes &&
            !$content->reviewHistory->contains(fn($review) => ($review->properties['comment'] ?? null) === $content->revision_notes))
        <p class="text-sm text-slate-600 whitespace-pre-wrap mt-4"><strong class="font-semibold">Catatan Revisi
                Sebelumnya (data lama):</strong><br>{{ $content->revision_notes }}</p>
    @endif
</div>
