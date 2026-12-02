<div class="card">
    <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 px-5 py-4">
        <x-table.search placeholder="No. PO, no. faktur, supplier..." />

        <select wire:model.live="filterSupplier" class="form-input w-auto">
            <option value="">Semua supplier</option>
            @foreach ($this->suppliers as $supplier)
                <option value="{{ $supplier->id }}">{{ $supplier->name }}{{ $supplier->trashed() ? ' (terhapus)' : '' }}</option>
            @endforeach
        </select>

        <div class="flex items-center gap-2 text-sm text-slate-500">
            <input type="date" wire:model.live="filterFrom" class="form-input w-auto" title="Dari tanggal">
            <span>s/d</span>
            <input type="date" wire:model.live="filterTo" class="form-input w-auto" title="Sampai tanggal">
        </div>

        @if ($search !== '' || $filterSupplier !== '' || $filterFrom !== '' || $filterTo !== '')
            <button type="button" wire:click="resetFilters" class="text-sm text-primary-600 hover:underline">Reset filter</button>
        @endif

        <div class="ml-auto"><x-table.per-page /></div>
    </div>

    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    <x-table.sort field="purchase_number" :sort-field="$sortField" :sort-direction="$sortDirection">No. Pembelian</x-table.sort>
                    <x-table.sort field="purchase_date" :sort-field="$sortField" :sort-direction="$sortDirection">Tanggal</x-table.sort>
                    <th>Supplier</th>
                    <th>No. Faktur</th>
                    <x-table.sort field="items_count" align="right" :sort-field="$sortField" :sort-direction="$sortDirection">Item</x-table.sort>
                    <x-table.sort field="total" align="right" :sort-field="$sortField" :sort-direction="$sortDirection">Total</x-table.sort>
                    <th>Dicatat Oleh</th>
                </tr>
            </thead>
            <tbody wire:loading.class="opacity-60">
                @forelse ($purchases as $purchase)
                    <tr wire:key="purchase-{{ $purchase->id }}">
                        <td>
                            <a href="{{ route('purchases.show', $purchase) }}" class="font-mono text-sm font-medium text-primary-600 hover:underline">{{ $purchase->purchase_number }}</a>
                        </td>
                        <td class="whitespace-nowrap">{{ tanggal($purchase->purchase_date, false) }}</td>
                        <td>{{ $purchase->supplier->name }}</td>
                        <td class="text-slate-500">{{ $purchase->reference_number ?: '-' }}</td>
                        <td class="text-right">{{ angka($purchase->items_count) }}</td>
                        <td class="text-right font-medium text-slate-800">{{ rupiah($purchase->total) }}</td>
                        <td>{{ $purchase->user->name }}</td>
                    </tr>
                @empty
                    <x-table.empty colspan="7" message="Belum ada pembelian pada filter ini." />
                @endforelse
            </tbody>
            @if ($purchases->total() > 0)
                <tfoot>
                    <tr class="bg-primary-50">
                        <td colspan="5" class="px-4 py-3 text-right text-sm font-semibold text-slate-700">Total semua pembelian (sesuai filter)</td>
                        <td class="px-4 py-3 text-right font-bold text-primary-800">{{ rupiah($grandTotal) }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>

    {{ $purchases->links() }}
</div>
