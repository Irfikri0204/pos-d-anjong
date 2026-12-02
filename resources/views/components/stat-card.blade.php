@props(['label', 'value', 'icon', 'href' => null, 'tone' => 'primary'])

@php
    $tones = [
        'primary' => 'bg-primary-50 text-primary-600',
        'success' => 'bg-green-50 text-green-600',
        'warning' => 'bg-amber-50 text-amber-600',
    ];
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class(['card card-body flex items-start justify-between gap-3', 'transition hover:border-primary-300' => $href]) }}>
    <div class="min-w-0">
        <p class="text-sm text-slate-500">{{ $label }}</p>
        <p class="mt-1 text-2xl font-semibold text-slate-800">{{ $value }}</p>
        <div class="mt-1 text-xs text-slate-500">{{ $slot }}</div>
    </div>
    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg {{ $tones[$tone] }}">
        <x-dynamic-component :component="$icon" class="h-5 w-5" />
    </span>
</{{ $tag }}>
