@extends('layouts.app')
@section('description', 'Review detail konten dan berikan keputusan.')
@section('content')
    <div class="flex justify-start mb-6">
        <a class="inline-flex items-center gap-2 px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors"
            href="{{ route('content-planning.review') }}">
            <x-icon name="back" /> Kembali
        </a>
    </div>

    <section class="bg-white border border-gray-200 rounded-xl shadow-sm">
        <div class="px-6 py-4 border-b border-gray-200 flex items-start justify-between">
            <div>
                <h2 class="text-xl font-bold text-slate-900">{{ $content->title }}</h2> <x-content-origin :content="$content" />
                <p class="text-sm text-slate-500 mt-1">Editor:
                    {{ $content->editor?->name ?? 'Belum ditugaskan' }}</p>
            </div>
            <x-status-badge :status="$content->status" />
        </div>
        <nav class="p-6 flex gap-3 border-b border-gray-200" aria-label="Tab detail konten">
            <a class="px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors"
                href="{{ route('content-planning.show', $content) }}">Informasi Konten</a>
            <a class="px-4 py-2 bg-blue-600 text-white rounded-lg font-semibold"
                href="{{ route('content-planning.review.show', $content) }}" aria-current="page">Review</a>
        </nav>

        {{-- Layout 2 kolom: video kiri, info kanan --}}
        <div class="grid grid-cols-1 lg:grid-cols-[1.7fr_minmax(250px,0.8fr)] gap-4 p-6">
            @include('content-planning.production-delivery')
            @include('content-planning.production-info')
        </div>

        {{-- Review history di bawah --}}
        <div class="px-6 pb-6">
            @include('content-planning.review-history')
        </div>
    </section>
    @include('content-planning.review-decision')
@endsection
