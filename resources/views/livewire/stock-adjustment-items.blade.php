<div class="card">
    <div class="card-header flex-wrap">
        <div>
            <h2 class="card-title">Produk yang Dihitung</h2>
            <p class="text-xs text-slate-500">{{ count($items) }} produk · <span class="font-medium text-amber-600">{{ $changed }} berselisih</span></p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <select wire:model="categoryToLoad" class="form-input w-auto" title="Muat semua produk aktif dari kategori">
                <option value="">Muat per kategori...</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </select>
            <button type="button" wire:click="loadCategory" class="btn-secondary">Muat</button>
            @if (count($items))
                <button type="button" wire:click="clear" wire:confirm="Kosongkan semua produk dari daftar?" class="text-sm text-red-600 hover:underline">Kosongkan</button>
            @endif
        </div>
    </div>

    @include('livewire.partials.product-search')

    <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 bg-slate-50 px-5 py-2.5 text-sm">
        <span class="text-slate-600">Alasan default:</span>
        <select wire:model.live="defaultReason" class="form-input w-auto py-1.5">
            @foreach ($reasons as $reason)
                <option value="{{ $reason->value }}">{{ $reason->label() }}</option>
            @endforeach
        </select>
        @if (count($items))
            <button type="button" wire:click="applyReasonToAll" class="text-primary-600 hover:underline">Terapkan ke semua baris</button>
        @endif
    </div>

    @if ($msg = $this->serverError('items'))<p class="form-error px-5 pt-3">{{ $msg }}</p>@endif

    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    <th>Produk</th>
                    <th class="text-right">Stok Sistem</th>
                    <th class="w-36">Stok Fisik</th>
                    <th class="text-right">Selisih</th>
                    <th class="w-48">Alasan</th>
                    <th class="w-10"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $i => $item)
                    @php
                        $product = $products[$item['product_id']] ?? null;
                        $diff = $product && is_numeric($item['physical_stock']) ? round((float) $item['physical_stock'] - (float) $product->stock, 2) : null;
                    @endphp
                    <tr wire:key="adj-item-{{ $item['product_id'] }}" @class(['!bg-amber-50/60' => $diff !== null && $diff != 0])>
                        <td>
                            <input type="hidden" name="items[{{ $i }}][product_id]" value="{{ $item['product_id'] }}">
                            <p class="font-medium text-slate-800">{{ $product?->name ?? 'Produk tidak ditemukan' }}</p>
                            <p class="font-mono text-xs text-slate-500">{{ $product?->sku }}</p>
                            @if ($msg = $this->serverError("items.{$i}.product_id"))<p class="form-error">{{ $msg }}</p>@endif
                        </td>
                        <td class="whitespace-nowrap text-right">{{ $product ? qty($product->stock).' '.$product->unit->name : '-' }}</td>
                        <td>
                            <input type="number" name="items[{{ $i }}][physical_stock]" wire:model.live.debounce.400ms="items.{{ $i }}.physical_stock"
                                   min="0" step="{{ $product?->unit->allow_decimal ? '0.01' : '1' }}" class="form-input text-right" required>
                            @if ($msg = $this->serverError("items.{$i}.physical_stock"))<p class="form-error">{{ $msg }}</p>@endif
                        </td>
                        <td @class(['whitespace-nowrap text-right font-semibold', 'text-green-600' => $diff > 0, 'text-red-600' => $diff < 0, 'text-slate-400' => ! $diff])>
                            {{ $diff === null ? '-' : ($diff > 0 ? '+' : '').qty($diff) }}
                        </td>
                        <td>
                            <select name="items[{{ $i }}][reason]" wire:model="items.{{ $i }}.reason" class="form-input">
                                @foreach ($reasons as $reason)
                                    <option value="{{ $reason->value }}">{{ $reason->label() }}</option>
                                @endforeach
                            </select>
                            @if ($msg = $this->serverError("items.{$i}.reason"))<p class="form-error">{{ $msg }}</p>@endif
                        </td>
                        <td>
                            <button type="button" wire:click="remove({{ $i }})" class="rounded-lg p-1.5 text-red-600 hover:bg-red-50" title="Hapus baris">
                                <x-heroicon-o-x-mark class="h-4 w-4" />
                            </button>
                        </td>
                    </tr>
                @empty
                    <x-table.empty colspan="6" message="Scan / cari produk, atau muat satu kategori sekaligus untuk stock opname." />
                @endforelse
            </tbody>
        </table>
    </div>
</div>
