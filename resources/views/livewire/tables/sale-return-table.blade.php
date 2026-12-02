<div class="card">
    <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 px-5 py-4">
        <x-table.search placeholder="No. retur atau no. invoice..." />

        <div class="flex items-center gap-2 text-sm text-slate-500">
            <input type="date" wire:model.live="filterFrom" class="form-input w-auto" title="Dari tanggal">
            <span>s/d</span>
            <input type="date" wire:model.live="filterTo" class="form-input w-auto" title="Sampai tanggal">
        </div>

        <select wire:model.live="filterMethod" class="form-input w-auto">
            <option value="">Semua metode refund</option>
            @foreach ($methods as $method)
                <option value="{{ $method->value }}">{{ $method->label() }}</option>
            @endforeach
        </select>

        @if ($search !== '' || $filterFrom !== '' || $filterTo !== '' || $filterMethod !== '')
            <button type="button" wire:click="resetFilters" class="text-sm text-primary-600 hover:underline">Reset filter</button>
        @endif

        <div class="ml-auto"><x-table.per-page /></div>
    </div>

    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    <x-table.sort field="return_number" :sort-field="$sortField" :sort-direction="$sortDirection">No. Retur</x-table.sort>
                    <x-table.sort field="created_at" :sort-field="$sortField" :sort-direction="$sortDirection">Tanggal</x-table.sort>
                    <th>No. Invoice</th>
                    <th class="text-right">Item</th>
                    <x-table.sort field="refund_amount" align="right" :sort-field="$sortField" :sort-direction="$sortDirection">Refund</x-table.sort>
                    <th>Metode</th>
                    <th>Alasan</th>
                    <th>Oleh</th>
                </tr>
            </thead>
            <tbody wire:loading.class="opacity-60">
                @forelse ($returns as $return)
                    <tr wire:key="return-{{ $return->id }}">
                        <td><a href="{{ route('returns.show', $return) }}" class="font-mono text-sm font-medium text-primary-600 hover:underline">{{ $return->return_number }}</a></td>
                        <td class="whitespace-nowrap">{{ tanggal($return->created_at) }}</td>
                        <td><a href="{{ route('sales.show', $return->sale_id) }}" class="font-mono text-xs text-primary-600 hover:underline">{{ $return->sale->invoice_number }}</a></td>
                        <td class="text-right">{{ $return->items_count }}</td>
                        <td class="text-right font-medium">{{ rupiah($return->refund_amount) }}</td>
                        <td>{{ $return->refund_method->label() }}</td>
                        <td class="max-w-xs truncate text-slate-500" title="{{ $return->reason }}">{{ $return->reason }}</td>
                        <td>{{ $return->user->name }}</td>
                    </tr>
                @empty
                    <x-table.empty colspan="8" message="Belum ada retur pada filter ini." />
                @endforelse
            </tbody>
            @if ($returns->total() > 0)
                <tfoot>
                    <tr class="bg-primary-50">
                        <td colspan="4" class="px-4 py-3 text-right text-sm font-semibold text-slate-700">Total refund (sesuai filter)</td>
                        <td class="px-4 py-3 text-right font-bold text-primary-800">{{ rupiah($totalRefund) }}</td>
                        <td colspan="3"></td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>

    {{ $returns->links() }}
</div>
