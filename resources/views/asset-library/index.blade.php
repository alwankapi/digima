@extends('layouts.app')
@section('description', 'Akses kumpulan asset kampus untuk kebutuhan produksi konten DIGIMA.')
@section('content')
    @php
        $folders = [
            'UBSI' => 'https://drive.google.com/drive/folders/1xVzXdmztoOdgp4hnYplFgozR1X_8sbqF?usp=sharing',
            'UNM' => 'https://drive.google.com/drive/folders/1IQYz8AABf4v3xEoE-mXkjNtWGhIoXJr9?usp=sharing',
            'CU' => 'https://drive.google.com/drive/folders/1Cr7Dt1fNqRuoi3LWUAyqd656qvGoo4M-?usp=sharing',
        ];
    @endphp

    <section class="bg-white border border-gray-200 rounded-xl shadow-sm" aria-labelledby="asset-folders-title">
        <div class="px-6 py-4 border-b border-gray-200 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 id="asset-folders-title" class="text-lg font-bold text-slate-900">Folder Asset Kampus</h2>
                <p class="text-sm text-slate-500 mt-1">Pilih folder untuk membuka asset di Google Drive.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 p-4 sm:p-6">
            @foreach ($folders as $campus => $url)
                <a href="{{ $url }}"
                    class="group flex flex-col gap-5 rounded-2xl p-4 sm:p-5 hover:bg-blue-50/50 transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-blue-600"
                    aria-label="Buka folder asset {{ $campus }} di Google Drive">
                    <div class="relative isolate h-60 w-full max-w-80 self-center perspective-[900px]">
                        <div aria-hidden="true" class="absolute inset-x-1 bottom-3 top-12 rounded-2xl bg-blue-200 shadow-sm">
                            <span class="absolute -top-5 left-0 h-8 w-28 rounded-t-xl bg-blue-200"></span>
                        </div>
                        <div aria-hidden="true"
                            class="absolute inset-x-6 bottom-8 top-10 -rotate-6 rounded-xl border border-slate-200 bg-slate-50 shadow-sm transition-transform duration-300 motion-safe:group-hover:-translate-y-4 motion-safe:group-hover:-rotate-9 motion-safe:group-focus-visible:-translate-y-4 motion-reduce:transition-none">
                        </div>
                        <div aria-hidden="true"
                            class="absolute inset-x-5 bottom-7 top-12 rotate-3 rounded-xl border border-blue-100 bg-white p-5 shadow-sm transition-transform duration-300 motion-safe:group-hover:-translate-y-7 motion-safe:group-hover:rotate-6 motion-safe:group-focus-visible:-translate-y-7 motion-reduce:transition-none">
                            <span class="block h-2 w-16 rounded-full bg-blue-100"></span>
                            <span class="mt-3 block h-1.5 w-3/4 rounded-full bg-slate-100"></span>
                            <span class="mt-2 block h-1.5 w-1/2 rounded-full bg-slate-100"></span>
                        </div>
                        <div class="absolute inset-x-0 bottom-2 top-20 flex origin-bottom flex-col justify-between rounded-2xl border border-blue-400/40 bg-linear-to-br from-blue-400 via-blue-500 to-blue-600 p-5 shadow-lg shadow-blue-900/10 transition-transform duration-300 motion-safe:group-hover:rotate-x-[-12deg] motion-safe:group-focus-visible:rotate-x-[-12deg] motion-reduce:transition-none">
                            <div class="flex items-start justify-between gap-3">
                                <span class="flex h-16 w-16 items-center justify-center rounded-xl border border-white/70 bg-white p-2 shadow-sm">
                                    <img src="{{ asset('images/campuses/' . strtolower($campus) . '.png') }}"
                                        alt="Logo {{ $campus }}" width="48" height="48"
                                        class="h-12 w-12 object-contain">
                                </span>
                                <x-icon name="asset-library" class="h-5 w-5 text-white/80" />
                            </div>
                            <div aria-hidden="true" class="flex items-center justify-between gap-3 text-white">
                                <span class="text-sm font-bold tracking-wide">{{ $campus }}</span>
                                <span class="text-[10px] font-semibold uppercase tracking-widest text-blue-100">Asset Library</span>
                            </div>
                        </div>
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">{{ $campus }}</h3>
                        <p class="text-sm text-slate-500 mt-1">Kumpulan asset {{ $campus }}</p>
                    </div>
                    
                </a>
            @endforeach
        </div>
    </section>
@endsection
