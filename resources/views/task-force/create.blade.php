@extends('layouts.app')
@section('description', 'Kirim konten jadi yang sudah selesai diproduksi untuk dijadwalkan publikasi.')
@section('content')
<section class="panel form-panel">
<div class="panel-head">
<h2>{{ $title }}</h2>
<a class="btn" href="{{ route('task-force.index') }}">Batal</a>
</div>
<form method="POST" class="panel-body" action="{{ route('task-force.store') }}">
@csrf
<div class="form-grid">
<div class="field">
<label>Tema Konten <span class="required">*</span></label>
<input name="title" value="{{ old('title') }}" required maxlength="255">
@error('title')<span class="field-error">{{ $message }}</span>@enderror
</div>
<div class="field">
<label>Link Content/Asset <span class="required">*</span></label>
<input name="asset_link" type="url" value="{{ old('asset_link') }}" placeholder="https://drive.google.com/..." required>
<p class="field-help">Link Google Drive atau URL platform penyimpanan lainnya.</p>
@error('asset_link')<span class="field-error">{{ $message }}</span>@enderror
</div>
<div class="field">
<label>Kampus <span class="required">*</span></label>
<select name="campus_id" required>
<option value="">Pilih kampus</option>
@foreach($campuses as $campus)
<option value="{{ $campus->id }}" @selected(old('campus_id') == $campus->id)>{{ $campus->code }}</option>
@endforeach
</select>
@error('campus_id')<span class="field-error">{{ $message }}</span>@enderror
</div>
<div class="field">
<label>Bagian</label>
<input type="text" value="Task Force" disabled readonly>
<p class="field-help">Bagian otomatis diatur sebagai Task Force.</p>
</div>
<div class="field">
<label>Content Pillar (opsional)</label>
<select name="content_pillar_id">
<option value="">Tidak dipilih</option>
@foreach($pillars as $pillar)
<option value="{{ $pillar->id }}" @selected(old('content_pillar_id') == $pillar->id)>{{ $pillar->name }}</option>
@endforeach
</select>
@error('content_pillar_id')<span class="field-error">{{ $message }}</span>@enderror
</div>
<div class="field">
<label>Jenis Konten (opsional)</label>
<select name="content_type_id">
<option value="">Tidak dipilih</option>
@foreach($types as $type)
<option value="{{ $type->id }}" @selected(old('content_type_id') == $type->id)>{{ $type->name }}</option>
@endforeach
</select>
@error('content_type_id')<span class="field-error">{{ $message }}</span>@enderror
</div>
<div class="field">
<label>Platform (opsional)</label>
<div class="checkbox-list">
@foreach($platforms as $platform)
<label class="form-check" for="task-force-platform-{{ $platform->id }}">
<input id="task-force-platform-{{ $platform->id }}" type="checkbox" name="platforms[]" value="{{ $platform->id }}" @checked(is_array(old('platforms')) && in_array($platform->id, old('platforms')))>
<span>{{ $platform->name }}</span>
</label>
@endforeach
</div>
<p class="field-help">Boleh dikosongkan. Admin Social Media dapat menentukan platform saat menambahkan link publikasi.</p>
@error('platforms')<span class="field-error">{{ $message }}</span>@enderror
@error('platforms.*')<span class="field-error">{{ $message }}</span>@enderror
</div>
<div class="field">
<label>Tanggal Publikasi <span class="required">*</span></label>
<input name="publication_date" type="date" value="{{ old('publication_date') }}" required>
@error('publication_date')<span class="field-error">{{ $message }}</span>@enderror
</div>
<div class="field" style="grid-column: span 2;">
<label>Catatan (opsional)</label>
<textarea name="task_force_notes" rows="4" maxlength="5000" placeholder="Catatan untuk publikasi konten">{{ old('task_force_notes') }}</textarea>
@error('task_force_notes')<span class="field-error">{{ $message }}</span>@enderror
</div>
</div>
<div class="form-actions">
<button type="submit" class="btn btn-primary">Kirim Konten Jadi</button>
<a class="btn" href="{{ route('task-force.index') }}">Batal</a>
</div>
</form>
</section>
@endsection
