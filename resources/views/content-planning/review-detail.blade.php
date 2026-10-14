@extends('layouts.app')
@section('description', 'Review detail konten dan berikan keputusan.')
@section('content')
<div class="page-actions">
    <a class="btn" href="{{ route('content-planning.review') }}">← Kembali</a>
</div>

<section class="panel"><div class="panel-head"><div><h2>{{ $content->title }}</h2><p>{{ $content->content_code }} · Editor: {{ $content->editor?->name ?? "Belum ditugaskan" }}</p></div><span class="badge primary">{{ $content->status->label() }}</span></div><nav class="panel-body page-actions" aria-label="Tab detail konten"><a class="btn" href="{{ route("content-planning.show", $content) }}">Informasi Konten</a><a class="btn btn-primary" href="{{ route("content-planning.review.show", $content) }}" aria-current="page">Review</a></nav><div class="panel-body">@include("content-planning.production-delivery") @include("content-planning.review-history")</div></section>
@if($content->status === App\ContentStatus::ForReview)
<section class="panel">
    <div class="panel-head">
        <h2>Keputusan Review</h2>
    </div>
    <div class="panel-body">
        <form method="POST" action="{{ route('content-planning.review.decision', $content) }}" id="reviewForm">
            @csrf
            <div class="form-grid">
                <div class="field full-width">
                    <label>Komentar Review / Revisi</label>
                    <textarea name="revision_notes" rows="6">{{ old('revision_notes') }}</textarea>
                    @error('revision_notes')
                    <span class="field-error">{{ $message }}</span>
                    @enderror
                    <p class="field-hint">Minta Revisi wajib memiliki komentar; Approve boleh tanpa komentar. Foto/poster: sebutkan bagian seperti judul bagian atas atau logo kanan bawah.</p>
                </div>
            </div>

            <div class="field">
                <label for="review_timestamp">Timestamp Video (opsional)</label>
                <input id="review_timestamp" name="review_timestamp" type="text" value="{{ old('review_timestamp') }}" placeholder="01:25 atau 00:01:25" maxlength="8">
                <p class="field-hint">Timestamp sebagai rujukan komentar, bukan seek otomatis player.</p>
                @error('review_timestamp')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            @error('decision')<span class="field-error">{{ $message }}</span>@enderror
            <div class="form-actions">
                <button type="submit" name="decision" value="revise" class="btn">Minta Revisi</button><button type="submit" name="decision" value="approve" class="btn btn-primary">Approve</button>
                <a class="btn" href="{{ route('content-planning.review') }}">Batal</a>
            </div>
        </form>
    </div>
</section>


@endif
@endsection
