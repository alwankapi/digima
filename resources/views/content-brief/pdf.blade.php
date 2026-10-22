<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Brief Konten - {{ $content->content_code }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="font-sans text-sm">
    <div class="bg-blue-800 text-white p-6 mb-6">
        <h1 class="text-2xl font-bold mb-2">{{ $content->title }}</h1>
        <div class="text-sm opacity-90">{{ $content->content_code }}</div>
    </div>

    <div class="mb-6">
        <div class="bg-blue-50 text-blue-800 px-4 py-2 font-bold mb-3 border-l-4 border-blue-800">Informasi Konten</div>
        <div class="space-y-2">
            <div class="flex"><div class="font-bold w-2/5 py-1">Kampus</div><div class="w-3/5 py-1"><x-campus-label :campus="$content->campus" :full-name="true" :pdf="true" /></div></div>
            <div class="flex"><div class="font-bold w-2/5 py-1">Bagian</div><div class="w-3/5 py-1">{{ $content->section }}</div></div>
            <div class="flex"><div class="font-bold w-2/5 py-1">Content Pillar</div><div class="w-3/5 py-1">{{ $content->pillar->name }}</div></div>
            <div class="flex"><div class="font-bold w-2/5 py-1">Jenis Konten</div><div class="w-3/5 py-1">{{ $content->type->name }}</div></div>
            <div class="flex"><div class="font-bold w-2/5 py-1">Platform</div><div class="w-3/5 py-1">{{ $content->platforms->pluck('name')->join(', ') }}</div></div>
            <div class="flex"><div class="font-bold w-2/5 py-1">Status</div><div class="w-3/5 py-1"><span class="inline-block px-3 py-1 bg-blue-800 text-white rounded text-xs">{{ $content->status->label() }}</span></div></div>
            @if($content->status === \App\ContentStatus::ToDo && $content->is_priority)
            <div class="flex"><div class="font-bold w-2/5 py-1">Priority</div><div class="w-3/5 py-1"><span class="inline-block px-3 py-1 bg-red-600 text-white rounded text-xs">To Do</span></div></div>
            @endif
        </div>
    </div>

    <div class="mb-6">
        <div class="bg-blue-50 text-blue-800 px-4 py-2 font-bold mb-3 border-l-4 border-blue-800">Tim Produksi</div>
        <div class="space-y-2">
            <div class="flex"><div class="font-bold w-2/5 py-1">Content Planner</div><div class="w-3/5 py-1">{{ $content->planner->name }}</div></div>
            @if($content->editor)
            <div class="flex"><div class="font-bold w-2/5 py-1">Editor</div><div class="w-3/5 py-1">{{ $content->editor->name }}</div></div>
            @endif
            @if($content->talent)
            <div class="flex"><div class="font-bold w-2/5 py-1">Talent</div><div class="w-3/5 py-1">{{ $content->talent->name }}</div></div>
            @endif
        </div>
    </div>

    <div class="mb-6">
        <div class="bg-blue-50 text-blue-800 px-4 py-2 font-bold mb-3 border-l-4 border-blue-800">Jadwal</div>
        <div class="space-y-2">
            <div class="flex"><div class="font-bold w-2/5 py-1">Tanggal Draft</div><div class="w-3/5 py-1">{{ $content->draft_date->translatedFormat('d F Y') }}</div></div>
            <div class="flex"><div class="font-bold w-2/5 py-1">Deadline Produksi</div><div class="w-3/5 py-1">{{ $content->production_deadline->translatedFormat('d F Y') }}</div></div>
            @if($content->shooting_date)
            <div class="flex"><div class="font-bold w-2/5 py-1">Tanggal Syuting</div><div class="w-3/5 py-1">{{ $content->shooting_date->translatedFormat('d F Y') }}</div></div>
            @endif
            @if($content->publication_date)
            <div class="flex"><div class="font-bold w-2/5 py-1">Tanggal Publikasi</div><div class="w-3/5 py-1">{{ $content->publication_date->translatedFormat('d F Y') }}</div></div>
            @endif
        </div>
    </div>

    <div class="mb-6">
        <div class="bg-blue-50 text-blue-800 px-4 py-2 font-bold mb-3 border-l-4 border-blue-800">Brief Konten</div>
        <div class="p-4 bg-gray-50 border border-gray-200 rounded whitespace-pre-wrap break-words">{{ $content->brief ?: 'Belum ada brief.' }}</div>
    </div>

    @if($content->reference_links && count($content->reference_links) > 0)
    <div class="mb-6">
        <div class="bg-blue-50 text-blue-800 px-4 py-2 font-bold mb-3 border-l-4 border-blue-800">Link Referensi</div>
        <ul class="list-none space-y-1">
            @foreach($content->reference_links as $link)
            <li class="py-1">• {{ $link }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    @if($content->production_notes)
    <div class="mb-6">
        <div class="bg-blue-50 text-blue-800 px-4 py-2 font-bold mb-3 border-l-4 border-blue-800">Catatan Produksi</div>
        <div class="p-4 bg-gray-50 border border-gray-200 rounded whitespace-pre-wrap break-words">{{ $content->production_notes }}</div>
    </div>
    @endif

    <div class="mt-8 pt-4 border-t-2 border-gray-200 text-center text-xs text-gray-500">
        <p class="mb-1">DIGIMA - Digital Marketing Content Management System</p>
        <p>Dicetak: {{ now()->translatedFormat('d F Y H:i') }} WIB</p>
    </div>
</body>
</html>
