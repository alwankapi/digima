@extends('layouts.app')
@section('description', 'Detail tugas produksi konten yang ditugaskan kepada Anda.')
@section('content')
<div class="page-actions">
    <a class="btn" href="{{ route('my-tasks.index') }}"><x-icon name="back"/> Kembali</a>
    @if(in_array($content->status, [App\ContentStatus::OnProgress, App\ContentStatus::Revision]))
    <a class="btn btn-primary" href="{{ route('my-tasks.edit', $content) }}">Edit Produksi</a>
    @endif
    <a class="btn" href="{{ route('my-tasks.brief-pdf', $content) }}"><x-icon name="content-planning"/> Unduh Brief PDF</a>
</div>

<section class="profile-grid">
    <article class="panel">
        <div class="panel-head">
            <div>
                <h2>{{ $content->title }}</h2>
                <p class="small">{{ $content->content_code }}</p>
            </div>
            <x-status-badge :status="$content->status"/>
        </div>
        <dl class="panel-body">
            <div class="data-row">
                <dt>Kampus & Bagian</dt>
                <dd>{{ $content->campus->code }} · {{ $content->section }}</dd>
            </div>
            <div class="data-row">
                <dt>Content Pillar & Jenis</dt>
                <dd>{{ $content->pillar->name }} · {{ $content->type->name }}</dd>
            </div>
            <div class="data-row">
                <dt>Platform</dt>
                <dd>{{ $content->platforms->pluck('name')->join(', ') }}</dd>
            </div>
            <div class="data-row">
                <dt>Deadline Produksi</dt>
                <dd>{{ $content->production_deadline->translatedFormat('d F Y') }}</dd>
            </div>
            <div class="data-row">
                <dt>Tanggal Syuting</dt>
                <dd>{{ $content->shooting_date?->translatedFormat('d F Y') ?? '—' }}</dd>
            </div>

        </dl>
    </article>

    <article class="panel">
        <div class="panel-head">
            <h2>Informasi Produksi</h2>
        </div>
        <div class="panel-body">
            <p><b>Content Planner:</b> <x-person :user="$content->planner"/></p>
            <p><b>Talent:</b> {{ $content->talent?->name ?? '—' }}</p>
            <p><b>Brief:</b><br>{{ $content->brief ?: 'Belum ada brief.' }}</p>

            @if($content->reference_links && count($content->reference_links) > 0)
            <p><b>Link Referensi:</b></p>
            <ul>
                @foreach($content->reference_links as $link)
                <li><a href="{{ $link }}" target="_blank" rel="noopener">{{ $link }}</a></li>
                @endforeach
            </ul>
            @endif

            @include('content-planning.production-delivery')
            @include('content-planning.review-history')
        </div>
    </article>
</section>

@if(in_array($content->status, [App\ContentStatus::OnProgress, App\ContentStatus::Revision]))
<section class="panel">
    <div class="panel-head">
        <h2>Kirim untuk Review</h2>
    </div>
    <div class="panel-body">
        @if(!$content->productionReady())
        <p class="alert alert-warning">Buka Edit Produksi, simpan Link File Hasil Produksi yang valid, lokasi hasil, dan konfirmasi unggahan. Link Asset harus berupa folder Google Drive yang valid dari Planner.</p>
        @else
        <p>Konten sudah siap direview? Klik tombol di bawah untuk mengirim ke Content Planner.</p>
        <form method="POST" action="{{ route('my-tasks.submit-review', $content) }}" id="submit-review-form">
            @csrf
            <button type="submit" class="btn btn-primary">Kirim untuk Review</button>
        </form>
        @endif
    </div>
</section>
@endif
@endsection

