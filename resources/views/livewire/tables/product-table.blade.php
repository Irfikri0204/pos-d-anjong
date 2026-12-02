<div class="card">
    <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 px-5 py-4">
        <x-table.search placeholder="Cari nama, SKU, atau scan barcode..." />

        <select wire:model.live="filterCategory" class="form-input w-auto">
            <option value="">Semua kategori</option>
            @foreach ($this->categories as $category)
                <option value="{{ $category->id }}">{{ $category->name }}</option>
            @endforeach
        </select>

        <select wire:model.live="filterStatus" class="form-input w-auto">
            <option value="">Semua status</option>
            <option value="aktif">Aktif</option>
            <option value="nonaktif">Nonaktif</option>
            @can('master-data.delete')
                <option value="dihapus">Terhapus</option>
            @endcan
        </select>

        <select wire:model.live="filterStock" class="form-input w-auto">
            <option value="">Semua stok</option>
            <option value="menipis">Stok menipis</option>
            <option value="habis">Stok habis</option>
        </select>

        @if ($search !== '' || $filterCategory !== '' || $filterStatus !== '' || $filterStock !== '')
            <button type="button" wire:click="resetFilters" class="text-sm text-primary-600 hover:underline">Reset filter</button>
        @endif

        <div class="ml-auto flex items-center gap-2">
            <a href="{{ route('products.export', $filters) }}" class="btn-secondary" title="Export sesuai filter">
                <x-heroicon-o-arrow-down-tray class="h-4 w-4" /> Excel
            </a>
            <x-table.per-page />
        </div>
    </div>

    @can('products.manage')
        @if (count($selected) > 0)
            <div class="flex flex-wrap items-center gap-3 border-b border-primary-100 bg-primary-50 px-5 py-2.5 text-sm">
                <span class="font-medium text-primary-800">{{ count($selected) }} produk dipilih</span>
                <a href="{{ route('products.labels.create', ['produk' => $selected]) }}" class="btn-primary btn-sm">
                    <x-heroicon-o-qr-code class="h-4 w-4" /> Cetak label
                </a>
                <button type="button" wire:click="clearSelection" class="text-primary-700 hover:underline">Batal pilih</button>
            </div>
        @endif
    @endcan

    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    @can('products.manage')
                        <th class="w-10"><span class="sr-only">Pilih</span></th>
                    @endcan
                    <x-table.sort field="name" :sort-field="$sortField" :sort-direction="$sortDirection">Produk</x-table.sort>
                    <th>Kategori</th>
                    <x-table.sort field="cost_price" align="right" :sort-field="$sortField" :sort-direction="$sortDirection">Harga Beli</x-table.sort>
                    <x-table.sort field="selling_price" align="right" :sort-field="$sortField" :sort-direction="$sortDirection">Harga Jual</x-table.sort>
                    <x-table.sort field="stock" align="right" :sort-field="$sortField" :sort-direction="$sortDirection">Stok</x-table.sort>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody wire:loading.class="opacity-60">
                @forelse ($products as $product)
                    <tr wire:key="product-{{ $product->id }}">
                        @can('products.manage')
                            <td>
                                @unless ($showingTrashed)
                                    <input type="checkbox" wire:model.live="selected" value="{{ $product->id }}"
                                           class="rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                                @endunless
                            </td>
                        @endcan
                        <td>
                            <div class="flex items-center gap-3">
                                @if ($product->image_url)
                                    <img src="{{ $product->image_url }}" alt="" class="h-10 w-10 shrink-0 rounded-lg border border-slate-200 object-cover">
                                @else
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-400">
                                        <x-heroicon-o-photo class="h-5 w-5" />
                                    </span>
                                @endif
                                <div class="min-w-0">
                                    @if ($showingTrashed)
                                        <p class="font-medium text-slate-500 line-through">{{ $product->name }}</p>
                                    @else
                                        <a href="{{ route('products.show', $product) }}" class="font-medium text-slate-800 hover:text-primary-600">{{ $product->name }}</a>
                                    @endif
                                    <p class="font-mono text-xs text-slate-500">{{ $product->sku }} · {{ $product->barcode ?: '-' }}</p>
                                </div>
                            </div>
                        </td>
                        <td>{{ $product->category->name }}</td>
                        <td class="text-right">{{ rupiah($product->cost_price) }}</td>
                        <td class="text-right font-medium text-slate-800">
                            {{ rupiah($product->selling_price) }}
                            @if ((float) $product->selling_price < (float) $product->cost_price)
                                <span class="block text-xs font-normal text-amber-600" title="Harga jual di bawah harga beli">⚠ di bawah modal</span>
                            @endif
                        </td>
                        <td class="text-right">
                            @php($stockClass = (float) $product->stock <= 0 ? 'text-red-600' : ($product->isLowStock() ? 'text-amber-600' : 'text-slate-800'))
                            <span class="font-semibold {{ $stockClass }}">{{ qty($product->stock) }}</span>
                            <span class="text-xs text-slate-500">{{ $product->unit->name }}</span>
                            @if ((float) $product->stock <= 0)
                                <span class="block text-xs text-red-600">Habis</span>
                            @elseif ($product->isLowStock())
                                <span class="block text-xs text-amber-600">Menipis (min {{ qty($product->min_stock) }})</span>
                            @endif
                        </td>
                        <td>
                            @if ($showingTrashed)
                                <span class="badge-danger">Terhapus</span>
                            @elseif ($product->is_active)
                                <span class="badge-success">Aktif</span>
                            @else
                                <span class="badge-muted">Nonaktif</span>
                            @endif
                        </td>
                        <td>
                            <div class="flex justify-end gap-1">
                                @if ($showingTrashed)
                                    <form method="POST" action="{{ route('products.restore', $product->id) }}">
                                        @csrf
                                        <button type="submit" class="btn-secondary btn-sm">
                                            <x-heroicon-o-arrow-uturn-left class="h-4 w-4" /> Pulihkan
                                        </button>
                                    </form>
                                @else
                                    <a href="{{ route('products.show', $product) }}" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100" title="Detail">
                                        <x-heroicon-o-eye class="h-4 w-4" />
                                    </a>
                                    @can('products.manage')
                                        <a href="{{ route('products.edit', $product) }}" class="rounded-lg p-1.5 text-primary-600 hover:bg-primary-50" title="Ubah">
                                            <x-heroicon-o-pencil-square class="h-4 w-4" />
                                        </a>
                                    @endcan
                                    @can('master-data.delete')
                                        <x-delete-button :action="route('products.destroy', $product)" title="Hapus produk?"
                                                         message="Produk {{ $product->name }} akan dihapus dari daftar. Riwayat penjualan & kartu stok tetap tersimpan, dan produk bisa dipulihkan." />
                                    @endcan
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <x-table.empty colspan="8" :message="count($filters) ? 'Tidak ada produk yang cocok dengan filter.' : 'Belum ada produk.'" />
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $products->links() }}
</div>
