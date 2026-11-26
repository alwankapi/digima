{{-- Import Dialog --}}
<dialog id="import-dialog" aria-labelledby="import-dialog-title" class="fixed inset-0 rounded-2xl shadow-2xl backdrop:bg-slate-950/30 p-0 max-w-2xl w-[calc(100%-2rem)] max-h-[calc(100dvh-2rem)] overflow-y-auto m-auto">
    <div class="bg-white rounded-2xl">
        <div class="sticky top-0 z-10 flex items-center justify-between gap-3 bg-white px-4 sm:px-6 py-4 border-b border-gray-200">
            <h3 id="import-dialog-title" class="min-w-0 text-lg font-bold text-slate-900">Import Konten dari Excel</h3>
            <button type="button" data-close-dialog aria-label="Tutup dialog"
                class="rounded-lg p-2 text-slate-400 hover:bg-gray-100 hover:text-slate-600">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <path d="M18 6L6 18M6 6l12 12" />
                </svg>
            </button>
        </div>
        <div class="px-6 py-5">
            <div class="mb-5">
                <h4 class="font-semibold text-slate-900 mb-3">Format File Excel</h4>
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-4">
                    <p class="text-sm text-blue-900 mb-2"><strong>Ketentuan:</strong></p>
                    <ul class="text-sm text-blue-800 space-y-1 list-disc list-inside">
                        <li>File harus berformat <strong>.xlsx</strong> atau <strong>.xls</strong></li>
                        <li>Ukuran maksimal <strong>2MB</strong></li>
                        <li>Baris pertama harus berisi header kolom</li>
                    </ul>
                </div>
                
                <h5 class="font-medium text-slate-900 mb-2">Kolom yang Diperlukan:</h5>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm border border-gray-200 rounded-lg">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-3 py-2 text-left font-semibold text-slate-700 border-b">Nama Kolom</th>
                                <th class="px-3 py-2 text-left font-semibold text-slate-700 border-b">Wajib</th>
                                <th class="px-3 py-2 text-left font-semibold text-slate-700 border-b">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <tr>
                                <td class="px-3 py-2 font-mono text-xs">tema_konten</td>
                                <td class="px-3 py-2"><span class="inline-block px-2 py-0.5 bg-red-100 text-red-700 rounded text-xs font-medium">Ya</span></td>
                                <td class="px-3 py-2 text-slate-600">Judul/tema konten</td>
                            </tr>
                            <tr>
                                <td class="px-3 py-2 font-mono text-xs">kampus</td>
                                <td class="px-3 py-2"><span class="inline-block px-2 py-0.5 bg-red-100 text-red-700 rounded text-xs font-medium">Ya</span></td>
                                <td class="px-3 py-2 text-slate-600">Kode kampus ({{ $campuses->pluck('code')->implode(', ') }})</td>
                            </tr>
                            <tr>
                                <td class="px-3 py-2 font-mono text-xs">bagian</td>
                                <td class="px-3 py-2"><span class="inline-block px-2 py-0.5 bg-red-100 text-red-700 rounded text-xs font-medium">Ya</span></td>
                                <td class="px-3 py-2 text-slate-600">DIGIMA, Task Force, atau Marcom</td>
                            </tr>
                            <tr>
                                <td class="px-3 py-2 font-mono text-xs">content_pillar</td>
                                <td class="px-3 py-2"><span class="inline-block px-2 py-0.5 bg-red-100 text-red-700 rounded text-xs font-medium">Ya</span></td>
                                <td class="px-3 py-2 text-slate-600">Nama content pillar yang sudah ada</td>
                            </tr>
                            <tr>
                                <td class="px-3 py-2 font-mono text-xs">jenis_konten</td>
                                <td class="px-3 py-2"><span class="inline-block px-2 py-0.5 bg-red-100 text-red-700 rounded text-xs font-medium">Ya</span></td>
                                <td class="px-3 py-2 text-slate-600">Nama jenis konten yang sudah ada</td>
                            </tr>
                            <tr>
                                <td class="px-3 py-2 font-mono text-xs">deadline_produksi</td>
                                <td class="px-3 py-2"><span class="inline-block px-2 py-0.5 bg-red-100 text-red-700 rounded text-xs font-medium">Ya</span></td>
                                <td class="px-3 py-2 text-slate-600">Format: YYYY-MM-DD atau DD/MM/YYYY</td>
                            </tr>
                            <tr>
                                <td class="px-3 py-2 font-mono text-xs">draft_date</td>
                                <td class="px-3 py-2"><span class="inline-block px-2 py-0.5 bg-gray-100 text-gray-700 rounded text-xs font-medium">Tidak</span></td>
                                <td class="px-3 py-2 text-slate-600">Format: YYYY-MM-DD (default: hari ini)</td>
                            </tr>
                            <tr>
                                <td class="px-3 py-2 font-mono text-xs">talent</td>
                                <td class="px-3 py-2"><span class="inline-block px-2 py-0.5 bg-gray-100 text-gray-700 rounded text-xs font-medium">Tidak</span></td>
                                <td class="px-3 py-2 text-slate-600">Nama talent yang sudah ada</td>
                            </tr>
                            <tr>
                                <td class="px-3 py-2 font-mono text-xs">shooting_date</td>
                                <td class="px-3 py-2"><span class="inline-block px-2 py-0.5 bg-gray-100 text-gray-700 rounded text-xs font-medium">Tidak</span></td>
                                <td class="px-3 py-2 text-slate-600">Format: YYYY-MM-DD</td>
                            </tr>
                            <tr>
                                <td class="px-3 py-2 font-mono text-xs">brief</td>
                                <td class="px-3 py-2"><span class="inline-block px-2 py-0.5 bg-gray-100 text-gray-700 rounded text-xs font-medium">Tidak</span></td>
                                <td class="px-3 py-2 text-slate-600">Deskripsi singkat konten</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    <a href="{{ route('content-planning.template') }}" class="inline-flex items-center gap-2 text-sm text-blue-600 hover:text-blue-700 font-medium">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                            <polyline points="7 10 12 15 17 10" />
                            <line x1="12" y1="15" x2="12" y2="3" />
                        </svg>
                        Download Template Excel
                    </a>
                </div>
            </div>

            <form method="POST" action="{{ route('content-planning.import') }}" enctype="multipart/form-data" id="import-form">
                @csrf
                <div class="mb-5">
                    <label for="import-file" class="block text-sm font-medium text-slate-700 mb-2">
                        Pilih File Excel
                    </label>
                    <input type="file" id="import-file" name="file" accept=".xlsx,.xls" required
                        class="block w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 border border-gray-300 rounded-lg cursor-pointer focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <p class="mt-2 text-xs text-slate-500">Format: .xlsx, .xls (Maks. 2MB)</p>
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-200">
                    <button type="button" data-close-dialog
                        class="px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-gray-100 rounded-lg">
                        Batal
                    </button>
                    <button type="submit" data-saving
                        class="px-4 py-2 bg-blue-600 text-white text-sm font-semibold rounded-lg hover:bg-blue-700 focus:ring-2 focus:ring-blue-500">
                        Import Data
                    </button>
                </div>
            </form>
        </div>
    </div>
</dialog>

