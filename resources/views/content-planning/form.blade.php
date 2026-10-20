@extends('layouts.app')
@section('description', 'Lengkapi perencanaan konten menggunakan data master DIGIMA.')
@section('content')
<section class="panel form-panel">
<div class="panel-head">
<h2>{{ $title }}</h2>
<a class="btn" href="{{ $content->exists ? route('content-planning.show', $content) : route('content-planning.index') }}">Batal</a>
</div>
<form method="POST" class="panel-body" action="{{ $content->exists ? route('content-planning.update', $content) : route('content-planning.store') }}">
@csrf
@if($content->exists)
@method('PATCH')
@endif
<div class="form-grid">
<div class="field">
<label>Tema Konten</label>
<input name="title" value="{{ old('title', $content->title) }}" required>
@error('title')<span class="field-error">{{ $message }}</span>@enderror
</div>
<div class="field">
<label>Kampus</label>
<select name="campus_id" required>
<option value="">Pilih kampus</option>
@foreach($campuses as $campus)
<option value="{{ $campus->id }}" @selected(old('campus_id', $content->campus_id) == $campus->id)>{{ $campus->code }}</option>
@endforeach
</select>
</div>
<div class="field">
<label>Bagian</label>
<select name="section">
@foreach(['DIGIMA','Task Force','Marcom'] as $section)
<option @selected(old('section', $content->section) === $section)>{{ $section }}</option>
@endforeach
</select>
</div>
<div class="field">
<label>Content Pillar</label>
<select name="content_pillar_id" required>
<option value="">Pilih Content Pillar</option>
@foreach($pillars as $pillar)
<option value="{{ $pillar->id }}" @selected(old('content_pillar_id', $content->content_pillar_id) == $pillar->id)>{{ $pillar->name }}</option>
@endforeach
</select>
</div>
<div class="field">
<label>Jenis Konten</label>
<select name="content_type_id" required>
<option value="">Pilih Jenis Konten</option>
@foreach($types as $type)
<option value="{{ $type->id }}" @selected(old('content_type_id', $content->content_type_id) == $type->id)>{{ $type->name }}</option>
@endforeach
</select>
</div>
<div class="field">
<label>Talent (opsional)</label>
<select name="talent_id">
<option value="">Tanpa Talent</option>
@foreach($talents as $talent)
<option value="{{ $talent->id }}" @selected(old('talent_id', $content->talent_id) == $talent->id)>{{ $talent->name }} — {{ $talent->campus->code }}</option>
@endforeach
</select>
</div>
@if(!$content->exists || ($content->section === 'DIGIMA' && in_array($content->status, [\App\ContentStatus::Filmed, \App\ContentStatus::OnProgress], true)))
<div class="field" id="editorField">
<label>Tugaskan Editor (opsional)</label>
<select name="editor_id" id="editorSelect">
<option value="">Belum ditugaskan</option>
@foreach($editors as $editor)
<option value="{{ $editor->id }}" @selected(old('editor_id', $content->editor_id) == $editor->id) @disabled(!$content->exists && $editor->status?->value === 'working')>
{{ $editor->name }} — {{ $editor->status?->label() ?? 'N/A' }}
</option>
@endforeach
</select>
@error('editor_id')<span class="field-error">{{ $message }}</span>@enderror
<small>Konten akan otomatis berstatus On Progress jika Editor dipilih. Hanya editor dengan status Idle yang dapat dipilih.</small>
</div>
@endif
<div class="field">
<label>Tanggal Draft</label>
<input type="date" name="draft_date" value="{{ old('draft_date', $content->draft_date?->format('Y-m-d')) }}" required>
</div>
<div class="field">
<label>Deadline Produksi</label>
<input type="date" name="production_deadline" value="{{ old('production_deadline', $content->production_deadline?->format('Y-m-d')) }}" required>
</div>
<div class="field">
<label>Tanggal Publikasi</label>
<input type="date" name="publication_date" value="{{ old('publication_date', $content->publication_date?->format('Y-m-d')) }}">
</div>
@if($content->status === \App\ContentStatus::ToDo)
<div class="field">
<input type="hidden" name="is_priority" value="0">
<label class="form-check" for="is_priority">
<input id="is_priority" type="checkbox" name="is_priority" value="1" aria-describedby="priority-help" @checked(old('is_priority', $content->is_priority))>
<span>Priority syuting</span>
<small id="priority-help" class="check-help">Hanya berlaku ketika status masih To Do.</small>
</label>
</div>
@endif
<div class="field full">
<label>Platform</label>
<div class="checkbox-grid">
@foreach($platforms as $platform)
<label class="form-check" for="planning-platform-{{ $platform->id }}"><input id="planning-platform-{{ $platform->id }}" type="checkbox" name="platforms[]" value="{{ $platform->id }}" @checked(in_array($platform->id, old('platforms', $content->platforms->modelKeys())))><span>{{ $platform->name }}</span></label>
@endforeach
</div>
@error('platforms')<span class="field-error">{{ $message }}</span>@enderror
</div>
<div class="field full">
<label>Brief</label>
<textarea name="brief" rows="4">{{ old('brief', $content->brief) }}</textarea>
</div>
<div class="field full">
<label>Link Reference (satu link per baris)</label>
<textarea name="reference_links" rows="3">{{ old('reference_links', implode("\n", $content->reference_links ?? [])) }}</textarea>
</div>
<div class="field full">
<label>Link Asset</label>
<input type="url" name="asset_link" value="{{ old('asset_link', $content->asset_link) }}">
</div>
<div class="field full">
<label>Catatan Produksi</label>
<textarea name="production_notes" rows="3">{{ old('production_notes', $content->production_notes) }}</textarea>
</div>
</div>
<div class="actions">
<a class="btn" href="{{ route('content-planning.index') }}">Batal</a>
<button class="btn btn-primary">{{ $content->exists ? 'Simpan Perubahan' : 'Simpan Konten' }}</button>
</div>
</form>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const sectionSelect = document.querySelector('select[name="section"]');
    const editorField = document.getElementById('editorField');
    const editorSelect = document.getElementById('editorSelect');
    function toggleMarcomFields() {
        const marcom = sectionSelect.value === 'Marcom';
        if (editorField) {
            editorField.hidden = marcom;
            editorSelect.disabled = marcom;
            if (marcom) editorSelect.value = '';
        }
        document.querySelector('[name="asset_link"]').required = marcom;
        ['brief', 'reference_links', 'production_notes', 'talent_id'].forEach(function(name) {
            const input = document.querySelector('[name="' + name + '"]');
            input.closest('.field').hidden = marcom;
            input.disabled = marcom;
        });
        ['draft_date', 'production_deadline'].forEach(function(name) {
            const input = document.querySelector('[name="' + name + '"]');
            input.required = !marcom;
            input.closest('.field').hidden = marcom;
        });
    }
    sectionSelect.addEventListener('change', toggleMarcomFields);
    toggleMarcomFields();
});
</script>
@endsection
