<div class="field full-width">
    <h3>Riwayat Review</h3>
    @forelse($content->reviewHistory as $review)
        <div class="alert" style="margin-bottom:12px">
            <p><b>{{ $review->action === 'submitted_for_review' ? 'Dikirim untuk Review' : ($review->action === 'approved_content' ? 'Approve' : 'Minta Revisi') }}</b> · {{ $review->actor?->name ?? 'Pengguna tidak tersedia' }} · {{ $review->created_at->format('d/m/Y H:i') }}</p>
            @if($review->properties['legacy'] ?? false)<p class="field-hint">Catatan legacy milik Planner; waktu di atas adalah waktu arsip, bukan waktu keputusan asli. Penulis dan waktu keputusan asli tidak tersedia pada data lama.</p>@endif
            @if($historicalUrl = $review->properties['production_result_url'] ?? null)
                <p style="overflow-wrap:anywhere"><b>File hasil saat itu:</b> {{ $historicalUrl }}</p>
                @if(\App\GoogleDriveFile::safeUrl($historicalUrl))
                    <a class="btn" href="{{ $historicalUrl }}" target="_blank" rel="noopener noreferrer">Buka File Hasil Sebelumnya</a>
                @endif
            @endif
            @if($review->properties['timestamp'] ?? null)
                <p><b>Timestamp video:</b> {{ $review->properties['timestamp'] }}</p>
            @endif
            <p style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $review->properties['comment'] ?? 'Tidak ada komentar tersimpan untuk keputusan ini.' }}</p>
        </div>
    @empty
        <p class="field-hint">Belum ada riwayat review.</p>
    @endforelse
    @if($content->revision_notes && ! $content->reviewHistory->contains(fn ($review) => ($review->properties['comment'] ?? null) === $content->revision_notes))
        <p style="white-space:pre-wrap"><b>Catatan Revisi Sebelumnya (data lama):</b><br>{{ $content->revision_notes }}</p>
    @endif
</div>
