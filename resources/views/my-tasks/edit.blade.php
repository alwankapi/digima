@extends('layouts.app')
@section('description', 'Edit data produksi konten yang ditugaskan kepada Anda.')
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
                @include('content-planning.production-delivery')
                <p class="field-hint">Unggah video/foto/poster melalui Google Drive ke subfolder yang disepakati. Link Asset Planner tidak diubah. Isi lokasi hasil dan catatan, simpan hasil, lalu kirim untuk review dari detail tugas.</p>
                <label for="production_location">Lokasi Hasil dalam Folder</label>
                <input id="production_location" type="text" name="production_location" maxlength="500" value="{{ old('production_location', $content->production_location) }}" placeholder="Hasil Produksi/video-final.mp4">
                @error('production_location')<span class="field-error">{{ $message }}</span>@enderror
                <input type="hidden" name="production_uploaded" value="0">
                <label for="production_uploaded"><input id="production_uploaded" type="checkbox" style="width:auto;height:auto;margin-right:8px" name="production_uploaded" value="1" @checked(old('production_uploaded', $content->production_uploaded))> Saya mengonfirmasi hasil produksi sudah diunggah ke lokasi tersebut di Google Drive.</label>
                @error('production_uploaded')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="field">
                <label>Tanggal Syuting</label>
                <input type="date" name="shooting_date" value="{{ old('shooting_date', $content->shooting_date?->format('Y-m-d')) }}">
                @error('shooting_date')
                <span class="field-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="field full-width">
                <label>Catatan Produksi</label>
                <textarea name="production_notes" rows="6">{{ old('production_notes', $content->production_notes) }}</textarea>
                @error('production_notes')
                <span class="field-error">{{ $message }}</span>
                @enderror
            </div>

            @include('content-planning.review-history')
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Simpan Hasil</button>
            <a class="btn" href="{{ route('my-tasks.show', $content) }}">Batal</a>
        </div>
    </form>
</section>
@endsection
