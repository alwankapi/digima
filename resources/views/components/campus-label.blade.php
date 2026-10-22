@props(['campus' => null, 'size' => 'sm', 'fullName' => false, 'pdf' => false])
@php
    $code = $campus?->code;
    $logo = match (strtoupper($code ?? '')) {
        'UBSI' => 'images/campuses/ubsi.png',
        'UNM' => 'images/campuses/unm.png',
        'CU' => 'images/campuses/cu.png',
        default => null,
    };
    $pixels = match ($size) { 'xs' => 20, 'lg' => 32, default => 24 };
@endphp
<span {{ $attributes->class(['inline-flex items-center gap-2 align-middle']) }}>
    @if ($logo)
        <img src="{{ $pdf ? public_path($logo) : asset($logo) }}" alt="" width="{{ $pixels }}" height="{{ $pixels }}"
            class="shrink-0 object-contain {{ match ($size) { 'xs' => 'size-5', 'lg' => 'size-8', default => 'size-6' } }}"
            @if ($pdf) style="width: {{ $pixels }}px; height: {{ $pixels }}px; object-fit: contain; vertical-align: middle;" @endif>
    @endif
    <span>{{ $fullName && $campus ? $campus->name.' ('.$code.')' : ($code ?? '—') }}</span>
</span>
