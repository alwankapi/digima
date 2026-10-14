<div class="field full-width">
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
    <p style="white-space:pre-wrap;overflow-wrap:anywhere"><b>Catatan Produksi:</b><br>{{ $content->production_notes ?: 'Belum ada catatan produksi.' }}</p>
    <p class="field-hint">Buka folder dan cari lokasi hasil di atas. Tautan folder tidak menyediakan preview video/foto langsung di DIGIMA. File perlu dapat diakses oleh akun reviewer; akses Google Drive bergantung pada izin pemilik folder.</p>
</div>
