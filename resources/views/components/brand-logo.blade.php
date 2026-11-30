@props([
    'size' => 'md',
    'textClass' => 'text-white',
    'showText' => true,
    'idPrefix' => null,
])

@php
    $boxSizes = [
        'sm' => 'h-8 w-8 rounded-lg p-1',
        'md' => 'h-9 w-9 rounded-xl p-1.5',
        'lg' => 'h-11 w-11 rounded-xl p-1.5',
    ];
    $textSizes = [
        'sm' => 'text-sm',
        'md' => 'text-base',
        'lg' => 'text-lg',
    ];
    $boxClass = $boxSizes[$size] ?? $boxSizes['md'];
    $labelSize = $textSizes[$size] ?? $textSizes['md'];
@endphp

<span {{ $attributes->merge(array_filter(['id' => $idPrefix ? "{$idPrefix}-logo" : null, 'class' => 'inline-flex items-center gap-2.5'])) }}>
    <span @if ($idPrefix) id="{{ $idPrefix }}-icon-box" @endif class="inline-flex shrink-0 items-center justify-center bg-white shadow-xs ring-1 ring-black/5 {{ $boxClass }}">
        <img @if ($idPrefix) id="{{ $idPrefix }}-img" @endif src="{{ asset('images/logo-pagibagi.svg') }}" alt="Logo Pagi Berbagi" class="h-full w-full object-contain">
    </span>
    @if ($showText)
        <span @if ($idPrefix) id="{{ $idPrefix }}-text" @endif class="font-bold tracking-tight {{ $labelSize }} {{ $textClass }}">PagiBagi</span>
    @endif
</span>
