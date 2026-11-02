{{-- Review History Section --}}
<div class="mt-6 pt-6 border-t border-gray-200">
    <h3 class="text-lg font-bold text-slate-900 mb-4">Riwayat Review</h3>
    @forelse($content->reviewHistory as $review)
        <div class="border border-gray-200 rounded-xl p-4 mb-3 bg-white">
            {{-- Header info --}}
            <div class="flex items-start justify-between gap-3 mb-2">
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-bold text-slate-900">
                        {{ $review->action === 'submitted_for_review' ? 'Dikirim untuk Review' : ($review->action === 'approved_content' ? 'Approve' : 'Minta Revisi') }}
                    </p>
                    <p class="text-xs text-slate-600 mt-1">
                        {{ $review->actor?->name ?? 'Pengguna tidak tersedia' }} · {{ $review->created_at->format('d/m/Y H:i') }}
                    </p>
                </div>
                @if ($review->properties['legacy'] ?? false)
                    <span class="text-xs bg-amber-50 text-amber-700 border border-amber-200 px-2 py-1 rounded font-semibold whitespace-nowrap">Legacy</span>
                @endif
            </div>

            {{-- Legacy notice --}}
            @if ($review->properties['legacy'] ?? false)
                <p class="text-xs text-slate-500 mb-2 bg-slate-50 p-2 rounded border border-slate-200">
                    Catatan legacy milik Planner; waktu di atas adalah waktu arsip, bukan waktu keputusan asli. Penulis dan waktu keputusan asli tidak tersedia pada data lama.
                </p>
            @endif

            {{-- File hasil saat itu --}}
            @if ($historicalUrl = $review->properties['production_result_url'] ?? null)
                <div class="text-xs text-slate-900 mb-2 bg-slate-50 p-2 rounded border border-slate-200">
                    <strong class="font-semibold">File hasil saat itu:</strong>
                    <span class="break-all block mt-1">{{ $historicalUrl }}</span>
                    @if (\App\GoogleDriveFile::safeUrl($historicalUrl))
                        <a class="inline-flex items-center gap-1 text-blue-600 hover:underline font-medium mt-1"
                            href="{{ $historicalUrl }}" target="_blank" rel="noopener noreferrer">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                            </svg>
                            Buka File
                        </a>
                    @endif
                </div>
            @endif

            {{-- Timestamp --}}
            @if ($review->properties['timestamp'] ?? null)
                <p class="text-xs text-slate-700 mb-2">
                    <strong class="font-semibold">Timestamp video:</strong> <span class="font-mono">{{ $review->properties['timestamp'] }}</span>
                </p>
            @endif

            {{-- Comment --}}
            <div class="text-sm text-slate-700 leading-relaxed whitespace-pre-wrap break-words bg-slate-50 p-3 rounded border border-slate-200">
                {{ $review->properties['comment'] ?? 'Tidak ada komentar tersimpan untuk keputusan ini.' }}
            </div>
        </div>
    @empty
        <div class="text-center py-8 border border-dashed border-gray-300 rounded-xl bg-slate-50">
            <div class="w-12 h-12 rounded-full bg-slate-200 flex items-center justify-center mx-auto mb-3">
                <svg class="w-6 h-6 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </div>
            <p class="text-sm font-semibold text-slate-700">Belum ada riwayat review</p>
            <p class="text-xs text-slate-500 mt-1">Review akan muncul setelah keputusan dibuat</p>
        </div>
    @endforelse

    {{-- Catatan revisi lama (legacy) --}}
    @if (
        $content->revision_notes &&
            !$content->reviewHistory->contains(fn($review) => ($review->properties['comment'] ?? null) === $content->revision_notes))
        <div class="mt-4 p-4 border border-amber-200 rounded-xl bg-amber-50">
            <p class="text-xs font-bold text-amber-900 mb-2">Catatan Revisi Sebelumnya (data lama)</p>
            <p class="text-sm text-amber-800 whitespace-pre-wrap break-words">{{ $content->revision_notes }}</p>
        </div>
    @endif
</div>

