@extends('layouts.app')
@section('description', 'Kirim konten jadi yang sudah selesai diproduksi untuk dijadwalkan publikasi.')
@section('content')
    <section class="editor-form bg-white border border-gray-200 rounded-xl shadow-sm max-w-4xl mx-auto">
        <div class="form-header px-6 py-4 border-b border-gray-200 flex items-center justify-between">
            <h2 class="text-xl font-bold text-slate-900">{{ $title }}</h2>
            <a class="px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors"
                href="{{ route('task-force.index') }}">Batal</a>
        </div>
        <form method="POST" class="p-6" action="{{ route('task-force.store') }}">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="space-y-2 md:col-span-2">
                    <label for="title" class="block text-sm font-semibold text-slate-700">Tema Konten <span
                            class="text-red-500">*</span></label>
                    <input id="title" name="title" value="{{ old('title') }}" required maxlength="255"
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    @error('title')
                        <span class="text-sm text-red-600 mt-1 block">{{ $message }}</span>
                    @enderror
                </div>
                <div class="space-y-2">
                    <label for="asset_link" class="block text-sm font-semibold text-slate-700">Link Content/Asset <span
                            class="text-red-500">*</span></label>
                    <input id="asset_link" name="asset_link" type="url" value="{{ old('asset_link') }}"
                        placeholder="https://drive.google.com/..." required
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <p class="text-xs text-slate-500 mt-1">Link Google Drive atau URL platform penyimpanan lainnya.</p>
                    @error('asset_link')
                        <span class="text-sm text-red-600 mt-1 block">{{ $message }}</span>
                    @enderror
                </div>
                <div class="space-y-2">
                    <label for="campus_id" class="block text-sm font-semibold text-slate-700">Kampus <span
                            class="text-red-500">*</span></label>
                    <x-campus-select :campuses="$campuses"><select id="campus_id" name="campus_id" required
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Pilih kampus</option>
                        @foreach ($campuses as $campus)
                            <option value="{{ $campus->id }}" @selected(old('campus_id') == $campus->id)>{{ $campus->code }}</option>
                        @endforeach
                    </select></x-campus-select>
                    @error('campus_id')
                        <span class="text-sm text-red-600 mt-1 block">{{ $message }}</span>
                    @enderror
                </div>
                <div class="space-y-2">
                    <label class="block text-sm font-semibold text-slate-700">Bagian</label>
                    <input type="text" value="Task Force" disabled readonly
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-gray-50 text-slate-500">
                    <p class="text-xs text-slate-500 mt-1">Bagian otomatis diatur sebagai Task Force.</p>
                </div>
                <div class="space-y-2">
                    <label for="content_pillar_id" class="block text-sm font-semibold text-slate-700">Content Pillar (opsional)</label>
                    <select id="content_pillar_id" name="content_pillar_id"
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Tidak dipilih</option>
                        @foreach ($pillars as $pillar)
                            <option value="{{ $pillar->id }}" @selected(old('content_pillar_id') == $pillar->id)>{{ $pillar->name }}</option>
                        @endforeach
                    </select>
                    @error('content_pillar_id')
                        <span class="text-sm text-red-600 mt-1 block">{{ $message }}</span>
                    @enderror
                </div>
                <div class="space-y-2">
                    <label for="content_type_id" class="block text-sm font-semibold text-slate-700">Jenis Konten (opsional)</label>
                    <select id="content_type_id" name="content_type_id"
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Tidak dipilih</option>
                        @foreach ($types as $type)
                            <option value="{{ $type->id }}" @selected(old('content_type_id') == $type->id)>{{ $type->name }}</option>
                        @endforeach
                    </select>
                    @error('content_type_id')
                        <span class="text-sm text-red-600 mt-1 block">{{ $message }}</span>
                    @enderror
                </div>
                <div class="space-y-2">
                    <label class="block text-sm font-semibold text-slate-700">Platform (opsional)</label>
                    <div class="space-y-2">
                        @foreach ($platforms as $platform)
                            <label class="flex items-center gap-2" for="task-force-platform-{{ $platform->id }}">
                                <input id="task-force-platform-{{ $platform->id }}" type="checkbox" name="platforms[]"
                                    value="{{ $platform->id }}" @checked(is_array(old('platforms')) && in_array($platform->id, old('platforms')))
                                    class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-2 focus:ring-blue-500">
                                <span class="text-sm text-slate-700">{{ $platform->name }}</span>
                            </label>
                        @endforeach
                    </div>
                    <p class="text-xs text-slate-500 mt-1">Boleh dikosongkan. Admin Social Media dapat menentukan platform
                        saat menambahkan link publikasi.</p>
                    @error('platforms')
                        <span class="text-sm text-red-600 mt-1 block">{{ $message }}</span>
                    @enderror
                    @error('platforms.*')
                        <span class="text-sm text-red-600 mt-1 block">{{ $message }}</span>
                    @enderror
                </div>
                <div class="space-y-2">
                    <label for="publication_date" class="block text-sm font-semibold text-slate-700">Tanggal Publikasi <span
                            class="text-red-500">*</span></label>
                    <input id="publication_date" name="publication_date" type="date" value="{{ old('publication_date') }}" required
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    @error('publication_date')
                        <span class="text-sm text-red-600 mt-1 block">{{ $message }}</span>
                    @enderror
                </div>
                <div class="space-y-2 md:col-span-2">
                    <label for="task_force_notes" class="block text-sm font-semibold text-slate-700">Catatan (opsional)</label>
                    <textarea id="task_force_notes" name="task_force_notes" rows="4" maxlength="5000" placeholder="Catatan untuk publikasi konten"
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">{{ old('task_force_notes') }}</textarea>
                    @error('task_force_notes')
                        <span class="text-sm text-red-600 mt-1 block">{{ $message }}</span>
                    @enderror
                </div>
            </div>
            <div class="form-actions flex items-center justify-end gap-3 pt-6 border-t border-gray-200 mt-6">
                <a class="px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors"
                    href="{{ route('task-force.index') }}">Batal</a>
                <button type="submit"
                    class="px-6 py-2 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-colors">Kirim
                    Konten Jadi</button>
            </div>
        </form>
    </section>
@endsection
