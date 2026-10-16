@if($content->section !== 'Marcom' && $content->status === App\ContentStatus::ForReview)
<section class="panel" id="review-decision">
    <div class="panel-head"><h2>Keputusan Review</h2></div>
    <div class="panel-body">
        <form method="POST" action="{{ route('content-planning.review.decision', $content) }}" id="reviewForm">
            @csrf
            <div class="field">
                <label for="revision_notes">Komentar Review / Revisi</label>
                <textarea id="revision_notes" name="revision_notes" rows="6">{{ old('revision_notes') }}</textarea>
                @error('revision_notes')<span class="field-error">{{ $message }}</span>@enderror
                <p class="field-hint">Minta Revisi wajib memiliki komentar; Approve boleh tanpa komentar. Foto/poster: sebutkan bagian seperti judul bagian atas atau logo kanan bawah.</p>
            </div>
            <div class="field">
                <label for="review_timestamp">Timestamp Video (opsional)</label>
                <input id="review_timestamp" name="review_timestamp" type="text" value="{{ old('review_timestamp') }}" placeholder="01:25 atau 00:01:25" maxlength="8">
                <p class="field-hint">Timestamp sebagai rujukan komentar, bukan seek otomatis player.</p>
                @error('review_timestamp')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            @error('decision')<span class="field-error">{{ $message }}</span>@enderror
            <div class="form-actions">
                <button type="submit" name="decision" value="revise" class="btn">Minta Revisi</button>
                <button type="submit" name="decision" value="approve" class="btn btn-primary">Approve</button>
            </div>
        </form>
    </div>
</section>
@elseif($content->section !== 'Marcom' && $content->status === App\ContentStatus::Revision)
<section class="panel">
    <div class="panel-head"><h2>Menunggu Hasil Revisi</h2></div>
    <div class="panel-body">
        <p>Revisi sudah diminta. Komentar, timestamp, dan tombol keputusan tersedia kembali setelah Editor mengirim hasil revisi melalui Kirim untuk Review.</p>
    </div>
</section>
@endif
