<div class="card">
    <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 px-5 py-4">
        <select wire:model.live="filterStatus" class="form-input w-auto">
            <option value="">Semua status</option>
            <option value="open">Terbuka</option>
            <option value="closed">Ditutup</option>
        </select>

        @if ($this->canViewAll)
            <select wire:model.live="filterUser" class="form-input w-auto">
                <option value="">Semua kasir</option>
                @foreach ($this->cashiers as $cashier)
                    <option value="{{ $cashier->id }}">{{ $cashier->name }}</option>
                @endforeach
            </select>
        @endif

        <div class="flex items-center gap-2 text-sm text-slate-500">
            <input type="date" wire:model.live="filterFrom" class="form-input w-auto" title="Dari tanggal">
            <span>s/d</span>
            <input type="date" wire:model.live="filterTo" class="form-input w-auto" title="Sampai tanggal">
        </div>

        @if ($filterStatus !== '' || $filterUser !== '' || $filterFrom !== '' || $filterTo !== '')
            <button type="button" wire:click="resetFilters" class="text-sm text-primary-600 hover:underline">Reset filter</button>
        @endif

        <div class="ml-auto"><x-table.per-page /></div>
    </div>

    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    <x-table.sort field="opened_at" :sort-field="$sortField" :sort-direction="$sortDirection">Dibuka</x-table.sort>
                    <x-table.sort field="closed_at" :sort-field="$sortField" :sort-direction="$sortDirection">Ditutup</x-table.sort>
                    @if ($this->canViewAll)
                        <th>Kasir</th>
                    @endif
                    <x-table.sort field="opening_cash" align="right" :sort-field="$sortField" :sort-direction="$sortDirection">Modal</x-table.sort>
                    <th class="text-right">Transaksi</th>
                    <th class="text-right">Penjualan</th>
                    <x-table.sort field="difference" align="right" :sort-field="$sortField" :sort-direction="$sortDirection">Selisih Kas</x-table.sort>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody wire:loading.class="opacity-60">
                @forelse ($shifts as $shift)
                    <tr wire:key="shift-{{ $shift->id }}">
                        <td class="whitespace-nowrap">{{ tanggal($shift->opened_at) }}</td>
                        <td class="whitespace-nowrap">{{ tanggal($shift->closed_at) }}</td>
                        @if ($this->canViewAll)
                            <td>{{ $shift->user->name }}</td>
                        @endif
                        <td class="text-right">{{ rupiah($shift->opening_cash) }}</td>
                        <td class="text-right">{{ angka($shift->transactions_count) }}</td>
                        <td class="text-right font-medium">{{ rupiah($shift->sales_total) }}</td>
                        <td @class(['text-right font-semibold', 'text-red-600' => $shift->difference < 0, 'text-amber-600' => $shift->difference > 0, 'text-green-600' => $shift->difference !== null && $shift->difference == 0])>
                            {{ $shift->difference === null ? '-' : rupiah($shift->difference) }}
                        </td>
                        <td>
                            @if ($shift->isOpen())
                                <span class="badge-success">Terbuka</span>
                            @else
                                <span class="badge-muted">Ditutup</span>
                            @endif
                        </td>
                        <td class="text-right">
                            <a href="{{ route('shifts.show', $shift) }}" class="btn-secondary btn-sm">Detail</a>
                        </td>
                    </tr>
                @empty
                    <x-table.empty colspan="9" message="Belum ada shift pada filter ini." />
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $shifts->links() }}
</div>
