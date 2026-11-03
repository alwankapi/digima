{{-- Review History Section --}}
<div class="mt-4 p-4 bg-slate-50 border border-gray-200 rounded-xl">
    <h3 class="text-xs font-extrabold text-slate-900 mb-3 tracking-tight">Riwayat Review</h3>
    @forelse($content->reviewHistory as $review)
        {{-- Comment bubble style --}}
        <div class="flex gap-2.5 mb-3 last:mb-0">
            {{-- Avatar placeholder --}}
            <div class="w-8 h-8 rounded-full bg-gradient-to-br from-blue-100 to-blue-200 flex items-center justify-center flex-shrink-0 border border-blue-300">
                <span class="text-[10px] font-extrabold text-blue-800">{{ substr($review->actor?->name ?? 'U', 0, 1) }}</span>
            </div>
            
            {{-- Comment content --}}
            <div class="flex-1 min-w-0">
                <div class="bg-white border border-gray-200 rounded-lg p-2.5 shadow-sm">
                    {{-- Header --}}
                    <div class="flex items-start justify-between gap-2 mb-1.5">
                        <div class="flex-1 min-w-0">
                            <p class="text-[11px] font-extrabold text-slate-900">
                                {{ $review->action === 'submitted_for_review' ? 'Dikirim untuk Review' : ($review->action === 'approved_content' ? 'Approve' : 'Minta Revisi') }}
                            </p>
                        </div>
                        @if ($review->properties['legacy'] ?? false)
                            <span class="text-[9px] bg-amber-50 text-amber-700 border border-amber-200 px-1.5 py-0.5 rounded font-bold whitespace-nowrap">Legacy</span>
                        @endif
                    </div>
                    
                    {{-- Comment text --}}
                    <p class="text-[11px] text-slate-700 leading-relaxed whitespace-pre-wrap break-words mb-1.5">
                        {{ $review->properties['comment'] ?? 'Tidak ada komentar tersimpan untuk keputusan ini.' }}
                    </p>
                    
                    {{-- Timestamp video if exists --}}
                    @if ($review->properties['timestamp'] ?? null)
                        <p class="text-[10px] text-slate-600 mb-1">
                            <strong class="font-bold">Timestamp:</strong> <span class="font-mono">{{ $review->properties['timestamp'] }}</span>
                        </p>
                    @endif
                    
                    {{-- File link if exists --}}
                    
                    
                    {{-- Meta info --}}
                    <small class="text-[10px] text-slate-500 block">
                        {{ $review->actor?->name ?? 'Pengguna tidak tersedia' }} · {{ $review->created_at->format('d/m/Y H:i') }}
                    </small>
                    
                    {{-- Legacy notice --}}
                    @if ($review->properties['legacy'] ?? false)
                        <p class="text-[9px] text-slate-500 mt-1.5 bg-amber-50 p-1.5 rounded border border-amber-200">
                            Catatan legacy; waktu arsip, bukan waktu keputusan asli.
                        </p>
                    @endif
                </div>
            </div>
        </div>
    @empty
        <div class="text-center py-6 border border-dashed border-gray-300 rounded-lg bg-white">
            <div class="w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center mx-auto mb-2">
                <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </div>
            <p class="text-xs font-bold text-slate-700">Belum ada riwayat review</p>
            <p class="text-[10px] text-slate-500 mt-1">Review akan muncul setelah keputusan dibuat</p>
        </div>
    @endforelse

    {{-- Catatan revisi lama (legacy) --}}
    @if (
        $content->revision_notes &&
            !$content->reviewHistory->contains(fn($review) => ($review->properties['comment'] ?? null) === $content->revision_notes))
        <div class="mt-3 p-3 border border-amber-200 rounded-lg bg-amber-50">
            <p class="text-[10px] font-extrabold text-amber-900 mb-1.5">Catatan Revisi Sebelumnya (data lama)</p>
            <p class="text-[11px] text-amber-800 whitespace-pre-wrap break-words">{{ $content->revision_notes }}</p>
        </div>
    @endif
</div>

