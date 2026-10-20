@extends('layouts.app')
@section('description', 'Detail perencanaan dan progres produksi konten.')
@section('content')
<div class="page-actions">
@if($content->section === 'DIGIMA' && $content->status === \App\ContentStatus::ToDo)
<form method="POST" action="{{ route('content-planning.filmed', $content) }}">@csrf<button class="btn btn-primary"><x-icon name="camera"/> Tandai Sudah Syuting</button></form>
@endif
@if($content->status !== \App\ContentStatus::Canceled)
<form method="POST" action="{{ route('content-planning.cancel', $content) }}" onsubmit="return confirm('Batalkan konten ini?')">@csrf<button class="btn"><x-icon name="canceled"/> Batalkan Konten</button></form>
@endif
</div>
<div class="page-actions"><a class="btn" href="{{ route('content-planning.index') }}"><x-icon name="back"/> Kembali</a><a class="btn btn-primary" href="{{ route('content-planning.edit', $content) }}"><x-icon name="edit"/> Edit Konten</a><a class="btn" href="{{ route('content-planning.brief-pdf', $content) }}"><x-icon name="content-planning"/> Unduh Brief PDF</a>@if(in_array($content->status, [App\ContentStatus::Done, App\ContentStatus::Scheduled, App\ContentStatus::Uploaded]))<button type="button" class="btn" onclick="document.getElementById('rescheduleDialog').showModal()"><x-icon name="publish-calendar"/> Ubah Tanggal</button>@endif</div><section class="profile-grid"><article class="panel"><div class="panel-head"><div><div class="content-title-stack"><x-priority-badge :content="$content"/><h2>{{ $content->title }}</h2></div><p class="small">{{ $content->content_code }}</p></div><x-status-badge :status="$content->status"/></div><dl class="panel-body"><div class="data-row"><dt>Kampus & Bagian</dt><dd>{{ $content->campus->code }} · {{ $content->section }}</dd></div><div class="data-row"><dt>Content Pillar & Jenis</dt><dd>{{ $content->pillar->name }} · {{ $content->type->name }}</dd></div><div class="data-row"><dt>Platform</dt><dd>{{ $content->platforms->pluck('name')->join(', ') }}</dd></div><div class="data-row"><dt>Deadline Produksi</dt><dd>{{ $content->production_deadline->translatedFormat('d F Y') }}</dd></div></dl></article><article class="panel"><div class="panel-head"><h2>Produksi</h2></div><div class="panel-body"><p><b>Talent:</b> {{ $content->talent?->name ?? '—' }}</p><p><b>Editor:</b> <x-person :user="$content->editor"/></p><p class="small muted">@if($content->section === 'Marcom')Marcom tidak menggunakan assignment Editor.@elseif($content->editor)Editor ID {{ $content->editor_id }} · {{ $content->editor->email }}. Konten tersedia di Tugas Saya milik Editor tersebut.@elseKonten belum menjadi tugas Editor. Pilih Editor saat membuat konten, atau assign pada status Filmed/On Progress.@endif</p>@if($content->section !== 'Marcom' && in_array($content->status, [\App\ContentStatus::Filmed, \App\ContentStatus::OnProgress]))<form method="POST" action="{{ route('content-planning.assign', $content) }}" style="margin-top: 1rem;">@csrf<label for="editor_id"><b>{{ $content->editor_id ? 'Reassign' : 'Assign' }} Editor:</b></label><div style="display: flex; gap: 0.5rem; margin-top: 0.5rem;"><select name="editor_id" id="editor_id" required style="flex: 1;">@foreach($editors as $editor)<option value="{{ $editor->id }}" @selected($editor->id === $content->editor_id)>{{ $editor->name }}</option>@endforeach</select><button type="submit" class="btn btn-primary">{{ $content->editor_id ? 'Reassign' : 'Assign' }}</button></div>@if($content->status === \App\ContentStatus::Filmed)<p class="small" style="margin-top: 0.5rem; color: #666;">Status akan berubah menjadi On Progress saat Editor pertama kali di-assign.</p>@endif</form>@endif<p style="margin-top: 1rem;"><b>Brief:</b><br>{{ $content->brief ?: 'Belum ada brief.' }}</p></div></article></section>

@if($content->section !== 'Marcom')
<section class="panel">
    <nav class="panel-body page-actions" aria-label="Tab detail konten">
        <a class="btn btn-primary" href="{{ route('content-planning.show', $content) }}" aria-current="page">Informasi Konten</a>
        @if(in_array($content->status, [App\ContentStatus::ForReview, App\ContentStatus::Revision]))
        <a class="btn" href="{{ route('content-planning.review.show', $content) }}">Review</a>
        @endif
    </nav>
    <div class="panel-body">@include('content-planning.production-delivery') @include('content-planning.review-history')</div>
</section>
@endif
@include('content-planning.review-decision')
<dialog id="rescheduleDialog" style="border-radius:8px;border:1px solid #cbd5e1;padding:0;max-width:400px">
<div style="padding:20px;border-bottom:1px solid #e2e8f0">
<h2 style="margin:0;font-size:1.25rem">Ubah Tanggal Publikasi</h2>
</div>
<form method="POST" action="{{ route('publish-calendar.reschedule', $content) }}" style="padding:20px">
@csrf
<div class="field">
<label>Tanggal Publikasi Baru</label>
<input type="date" name="publication_date" value="{{ $content->publication_date?->format('Y-m-d') }}" required>
</div>
<div class="actions" style="margin-top:20px">
<button type="button" class="btn" onclick="document.getElementById('rescheduleDialog').close()">Batal</button>
<button type="submit" class="btn btn-primary">Simpan</button>
</div>
</form>
</dialog>
@endsection
