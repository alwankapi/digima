@extends('layouts.app')
@section('description', 'Review detail konten dan berikan keputusan.')
@section('content')
<div class="page-actions">
    <a class="btn" href="{{ route('content-planning.review') }}">← Kembali</a>
</div>

<section class="panel"><div class="panel-head"><div><h2>{{ $content->title }}</h2><p>{{ $content->content_code }} · Editor: {{ $content->editor?->name ?? "Belum ditugaskan" }}</p></div><span class="badge primary">{{ $content->status->label() }}</span></div><nav class="panel-body page-actions" aria-label="Tab detail konten"><a class="btn" href="{{ route("content-planning.show", $content) }}">Informasi Konten</a><a class="btn btn-primary" href="{{ route("content-planning.review.show", $content) }}" aria-current="page">Review</a></nav><div class="panel-body">@include("content-planning.production-delivery") @include("content-planning.review-history")</div></section>
@include('content-planning.review-decision')
@endsection
