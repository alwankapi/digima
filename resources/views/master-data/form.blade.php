@extends('layouts.app')
@section('description', 'Lengkapi data referensi yang diperlukan agar dapat dipakai pada modul konten.')
@section('content')
<section class="panel form-panel">
    <div class="panel-head">
        <h2>{{ $title }}</h2>
        <a class="btn" href="{{ route('master-data.index', ['category' => $category]) }}">Batal</a>
    </div>
    <form class="panel-body" method="POST" action="{{ $record->exists ? route('master-data.update', [$category, $record]) : route('master-data.store', $category) }}">
        @csrf
        @if($record->exists)
            @method('PATCH')
        @endif
        <div class="form-grid single">
            <div class="field">
                <label for="name">Nama {{ $definition['singular'] }}</label>
                <input id="name" name="name" value="{{ old('name', $record->name) }}" required aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}">
                @error('name')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>
            @if($category === 'talents')
                <div class="field">
                    <label for="campus_id">Kampus</label>
                    <select id="campus_id" name="campus_id" required>
                        <option value="">Pilih kampus</option>
                        @foreach($campuses as $campus)
                            <option value="{{ $campus->id }}" @selected((string) old('campus_id', $record->campus_id) === (string) $campus->id)>{{ $campus->code }} — {{ $campus->name }}</option>
                        @endforeach
                    </select>
                    @error('campus_id')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>
            @endif
        </div>
        <div class="actions">
            <a class="btn" href="{{ route('master-data.index', ['category' => $category]) }}">Batal</a>
            <button class="btn btn-primary">{{ $record->exists ? 'Simpan Perubahan' : 'Simpan' }}</button>
        </div>
    </form>
</section>
@endsection
