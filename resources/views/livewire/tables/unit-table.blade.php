<div class="card">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
        <x-table.search placeholder="Cari satuan..." />
        <x-table.per-page />
    </div>

    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    <x-table.sort field="name" :sort-field="$sortField" :sort-direction="$sortDirection">Nama</x-table.sort>
                    <th>Deskripsi</th>
                    <x-table.sort field="allow_decimal" :sort-field="$sortField" :sort-direction="$sortDirection">Qty Pecahan</x-table.sort>
                    <x-table.sort field="products_count" align="right" :sort-field="$sortField" :sort-direction="$sortDirection">Jml Produk</x-table.sort>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody wire:loading.class="opacity-60">
                @forelse ($units as $unit)
                    <tr wire:key="unit-{{ $unit->id }}">
                        <td class="font-medium text-slate-800">{{ $unit->name }}</td>
                        <td class="text-slate-500">{{ $unit->description ?: '-' }}</td>
                        <td>
                            @if ($unit->allow_decimal)
                                <span class="badge-info">Ya (mis. 1,5)</span>
                            @else
                                <span class="badge-muted">Tidak</span>
                            @endif
                        </td>
                        <td class="text-right">{{ angka($unit->products_count) }}</td>
                        <td>
                            <div class="flex justify-end gap-1">
                                <a href="{{ route('units.edit', $unit) }}" class="rounded-lg p-1.5 text-primary-600 hover:bg-primary-50" title="Ubah">
                                    <x-heroicon-o-pencil-square class="h-4 w-4" />
                                </a>
                                @can('master-data.delete')
                                    <x-delete-button :action="route('units.destroy', $unit)" title="Hapus satuan?"
                                                     message="Satuan {{ $unit->name }} akan dihapus. Satuan yang masih dipakai produk tidak dapat dihapus." />
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <x-table.empty colspan="5" :message="$search ? 'Tidak ada satuan yang cocok.' : 'Belum ada satuan.'" />
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $units->links() }}
</div>
