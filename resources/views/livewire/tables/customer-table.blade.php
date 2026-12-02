<div class="card">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
        <x-table.search placeholder="Cari nama atau telepon..." />
        <x-table.per-page />
    </div>

    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    <x-table.sort field="name" :sort-field="$sortField" :sort-direction="$sortDirection">Nama</x-table.sort>
                    <x-table.sort field="phone" :sort-field="$sortField" :sort-direction="$sortDirection">Telepon</x-table.sort>
                    <th>Alamat</th>
                    <x-table.sort field="total_spent" align="right" :sort-field="$sortField" :sort-direction="$sortDirection">Total Belanja</x-table.sort>
                    @if (setting('points_enabled'))
                        <x-table.sort field="points" align="right" :sort-field="$sortField" :sort-direction="$sortDirection">Poin</x-table.sort>
                    @endif
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody wire:loading.class="opacity-60">
                @forelse ($customers as $customer)
                    <tr wire:key="customer-{{ $customer->id }}">
                        <td>
                            <a href="{{ route('customers.show', $customer) }}" class="font-medium text-slate-800 hover:text-primary-600">{{ $customer->name }}</a>
                        </td>
                        <td class="font-mono text-xs">{{ $customer->phone }}</td>
                        <td class="max-w-xs truncate text-slate-500" title="{{ $customer->address }}">{{ $customer->address ?: '-' }}</td>
                        <td class="text-right font-medium">{{ rupiah($customer->total_spent) }}</td>
                        @if (setting('points_enabled'))
                            <td class="text-right">{{ angka($customer->points) }}</td>
                        @endif
                        <td>
                            <div class="flex justify-end gap-1">
                                <a href="{{ route('customers.show', $customer) }}" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100" title="Detail">
                                    <x-heroicon-o-eye class="h-4 w-4" />
                                </a>
                                <a href="{{ route('customers.edit', $customer) }}" class="rounded-lg p-1.5 text-primary-600 hover:bg-primary-50" title="Ubah">
                                    <x-heroicon-o-pencil-square class="h-4 w-4" />
                                </a>
                                @can('master-data.delete')
                                    <x-delete-button :action="route('customers.destroy', $customer)" title="Hapus pelanggan?"
                                                     message="Pelanggan {{ $customer->name }} akan dihapus. Riwayat transaksinya tetap tersimpan." />
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <x-table.empty colspan="6" :message="$search ? 'Tidak ada pelanggan yang cocok.' : 'Belum ada pelanggan.'" />
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $customers->links() }}
</div>
