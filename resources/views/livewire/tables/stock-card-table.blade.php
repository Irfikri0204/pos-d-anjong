<div class="card">
    <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 px-5 py-4">
        <x-table.search placeholder="Cari nama, SKU, atau scan barcode..." />

        <select wire:model.live="filterCategory" class="form-input w-auto">
            <option value="">Semua kategori</option>
            @foreach ($this->categories as $category)
                <option value="{{ $category->id }}">{{ $category->name }}</option>
            @endforeach
        </select>

        <select wire:model.live="filterStock" class="form-input w-auto">
            <option value="">Semua stok</option>
            <option value="menipis">Stok menipis</option>
            <option value="habis">Stok habis</option>
        </select>

        <div class="ml-auto"><x-table.per-page /></div>
    </div>

    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    <x-table.sort field="name" :sort-field="$sortField" :sort-direction="$sortDirection">Produk</x-table.sort>
                    <th>Kategori</th>
                    <x-table.sort field="stock" align="right" :sort-field="$sortField" :sort-direction="$sortDirection">Stok</x-table.sort>
                    <th class="text-right">Jml Mutasi</th>
                    <x-table.sort field="last_movement_at" :sort-field="$sortField" :sort-direction="$sortDirection">Mutasi Terakhir</x-table.sort>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody wire:loading.class="opacity-60">
                @forelse ($products as $product)
                    <tr wire:key="sc-{{ $product->id }}">
                        <td>
                            <a href="{{ route('stock-cards.show', $product) }}" class="font-medium text-slate-800 hover:text-primary-600">{{ $product->name }}</a>
                            <p class="font-mono text-xs text-slate-500">{{ $product->sku }}</p>
                        </td>
                        <td>{{ $product->category->name }}</td>
                        <td @class(['whitespace-nowrap text-right font-semibold', 'text-red-600' => $product->stock <= 0, 'text-amber-600' => $product->stock > 0 && $product->isLowStock()])>
                            {{ qty($product->stock) }} <span class="text-xs font-normal text-slate-500">{{ $product->unit->name }}</span>
                        </td>
                        <td class="text-right">{{ angka($product->stock_movements_count) }}</td>
                        <td class="whitespace-nowrap">{{ tanggal($product->last_movement_at) }}</td>
                        <td class="text-right">
                            <a href="{{ route('stock-cards.show', $product) }}" class="btn-secondary btn-sm">
                                <x-heroicon-o-clipboard-document-list class="h-4 w-4" /> Lihat
                            </a>
                        </td>
                    </tr>
                @empty
                    <x-table.empty colspan="6" message="Tidak ada produk yang cocok." />
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $products->links() }}
</div>
