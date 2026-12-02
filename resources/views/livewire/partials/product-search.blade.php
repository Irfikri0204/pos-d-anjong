{{-- Kotak cari/scan produk. Dipakai komponen dengan trait SearchesProducts. --}}
<div class="relative border-b border-slate-200 px-5 py-4">
    <div class="relative">
        <x-heroicon-o-qr-code class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
        <input type="search" wire:model.live.debounce.250ms="search" wire:keydown.enter.prevent="addFirst"
               x-data x-on:item-added.window="$el.focus()"
               placeholder="Scan barcode atau ketik nama / SKU lalu Enter..." class="form-input pl-9" autocomplete="off">
    </div>

    @if ($search !== '')
        <div class="absolute inset-x-5 top-full z-20 mt-1 overflow-hidden rounded-lg border border-slate-200 bg-white shadow-lg">
            @forelse ($results as $result)
                <button type="button" wire:click="add({{ $result->id }})" wire:key="result-{{ $result->id }}"
                        class="flex w-full items-center justify-between gap-3 px-4 py-2.5 text-left text-sm hover:bg-primary-50">
                    <span class="min-w-0">
                        <span class="block truncate font-medium text-slate-800">
                            {{ $result->name }}
                            @unless ($result->is_active)
                                <span class="badge-muted ml-1">Nonaktif</span>
                            @endunless
                        </span>
                        <span class="block font-mono text-xs text-slate-500">{{ $result->sku }} · {{ $result->barcode ?: '-' }}</span>
                    </span>
                    <span class="shrink-0 text-right text-xs text-slate-500">
                        Stok {{ qty($result->stock) }} {{ $result->unit->name }}
                    </span>
                </button>
            @empty
                <p class="px-4 py-3 text-sm text-slate-500">Produk tidak ditemukan.</p>
            @endforelse
        </div>
    @endif
</div>
