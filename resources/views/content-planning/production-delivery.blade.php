<div class="field full-width" style="min-width:0;max-width:100%;overflow-wrap:anywhere">
    <h3>Hasil Produksi Editor</h3>
    <p><b>Link Asset:</b></p>
    @if($content->assetFolderUrl())
        <p style="overflow-wrap:anywhere"><a href="{{ $content->assetFolderUrl() }}" target="_blank" rel="noopener noreferrer">{{ $content->asset_link }}</a></p>
        <p><a class="btn" href="{{ $content->assetFolderUrl() }}" target="_blank" rel="noopener noreferrer">Buka Folder Asset</a></p>
    @else
        <p class="field-hint">Link Asset belum berupa folder Google Drive yang valid. Hubungi Content Planner.</p>
    @endif
    <p><b>Lokasi Hasil dalam Folder:</b> <span style="overflow-wrap:anywhere">{{ $content->production_location ?: 'Belum disimpan.' }}</span></p>
    <p><b>Konfirmasi Editor:</b> {{ $content->production_uploaded ? 'Hasil produksi sudah diunggah.' : 'Unggahan belum dikonfirmasi untuk review ini.' }}</p>

    <p><b>Link File Hasil Produksi:</b> {{ $content->production_result_url ?: 'Belum disimpan.' }}</p>
    @if($resultUrl = \App\GoogleDriveFile::safeUrl($content->production_result_url))
        <p><a class="btn" href="{{ $resultUrl }}" target="_blank" rel="noopener noreferrer">Buka File Hasil di Google Drive</a></p>
    @endif
    @if($previewUrl = $content->productionPreviewUrl())
    <div style="margin: 1.5rem 0;">
        <p><b>Preview Konten:</b></p>
        <div style="position:relative; padding-bottom:56.25%; height:0; overflow:hidden; max-width:100%; margin: 1rem 0;">
            <iframe
                src="{{ $previewUrl }}"
                style="position:absolute; top:0; left:0; width:100%; height:100%; border:0;"
                allow="autoplay; fullscreen"
                allowfullscreen
                title="Preview konten produksi">
            </iframe>
        </div>
    </div>
    @else
    <p class="field-hint" style="margin-top: 1rem;">Preview tidak tersedia untuk URL hasil ini. Buka file asli jika tautan tersedia, atau minta Editor memperbarui link file.</p>
    @endif

    <p style="white-space:pre-wrap;overflow-wrap:anywhere"><b>Catatan Produksi:</b><br>{{ $content->production_notes ?: 'Belum ada catatan produksi.' }}</p>
    <p class="field-hint">Preview tersedia jika file Google Drive dibagikan kepada reviewer.</p>
</div>
