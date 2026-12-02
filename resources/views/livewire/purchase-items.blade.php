<div class="card">
    <div class="card-header">
        <h2 class="card-title">Barang yang Dibeli</h2>
        <span class="text-sm text-slate-500">{{ count($items) }} item</span>
    </div>

    @include('livewire.partials.product-search')

    @if ($msg = $this->serverError('items'))<p class="form-error px-5 pt-3">{{ $msg }}</p>@endif

    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    <th>Produk</th>
                    <th class="text-right">Stok Kini</th>
                    <th class="w-32">Qty</th>
                    <th class="w-44">Harga Beli (Rp)</th>
                    <th class="text-right">Subtotal</th>
                    <th class="w-10"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $i => $item)
                    @php($product = $products[$item['product_id']] ?? null)
                    <tr wire:key="purchase-item-{{ $item['product_id'] }}">
                        <td>
                            <input type="hidden" name="items[{{ $i }}][product_id]" value="{{ $item['product_id'] }}">
                            <p class="font-medium text-slate-800">{{ $product?->name ?? 'Produk tidak ditemukan' }}</p>
                            @if ($product)
                                <p class="font-mono text-xs text-slate-500">
                                    {{ $product->sku }} · harga beli lama {{ rupiah($product->cost_price) }}
                                </p>
                            @endif
                            @if ($msg = $this->serverError("items.{$i}.product_id"))<p class="form-error">{{ $msg }}</p>@endif
                        </td>
                        <td class="whitespace-nowrap text-right text-slate-500">
                            {{ $product ? qty($product->stock).' '.$product->unit->name : '-' }}
                        </td>
                        <td>
                            <input type="number" name="items[{{ $i }}][qty]" wire:model.live.debounce.400ms="items.{{ $i }}.qty"
                                   min="0" step="{{ $product?->unit->allow_decimal ? '0.01' : '1' }}" class="form-input text-right" required>
                            @if ($msg = $this->serverError("items.{$i}.qty"))<p class="form-error">{{ $msg }}</p>@endif
                        </td>
                        <td>
                            <input type="number" name="items[{{ $i }}][cost_price]" wire:model.live.debounce.400ms="items.{{ $i }}.cost_price"
                                   min="0" step="any" class="form-input text-right" required>
                            @if ($msg = $this->serverError("items.{$i}.cost_price"))<p class="form-error">{{ $msg }}</p>@endif
                        </td>
                        <td class="whitespace-nowrap text-right font-medium text-slate-800">
                            {{ rupiah((float) $item['qty'] * (float) $item['cost_price']) }}
                        </td>
                        <td>
                            <button type="button" wire:click="remove({{ $i }})" class="rounded-lg p-1.5 text-red-600 hover:bg-red-50" title="Hapus baris">
                                <x-heroicon-o-x-mark class="h-4 w-4" />
                            </button>
                        </td>
                    </tr>
                @empty
                    <x-table.empty colspan="6" message="Scan atau cari produk di atas untuk menambahkan barang." />
                @endforelse
            </tbody>
            @if (count($items))
                <tfoot>
                    <tr class="bg-primary-50">
                        <td colspan="4" class="px-4 py-3 text-right font-semibold text-slate-700">Total Pembelian</td>
                        <td class="px-4 py-3 text-right text-lg font-bold text-primary-800">{{ rupiah($total) }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>
