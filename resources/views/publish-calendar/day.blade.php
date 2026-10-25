@extends('layouts.app')
@section('description', 'Daftar konten pada tanggal publikasi yang dipilih.')
@section('content')
    <section class="bg-white border border-gray-200 rounded-xl shadow-sm">
        <div class="px-6 py-4 border-b border-gray-200 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold text-slate-900">{{ $selectedDate->locale('id')->translatedFormat('l, d F Y') }}</h2>
                <p class="text-sm text-slate-500">{{ $contents->count() }} konten sesuai akses dan filter aktif.</p>
            </div>
            <a href="{{ route('publish-calendar.index', array_merge(request()->only(['search', 'campus', 'campus_id', 'status', 'section']), ['year' => $date->year, 'month' => $date->month])) }}"
                class="inline-flex items-center gap-2 px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50">
                <x-icon name="back" /> Kembali ke Kalender
            </a>
        </div>
        <div class="p-6">
            @if ($contents->isEmpty())
                <p class="py-12 text-center text-slate-500" role="status">Tidak ada konten hari ini.</p>
            @else
                <ul class="space-y-3">
                    @foreach ($contents as $content)
                        <li>@include('publish-calendar.event', ['content' => $content])</li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>
@endsection
