@extends('layouts.app')
@section('description', 'Kirim link hasil konten untuk direview Content Planner.')
@section('content')
<section class="panel form-panel">
    <div class="panel-head">
        <h2>{{ $title }}</h2>
        <a class="btn" href="{{ route('my-tasks.show', $content) }}">Batal</a>
    </div>
    <form method="POST" class="panel-body" action="{{ route('my-tasks.update', $content) }}">
        @csrf
        @method('PATCH')
        <div class="form-grid">
            <div class="field full-width">
                <label for="production_result_url">Link File Hasil Konten</label>
                <input id="production_result_url" type="url" name="production_result_url" value="{{ old('production_result_url', $content->production_result_url) }}" placeholder="https://drive.google.com/file/d/FILE_ID/view" required maxlength="4096">
                @error('production_result_url')<span class="field-error">{{ $message }}</span>@enderror
                <p class="field-hint">Tempel link file Google Drive yang dapat diakses Content Planner. Klik Kirim untuk Review: status otomatis menjadi For Review.</p>
            </div>

            @include('content-planning.review-history')
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Kirim untuk Review</button>
            <a class="btn" href="{{ route('my-tasks.show', $content) }}">Batal</a>
        </div>
    </form>
</section>
@endsection
