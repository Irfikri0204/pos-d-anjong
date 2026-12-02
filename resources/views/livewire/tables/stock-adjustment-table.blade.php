<div class="card">
    <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 px-5 py-4">
        <x-table.search placeholder="No. penyesuaian atau produk..." />

        <select wire:model.live="filterReason" class="form-input w-auto">
            <option value="">Semua alasan</option>
            @foreach ($reasons as $reason)
                <option value="{{ $reason->value }}">{{ $reason->label() }}</option>
            @endforeach
        </select>

        <select wire:model.live="filterDifference" class="form-input w-auto">
            <option value="">Semua selisih</option>
            <option value="naik">Stok bertambah</option>
            <option value="turun">Stok berkurang</option>
            <option value="sama">Tidak berselisih</option>
        </select>

        <div class="flex items-center gap-2 text-sm text-slate-500">
            <input type="date" wire:model.live="filterFrom" class="form-input w-auto" title="Dari tanggal">
            <span>s/d</span>
            <input type="date" wire:model.live="filterTo" class="form-input w-auto" title="Sampai tanggal">
        </div>

        @if ($search !== '' || $filterReason !== '' || $filterDifference !== '' || $filterFrom !== '' || $filterTo !== '')
            <button type="button" wire:click="resetFilters" class="text-sm text-primary-600 hover:underline">Reset filter</button>
        @endif

        <div class="ml-auto"><x-table.per-page /></div>
    </div>

    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    <x-table.sort field="created_at" :sort-field="$sortField" :sort-direction="$sortDirection">Tanggal</x-table.sort>
                    <x-table.sort field="adjustment_number" :sort-field="$sortField" :sort-direction="$sortDirection">No. Penyesuaian</x-table.sort>
                    <th>Produk</th>
                    <th class="text-right">Sistem</th>
                    <th class="text-right">Fisik</th>
                    <x-table.sort field="difference" align="right" :sort-field="$sortField" :sort-direction="$sortDirection">Selisih</x-table.sort>
                    <th>Alasan</th>
                    <th>Oleh</th>
                </tr>
            </thead>
            <tbody wire:loading.class="opacity-60">
                @forelse ($adjustments as $adj)
                    <tr wire:key="adj-{{ $adj->id }}">
                        <td class="whitespace-nowrap">{{ tanggal($adj->created_at) }}</td>
                        <td>
                            <a href="{{ route('stock-adjustments.show', $adj->adjustment_number) }}" class="font-mono text-sm text-primary-600 hover:underline">{{ $adj->adjustment_number }}</a>
                        </td>
                        <td>
                            <p class="font-medium text-slate-800">{{ $adj->product->name }}</p>
                            <p class="font-mono text-xs text-slate-500">{{ $adj->product->sku }}</p>
                        </td>
                        <td class="text-right">{{ qty($adj->system_stock) }}</td>
                        <td class="text-right">{{ qty($adj->physical_stock) }}</td>
                        <td @class(['whitespace-nowrap text-right font-semibold', 'text-green-600' => $adj->difference > 0, 'text-red-600' => $adj->difference < 0, 'text-slate-400' => $adj->difference == 0])>
                            {{ $adj->difference > 0 ? '+' : '' }}{{ qty($adj->difference) }} {{ $adj->product->unit->name }}
                        </td>
                        <td><span class="badge-warning">{{ $adj->reason->label() }}</span></td>
                        <td>{{ $adj->user->name }}</td>
                    </tr>
                @empty
                    <x-table.empty colspan="8" message="Belum ada penyesuaian stok pada filter ini." />
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $adjustments->links() }}
</div>
