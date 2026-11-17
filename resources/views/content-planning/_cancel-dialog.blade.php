<dialog id="cancel-content-{{ $content->id }}" aria-labelledby="cancel-title-{{ $content->id }}"
    class="fixed inset-0 m-auto w-[calc(100%-2rem)] max-w-md rounded-xl border border-gray-200 p-6 shadow-lg backdrop:bg-black/50">
    <h2 id="cancel-title-{{ $content->id }}" class="text-xl font-bold text-slate-900">Batalkan Konten</h2>
    <p class="mt-2 text-sm text-slate-600">{{ $content->title }}</p>
    <form method="POST" action="{{ route('content-planning.cancel', $content) }}" class="mt-4 space-y-4">
        @csrf
        <input type="hidden" name="cancellation_content_id" value="{{ $content->id }}">
        <div>
            <label for="cancellation-reason-{{ $content->id }}" class="block text-sm font-semibold text-slate-700">Alasan pembatalan (wajib)</label>
            <textarea id="cancellation-reason-{{ $content->id }}" name="cancellation_reason" required maxlength="2000" rows="4"
                class="mt-2 w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500">{{ (string) old('cancellation_content_id') === (string) $content->id ? old('cancellation_reason') : '' }}</textarea>
            @if ((string) old('cancellation_content_id') === (string) $content->id)
                @error('cancellation_reason')
                    <p class="mt-2 text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
            @endif
        </div>
        <div class="flex justify-end gap-3">
            <button type="button" onclick="this.closest('dialog').close()" class="rounded-lg border border-gray-300 px-4 py-2 font-semibold text-slate-700 hover:bg-gray-50">Tutup</button>
            <button type="submit" class="rounded-lg bg-red-600 px-4 py-2 font-semibold text-white hover:bg-red-700">Batalkan Konten</button>
        </div>
    </form>
</dialog>
@if ($errors->has('cancellation_reason') && (string) old('cancellation_content_id') === (string) $content->id)
    <script>document.getElementById('cancel-content-{{ $content->id }}').showModal();</script>
@endif
