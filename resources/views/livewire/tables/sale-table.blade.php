<div class="space-y-4">
    <div class="grid gap-4 sm:grid-cols-3">
        <div class="card card-body">
            <p class="text-xs font-medium uppercase text-slate-500">Transaksi (tanpa void)</p>
            <p class="mt-1 text-2xl font-semibold text-slate-800">{{ angka($summary->count) }}</p>
        </div>
        <div class="card card-body">
            <p class="text-xs font-medium uppercase text-slate-500">Total Penjualan</p>
            <p class="mt-1 text-2xl font-semibold text-primary-700">{{ rupiah($summary->total) }}</p>
        </div>
        <div class="card card-body">
            <p class="text-xs font-medium uppercase text-slate-500">Penjualan Bersih (setelah retur)</p>
            <p class="mt-1 text-2xl font-semibold text-slate-800">{{ rupiah($summary->total - $summary->returned) }}</p>
            @if ($summary->returned > 0)
                <p class="text-xs text-slate-500">retur {{ rupiah($summary->returned) }}</p>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 px-5 py-4">
            <x-table.search placeholder="No. invoice, nama / HP pelanggan..." />

            <div class="flex items-center gap-2 text-sm text-slate-500">
                <input type="date" wire:model.live="filterFrom" class="form-input w-auto" title="Dari tanggal">
                <span>s/d</span>
                <input type="date" wire:model.live="filterTo" class="form-input w-auto" title="Sampai tanggal">
            </div>

            @if ($this->canViewAll)
                <select wire:model.live="filterUser" class="form-input w-auto">
                    <option value="">Semua kasir</option>
                    @foreach ($this->cashiers as $cashier)
                        <option value="{{ $cashier->id }}">{{ $cashier->name }}</option>
                    @endforeach
                </select>
            @endif

            <select wire:model.live="filterMethod" class="form-input w-auto">
                <option value="">Semua metode</option>
                @foreach ($methods as $method)
                    <option value="{{ $method->value }}">{{ $method->label() }}</option>
                @endforeach
            </select>

            <select wire:model.live="filterStatus" class="form-input w-auto">
                <option value="">Semua status</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}">{{ $status->label() }}</option>
                @endforeach
            </select>

            @if ($search !== '' || $filterFrom !== '' || $filterTo !== '' || $filterUser !== '' || $filterMethod !== '' || $filterStatus !== '')
                <button type="button" wire:click="resetFilters" class="text-sm text-primary-600 hover:underline">Reset filter</button>
            @endif

            <div class="ml-auto"><x-table.per-page /></div>
        </div>

        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <x-table.sort field="invoice_number" :sort-field="$sortField" :sort-direction="$sortDirection">No. Invoice</x-table.sort>
                        <x-table.sort field="created_at" :sort-field="$sortField" :sort-direction="$sortDirection">Tanggal</x-table.sort>
                        <th>Kasir</th>
                        <th>Pelanggan</th>
                        <th>Metode</th>
                        <x-table.sort field="total" align="right" :sort-field="$sortField" :sort-direction="$sortDirection">Total</x-table.sort>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody wire:loading.class="opacity-60">
                    @forelse ($sales as $sale)
                        <tr wire:key="sale-{{ $sale->id }}">
                            <td>
                                <a href="{{ route('sales.show', $sale) }}" class="font-mono text-sm font-medium text-primary-600 hover:underline">{{ $sale->invoice_number }}</a>
                            </td>
                            <td class="whitespace-nowrap">{{ tanggal($sale->created_at) }}</td>
                            <td>{{ $sale->cashier->name }}</td>
                            <td>{{ $sale->customer?->name ?? 'Umum' }}</td>
                            <td>{{ $sale->payment_method->label() }}</td>
                            <td @class(['text-right font-medium', 'text-slate-400 line-through' => $sale->isVoided(), 'text-slate-800' => ! $sale->isVoided()])>
                                {{ rupiah($sale->total) }}
                                @if ((float) $sale->returned_amount > 0)
                                    <span class="block text-xs font-normal text-amber-600">retur {{ rupiah($sale->returned_amount) }}</span>
                                @endif
                            </td>
                            <td><span class="{{ $sale->status->badgeClass() }}">{{ $sale->status->label() }}</span></td>
                            <td>
                                <div class="flex justify-end gap-1">
                                    <a href="{{ route('sales.show', $sale) }}" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100" title="Detail">
                                        <x-heroicon-o-eye class="h-4 w-4" />
                                    </a>
                                    @can('sales.reprint')
                                        <a href="{{ route('sales.receipt', $sale) }}" target="_blank" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100" title="Cetak ulang struk">
                                            <x-heroicon-o-printer class="h-4 w-4" />
                                        </a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <x-table.empty colspan="8" message="Belum ada transaksi pada filter ini." />
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $sales->links() }}
    </div>
</div>
