@props(['placeholder' => 'Cari...'])

<div class="relative w-full sm:w-72">
    <x-heroicon-o-magnifying-glass class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
    <input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ $placeholder }}"
           {{ $attributes->merge(['class' => 'form-input pl-9']) }}>
</div>
