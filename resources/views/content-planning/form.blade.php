@extends('layouts.app')
@section('description', 'Lengkapi perencanaan konten menggunakan data master DIGIMA.')
@section('content')
    <section class="editor-form bg-white border border-gray-200 rounded-xl shadow-sm max-w-5xl mx-auto">
        <div class="form-header px-6 py-4 border-b border-gray-200 flex items-center justify-between">
            <h2 class="text-xl font-bold text-slate-900">{{ $title }}</h2>
            <a class="px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors"
                href="{{ $content->exists ? route('content-planning.show', $content) : route('content-planning.index') }}">Batal</a>
        </div>
        <form method="POST" class="p-6"
            action="{{ $content->exists ? route('content-planning.update', $content) : route('content-planning.store') }}">
            @csrf
            @if ($content->exists)
                @method('PATCH')
            @endif
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="space-y-2 md:col-span-2">
                    <label for="title" class="block text-sm font-semibold text-slate-700">Tema Konten *</label>
                    <input id="title" name="title" value="{{ old('title', $content->title) }}" required
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    @error('title')
                        <span class="text-sm text-red-600 mt-1">{{ $message }}</span>
                    @enderror
                </div>
                <div class="space-y-2">
                    <label for="campus_id" class="block text-sm font-semibold text-slate-700">Kampus *</label>
                    <x-campus-select :campuses="$campuses"><select id="campus_id" name="campus_id" required
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Pilih kampus</option>
                        @foreach ($campuses as $campus)
                            <option value="{{ $campus->id }}" @selected(old('campus_id', $content->campus_id) == $campus->id)>{{ $campus->code }}</option>
                        @endforeach
                    </select></x-campus-select>
                </div>
                @if (auth()->user()->affiliation === 'Rankpillar')
                    <input type="hidden" name="section" value="{{ $content->section }}">
                @else
                <div class="space-y-2">
                    <label for="section" class="block text-sm font-semibold text-slate-700">Bagian</label>
                    <select name="section" id="section"
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        @foreach (['DIGIMA', 'Marcom'] as $section)
                            <option @selected(old('section', $content->section) === $section)>{{ $section }}</option>
                        @endforeach
                    </select>
                </div>
                @endif
                <div class="space-y-2">
                    <label for="content_pillar_id" class="block text-sm font-semibold text-slate-700">Content Pillar *</label>
                    <select id="content_pillar_id" name="content_pillar_id" required
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Pilih Content Pillar</option>
                        @foreach ($pillars as $pillar)
                            <option value="{{ $pillar->id }}" @selected(old('content_pillar_id', $content->content_pillar_id) == $pillar->id)>{{ $pillar->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="space-y-2">
                    <label for="content_type_id" class="block text-sm font-semibold text-slate-700">Jenis Konten *</label>
                    <select id="content_type_id" name="content_type_id" required
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Pilih Jenis Konten</option>
                        @foreach ($types as $type)
                            <option value="{{ $type->id }}" @selected(old('content_type_id', $content->content_type_id) == $type->id)>{{ $type->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="space-y-2">
                    <label id="talentLabel" class="block text-sm font-semibold text-slate-700">Talent (opsional)</label>
                    @php
                        $selectedTalents = (array) old('talents', $content->talents->isNotEmpty() ? $content->talents->modelKeys() : array_filter([$content->talent_id]));
                    @endphp
                    <input type="hidden" name="talents" value="">
                    <details id="talentSelect" class="relative">
                        <summary aria-labelledby="talentLabel talentSummary"
                            class="w-full min-h-11 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 cursor-pointer list-none flex items-center justify-between">
                            <span id="talentSummary" class="truncate">Tanpa Talent</span>
                            <svg class="w-4 h-4 shrink-0 ml-2 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                            </svg>
                        </summary>
                        <div class="absolute z-20 top-full left-0 w-full mt-1 bg-white border border-gray-300 rounded-lg shadow-lg max-h-60 overflow-y-auto p-2">
                            @foreach ($talents as $talent)
                                <label class="flex items-center gap-2 px-2 py-2.5 rounded hover:bg-gray-50 cursor-pointer min-h-11" data-talent-option data-campus-id="{{ $talent->campus_id }}">
                                    <input type="checkbox" name="talents[]" value="{{ $talent->id }}"
                                        data-talent-name="{{ $talent->name }}" @checked(in_array($talent->id, $selectedTalents))
                                        class="shrink-0 w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-2 focus:ring-blue-500">
                                    <span class="text-sm text-slate-700">{{ $talent->name }} — {{ $talent->campus->code }}</span>
                                </label>
                            @endforeach
                            <p id="talentEmpty" class="px-2 py-2 text-sm text-slate-500" hidden>Tidak ada talent untuk kampus ini.</p>
                        </div>
                    </details>
                    @error('talents')
                        <span class="text-sm text-red-600 mt-1">{{ $message }}</span>
                    @enderror
                    @error('talents.*')
                        <span class="text-sm text-red-600 mt-1">{{ $message }}</span>
                    @enderror
                </div>
                @if (
                    !$content->exists ||
                        (in_array($content->section, ['DIGIMA', null], true) &&
                            in_array($content->status, [\App\ContentStatus::ToDo, \App\ContentStatus::Filmed, \App\ContentStatus::OnProgress], true)))
                    <div class="space-y-2" id="editorField">
                        <label for="editorSelect" class="block text-sm font-semibold text-slate-700">Tugaskan Editor</label>
                        <select name="editor_id" id="editorSelect"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Belum ditugaskan</option>
                            @foreach ($editors as $editor)
                                <option value="{{ $editor->id }}" @selected(old('editor_id', $content->editor_id) == $editor->id)>
                                    {{ $editor->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('editor_id')
                            <span class="text-sm text-red-600 mt-1">{{ $message }}</span>
                        @enderror
                        <small class="block text-xs text-slate-500 mt-1">*Konten akan otomatis berstatus On Progress jika
                            Editor dipilih. Editor aktif dapat menerima lebih dari satu tugas.</small>
                    </div>
                @endif
                <div class="space-y-2">
                    <label for="draft_date" class="block text-sm font-semibold text-slate-700">Tanggal Draft *</label>
                    <input id="draft_date" type="date" name="draft_date"
                        value="{{ old('draft_date', $content->draft_date?->format('Y-m-d')) }}" required
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div class="space-y-2">
                    <label for="production_deadline" class="block text-sm font-semibold text-slate-700">Deadline Produksi *</label>
                    <input id="production_deadline" type="text" name="production_deadline" required data-datetime-picker
                        value="{{ old('production_deadline', $content->production_deadline?->format('Y-m-d\TH:i')) }}"
                        placeholder="Pilih tanggal dan jam"
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    @error('production_deadline')
                        <span class="text-sm text-red-600 mt-1">{{ $message }}</span>
                    @enderror
                </div>
                <div class="space-y-2">
                    <label for="publication_date" class="block text-sm font-semibold text-slate-700">Tanggal Publikasi *</label>
                    <input id="publication_date" type="text" name="publication_date" data-datetime-picker
                        value="{{ old('publication_date', $content->publication_date?->format('Y-m-d\TH:i')) }}"
                        placeholder="Pilih tanggal dan jam"
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    @error('publication_date')
                        <span class="text-sm text-red-600 mt-1">{{ $message }}</span>
                    @enderror
                </div>

                @if ($content->status === \App\ContentStatus::ToDo)
                    <div class="space-y-2">
                        <input type="hidden" name="is_priority" value="0">
                        <label class="flex items-start gap-3 cursor-pointer" for="is_priority">
                            <input id="is_priority" type="checkbox" name="is_priority" value="1"
                                aria-describedby="priority-help" @checked(old('is_priority', $content->is_priority))
                                class="mt-1 w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-2 focus:ring-blue-500">
                            <div>
                                <span class="text-sm font-semibold text-slate-700">Priority syuting</span>
                                <small id="priority-help" class="block text-xs text-slate-500 mt-0.5">Hanya berlaku ketika
                                    status masih To Do.</small>
                            </div>
                        </label>
                    </div>
                @endif
                <div class="space-y-2 md:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700">Platform (opsional)</label>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        @foreach ($platforms as $platform)
                            <label class="flex items-center gap-2 cursor-pointer"
                                for="planning-platform-{{ $platform->id }}">
                                <input id="planning-platform-{{ $platform->id }}" type="checkbox" name="platforms[]"
                                    value="{{ $platform->id }}" @checked(in_array($platform->id, old('platforms', $content->platforms->modelKeys())))
                                    class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-2 focus:ring-blue-500">
                                <span class="text-sm text-slate-700">{{ $platform->name }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('platforms')
                        <span class="text-sm text-red-600 mt-1">{{ $message }}</span>
                    @enderror
                </div>
                <div class="space-y-2 md:col-span-2">
                    <label for="brief" class="block text-sm font-semibold text-slate-700">Brief</label>
                    <textarea id="brief" name="brief" rows="4"
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">{{ old('brief', $content->brief) }}</textarea>
                </div>
                <div class="space-y-2 md:col-span-2">
                    <label for="reference_links" class="block text-sm font-semibold text-slate-700">Link Reference</label>
                    <textarea id="reference_links" name="reference_links" rows="3"
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">{{ old('reference_links', implode("\n", $content->reference_links ?? [])) }}</textarea>
                </div>
                <div class="space-y-2 md:col-span-2">
                    <label for="asset_link" class="block text-sm font-semibold text-slate-700">Link Asset</label>
                    <input id="asset_link" type="url" name="asset_link" value="{{ old('asset_link', $content->asset_link) }}"
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div class="space-y-2 md:col-span-2">
                    <label for="production_notes" class="block text-sm font-semibold text-slate-700">Catatan Produksi</label>
                    <textarea id="production_notes" name="production_notes" rows="3"
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">{{ old('production_notes', $content->production_notes) }}</textarea>
                </div>
            </div>
            <div class="form-actions flex items-center justify-end gap-3 pt-6 border-t border-gray-200">
                <a class="px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors"
                    href="{{ route('content-planning.index') }}">Batal</a>
                <button
                    class="px-6 py-2 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-colors">{{ $content->exists ? 'Simpan Perubahan' : 'Simpan Konten' }}</button>
            </div>
        </form>
    </section>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const campusSelect = document.querySelector('[name="campus_id"]');
            const talentSelect = document.getElementById('talentSelect');
            const talentOptions = Array.from(talentSelect.querySelectorAll('[data-talent-option]'));

            function updateTalentSummary() {
                const names = Array.from(talentSelect.querySelectorAll('input:checked')).map(input => input.dataset.talentName);
                const summary = document.getElementById('talentSummary');
                summary.textContent = names.length > 1 ? names.length + ' talent dipilih' : (names[0] || 'Tanpa Talent');
                summary.title = names.join(', ');
            }

            function filterTalents() {
                talentOptions.forEach(option => {
                    const available = option.dataset.campusId === campusSelect.value;
                    option.hidden = !available;
                    option.querySelector('input').disabled = !available;
                    if (!available) option.querySelector('input').checked = false;
                });
                document.getElementById('talentEmpty').hidden = talentOptions.some(option => !option.hidden);
                updateTalentSummary();
            }

            talentSelect.addEventListener('change', updateTalentSummary);
            document.addEventListener('click', function(event) {
                if (!talentSelect.contains(event.target)) talentSelect.open = false;
            });
            talentSelect.addEventListener('keydown', function(event) {
                if (event.key === 'Escape') {
                    talentSelect.open = false;
                    talentSelect.querySelector('summary').focus();
                }
            });

            campusSelect.addEventListener('change', filterTalents);
            filterTalents();

            const sectionSelect = document.querySelector('[name="section"]');
            const editorField = document.getElementById('editorField');
            const editorSelect = document.getElementById('editorSelect');

            const deadlineInput = document.querySelector('[name="production_deadline"]');
            const publicationInput = document.querySelector('[name="publication_date"]');

            function toggleMarcomFields() {
                const marcom = sectionSelect.value === 'Marcom';
                if (editorField) {
                    editorField.hidden = marcom;
                    editorSelect.disabled = marcom;
                    if (marcom) editorSelect.value = '';
                }
                document.querySelector('[name="asset_link"]').required = marcom;
                document.querySelector('[name="asset_link"]').previousElementSibling.textContent = marcom ? 'Link Content/Asset *' : 'Link Asset';
                document.querySelector('[name="production_notes"]').previousElementSibling.textContent = marcom ? 'Catatan (opsional)' : 'Catatan Produksi';
                document.querySelectorAll('[name="is_priority"]').forEach(function(input) {
                    input.closest('.space-y-2').hidden = marcom;
                    input.disabled = marcom;
                });
                talentSelect.closest('.space-y-2').hidden = marcom;
                talentSelect.open = false;
                filterTalents();
                if (marcom) {
                    talentSelect.querySelectorAll('input').forEach(input => input.disabled = true);
                }
                ['brief', 'reference_links'].forEach(function(name) {
                    const input = document.querySelector('[name="' + name + '"]');
                    input.closest('.space-y-2').hidden = marcom;
                    input.disabled = marcom;
                });
                const draftDate = document.querySelector('[name="draft_date"]');
                draftDate.required = !marcom;
                draftDate.disabled = marcom;
                draftDate.closest('.space-y-2').hidden = marcom;
                
                deadlineInput.required = !marcom;
                deadlineInput.disabled = marcom;
                deadlineInput.closest('.space-y-2').hidden = marcom;
                
                publicationInput.required = marcom;
            }
            sectionSelect.addEventListener('change', toggleMarcomFields);
            toggleMarcomFields();
        });
    </script>
@endsection
