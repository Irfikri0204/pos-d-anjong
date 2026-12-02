<div class="grid gap-6 xl:grid-cols-3">
    <div class="card xl:col-span-2">
        <div class="card-header">
            <h2 class="card-title">Produk yang Dicetak</h2>
            @if (count($items))
                <button type="button" wire:click="clear" class="text-sm text-red-600 hover:underline">Kosongkan</button>
            @endif
        </div>

        <div class="relative border-b border-slate-200 px-5 py-4">
            <div class="relative">
                <x-heroicon-o-magnifying-glass class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input type="search" wire:model.live.debounce.250ms="search" wire:keydown.enter.prevent="addFirst"
                       placeholder="Cari nama / SKU, atau scan barcode lalu Enter..." class="form-input pl-9" autofocus>
            </div>

            @if ($search !== '')
                <div class="absolute inset-x-5 top-full z-10 mt-1 overflow-hidden rounded-lg border border-slate-200 bg-white shadow-lg">
                    @forelse ($results as $result)
                        <button type="button" wire:click="add({{ $result->id }})" wire:key="result-{{ $result->id }}"
                                class="flex w-full items-center justify-between gap-3 px-4 py-2.5 text-left text-sm hover:bg-primary-50">
                            <span>
                                <span class="block font-medium text-slate-800">{{ $result->name }}</span>
                                <span class="block font-mono text-xs text-slate-500">{{ $result->sku }} · {{ $result->barcode }}</span>
                            </span>
                            <span class="text-slate-600">{{ rupiah($result->selling_price) }}</span>
                        </button>
                    @empty
                        <p class="px-4 py-3 text-sm text-slate-500">Produk tidak ditemukan.</p>
                    @endforelse
                </div>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Barcode</th>
                        <th class="text-right">Harga</th>
                        <th class="w-32 text-center">Jml Label</th>
                        <th class="w-12"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($selected as $product)
                        <tr wire:key="item-{{ $product->id }}">
                            <td>
                                <p class="font-medium text-slate-800">{{ $product->name }}</p>
                                <p class="font-mono text-xs text-slate-500">{{ $product->sku }}</p>
                            </td>
                            <td class="font-mono text-xs">{{ $product->barcode }}</td>
                            <td class="text-right">{{ rupiah($product->selling_price) }}</td>
                            <td>
                                <input type="number" min="1" max="{{ \App\Livewire\ProductLabelPicker::MAX_PER_PRODUCT }}"
                                       wire:model.blur="items.{{ $product->id }}" class="form-input text-center">
                            </td>
                            <td>
                                <button type="button" wire:click="remove({{ $product->id }})" class="rounded-lg p-1.5 text-red-600 hover:bg-red-50" title="Hapus dari daftar">
                                    <x-heroicon-o-x-mark class="h-4 w-4" />
                                </button>
                            </td>
                        </tr>
                    @empty
                        <x-table.empty colspan="5" message="Cari atau scan produk di atas untuk menambahkan ke daftar cetak." />
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <form method="POST" action="{{ route('products.labels.print') }}" target="_blank" class="card h-fit">
        @csrf
        @foreach ($items as $id => $qty)
            <input type="hidden" name="items[{{ $loop->index }}][product_id]" value="{{ $id }}">
            <input type="hidden" name="items[{{ $loop->index }}][qty]" value="{{ $qty }}">
        @endforeach

        <div class="card-header"><h2 class="card-title">Pengaturan Label</h2></div>
        <div class="card-body space-y-4">
            <div>
                <label for="columns" class="form-label">Ukuran label (kertas A4)</label>
                <select id="columns" name="columns" class="form-input">
                    <option value="3">3 kolom — besar (± 64 × 38 mm)</option>
                    <option value="4" selected>4 kolom — sedang (± 48 × 30 mm)</option>
                    <option value="5">5 kolom — kecil (± 38 × 25 mm)</option>
                </select>
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="hidden" name="show_name" value="0">
                <input type="checkbox" name="show_name" value="1" checked class="rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                Tampilkan nama produk
            </label>
            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="hidden" name="show_price" value="0">
                <input type="checkbox" name="show_price" value="1" checked class="rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                Tampilkan harga jual
            </label>

            <div class="rounded-lg bg-primary-50 px-4 py-3 text-sm text-primary-800">
                Total: <span class="font-semibold">{{ angka($totalLabels) }}</span> label dari {{ count($items) }} produk
            </div>

            <button type="submit" class="btn-primary w-full" @disabled(count($items) === 0)>
                <x-heroicon-o-printer class="h-4 w-4" /> Cetak PDF
            </button>
            <p class="text-center text-xs text-slate-500">PDF dibuka di tab baru. Maksimal 2.000 label sekali cetak.</p>
        </div>
    </form>
</div>
