@extends('layouts.app')
@section('description', 'Lengkapi data referensi yang diperlukan agar dapat dipakai pada modul konten.')
@section('content')
<section class="editor-form bg-white border border-gray-200 rounded-xl shadow-sm max-w-2xl mx-auto">
<div class="form-header px-6 py-4 border-b border-gray-200 flex items-center justify-between">
<h2 class="text-xl font-bold text-slate-900">{{ $title }}</h2>
<a class="px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors" href="{{ route('master-data.index', ['category' => $category]) }}">Batal</a>
</div>
<form class="p-6" method="POST" action="{{ $record->exists ? route('master-data.update', [$category, $record]) : route('master-data.store', $category) }}">
@csrf
@if($record->exists)
@method('PATCH')
@endif
<div class="space-y-4">
<div class="space-y-2">
<label for="name" class="block text-sm font-semibold text-slate-700">Nama {{ $definition['singular'] }}</label>
<input id="name" name="name" value="{{ old('name', $record->name) }}" required aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 {{ $errors->has('name') ? 'border-red-500' : '' }}">
@error('name')
<span class="text-sm text-red-600">{{ $message }}</span>
@enderror
</div>
@if($category === 'talents')
<div class="space-y-2">
<label for="campus_id" class="block text-sm font-semibold text-slate-700">Kampus</label>
<x-campus-select :campuses="$campuses"><select id="campus_id" name="campus_id" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 {{ $errors->has('campus_id') ? 'border-red-500' : '' }}">
<option value="">Pilih kampus</option>
@foreach($campuses as $campus)
<option value="{{ $campus->id }}" @selected((string) old('campus_id', $record->campus_id) === (string) $campus->id)>{{ $campus->code }} — {{ $campus->name }}</option>
@endforeach
</select></x-campus-select>
@error('campus_id')
<span class="text-sm text-red-600">{{ $message }}</span>
@enderror
</div>
@endif
</div>
<div class="form-actions flex gap-3 mt-6">
<a class="px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors" href="{{ route('master-data.index', ['category' => $category]) }}">Batal</a>
<button class="px-4 py-2 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-colors">{{ $record->exists ? 'Simpan Perubahan' : 'Simpan' }}</button>
</div>
</form>
</section>
@endsection
