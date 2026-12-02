@props(['title', 'subtitle' => null, 'back' => null])

<div class="flex min-w-0 items-center gap-3">
    @if ($back)
        <a href="{{ $back }}" class="rounded-lg border border-slate-200 bg-white p-2 text-slate-500 hover:bg-slate-50" title="Kembali">
            <x-heroicon-o-arrow-left class="h-4 w-4" />
        </a>
    @endif
    <div class="min-w-0">
        <h1 class="truncate text-xl font-semibold text-slate-800">{{ $title }}</h1>
        @if ($subtitle)
            <p class="text-sm text-slate-500">{{ $subtitle }}</p>
        @endif
    </div>
</div>

@if (isset($actions))
    <div class="flex flex-wrap items-center gap-2">
        {{ $actions }}
    </div>
@endif
