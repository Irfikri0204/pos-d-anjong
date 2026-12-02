@props(['field', 'sortField', 'sortDirection', 'align' => 'left'])

<th {{ $attributes->class(['text-right' => $align === 'right', 'text-center' => $align === 'center']) }}>
    <button type="button" wire:click="sortBy('{{ $field }}')"
            @class(['inline-flex items-center gap-1 uppercase tracking-wide hover:text-primary-600', 'flex-row-reverse' => $align === 'right'])>
        <span>{{ $slot }}</span>
        @if ($sortField === $field)
            @if ($sortDirection === 'asc')
                <x-heroicon-m-chevron-up class="h-3.5 w-3.5" />
            @else
                <x-heroicon-m-chevron-down class="h-3.5 w-3.5" />
            @endif
        @else
            <x-heroicon-m-chevron-up-down class="h-3.5 w-3.5 opacity-40" />
        @endif
    </button>
</th>
