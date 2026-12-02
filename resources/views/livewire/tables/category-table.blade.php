<div class="card">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
        <x-table.search placeholder="Cari nama atau kode..." />
        <x-table.per-page />
    </div>

    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    <x-table.sort field="code" :sort-field="$sortField" :sort-direction="$sortDirection">Kode</x-table.sort>
                    <x-table.sort field="name" :sort-field="$sortField" :sort-direction="$sortDirection">Nama</x-table.sort>
                    <th>Deskripsi</th>
                    <x-table.sort field="products_count" align="right" :sort-field="$sortField" :sort-direction="$sortDirection">Jml Produk</x-table.sort>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody wire:loading.class="opacity-60">
                @forelse ($categories as $category)
                    <tr wire:key="category-{{ $category->id }}">
                        <td><span class="badge-info font-mono">{{ $category->code }}</span></td>
                        <td class="font-medium text-slate-800">{{ $category->name }}</td>
                        <td class="text-slate-500">{{ $category->description ?: '-' }}</td>
                        <td class="text-right">
                            @if (Route::has('products.index') && auth()->user()->can('products.view'))
                                <a href="{{ route('products.index', ['kategori' => $category->id]) }}" class="text-primary-600 hover:underline">{{ angka($category->products_count) }}</a>
                            @else
                                {{ angka($category->products_count) }}
                            @endif
                        </td>
                        <td>
                            <div class="flex justify-end gap-1">
                                <a href="{{ route('categories.edit', $category) }}" class="rounded-lg p-1.5 text-primary-600 hover:bg-primary-50" title="Ubah">
                                    <x-heroicon-o-pencil-square class="h-4 w-4" />
                                </a>
                                @can('master-data.delete')
                                    <x-delete-button :action="route('categories.destroy', $category)"
                                                     title="Hapus kategori?"
                                                     message="Kategori {{ $category->name }} akan dihapus. Kategori yang masih dipakai produk tidak dapat dihapus." />
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <x-table.empty colspan="5" :message="$search ? 'Tidak ada kategori yang cocok dengan pencarian.' : 'Belum ada kategori.'" />
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $categories->links() }}
</div>
