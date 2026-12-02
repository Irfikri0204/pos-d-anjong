<div class="card">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
        <x-table.search placeholder="Cari nama, kontak, telepon..." />
        <x-table.per-page />
    </div>

    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    <x-table.sort field="name" :sort-field="$sortField" :sort-direction="$sortDirection">Nama Supplier</x-table.sort>
                    <x-table.sort field="contact_person" :sort-field="$sortField" :sort-direction="$sortDirection">Kontak</x-table.sort>
                    <th>Telepon / Email</th>
                    <th>Alamat</th>
                    <x-table.sort field="purchases_count" align="right" :sort-field="$sortField" :sort-direction="$sortDirection">Pembelian</x-table.sort>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody wire:loading.class="opacity-60">
                @forelse ($suppliers as $supplier)
                    <tr wire:key="supplier-{{ $supplier->id }}">
                        <td class="font-medium text-slate-800">{{ $supplier->name }}</td>
                        <td>{{ $supplier->contact_person ?: '-' }}</td>
                        <td>
                            <div>{{ $supplier->phone ?: '-' }}</div>
                            @if ($supplier->email)
                                <div class="text-xs text-slate-500">{{ $supplier->email }}</div>
                            @endif
                        </td>
                        <td class="max-w-xs truncate text-slate-500" title="{{ $supplier->address }}">{{ $supplier->address ?: '-' }}</td>
                        <td class="text-right">{{ angka($supplier->purchases_count) }}</td>
                        <td>
                            <div class="flex justify-end gap-1">
                                <a href="{{ route('suppliers.edit', $supplier) }}" class="rounded-lg p-1.5 text-primary-600 hover:bg-primary-50" title="Ubah">
                                    <x-heroicon-o-pencil-square class="h-4 w-4" />
                                </a>
                                @can('master-data.delete')
                                    <x-delete-button :action="route('suppliers.destroy', $supplier)" title="Hapus supplier?"
                                                     message="Supplier {{ $supplier->name }} akan dihapus. Riwayat pembelian tetap tersimpan." />
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <x-table.empty colspan="6" :message="$search ? 'Tidak ada supplier yang cocok.' : 'Belum ada supplier.'" />
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $suppliers->links() }}
</div>
