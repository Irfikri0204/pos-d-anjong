<x-app-layout :title="'Kartu Stok '.$product->name">
    <x-slot name="header">
        <x-page-header :title="'Kartu Stok: '.$product->name"
                       :subtitle="$product->sku.' · '.$product->category->name.($product->trashed() ? ' · produk terhapus' : '')"
                       :back="route('stock-cards.index')">
            <x-slot name="actions">
                @can('stock-adjustments.manage')
                    @unless ($product->trashed())
                        <a href="{{ route('stock-adjustments.create', ['produk' => [$product->id]]) }}" class="btn-secondary print:hidden">
                            <x-heroicon-o-adjustments-horizontal class="h-4 w-4" /> Sesuaikan Stok
                        </a>
                    @endunless
                @endcan
                <button type="button" onclick="window.print()" class="btn-secondary print:hidden">
                    <x-heroicon-o-printer class="h-4 w-4" /> Cetak
                </button>
            </x-slot>
        </x-page-header>
    </x-slot>

    <form method="GET" class="card mb-6 flex flex-wrap items-end gap-3 px-5 py-4 print:hidden">
        <div>
            <label for="dari" class="form-label">Dari</label>
            <input id="dari" type="date" name="dari" value="{{ $from->toDateString() }}" class="form-input">
        </div>
        <div>
            <label for="sampai" class="form-label">Sampai</label>
            <input id="sampai" type="date" name="sampai" value="{{ $to->toDateString() }}" class="form-input">
        </div>
        <div>
            <label for="jenis" class="form-label">Jenis</label>
            <select id="jenis" name="jenis" class="form-input">
                <option value="">Semua jenis</option>
                @foreach ($types as $t)
                    <option value="{{ $t->value }}" @selected($type === $t->value)>{{ $t->label() }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn-primary"><x-heroicon-o-funnel class="h-4 w-4" /> Tampilkan</button>
        @error('sampai')
            <p class="form-error w-full">{{ $message }}</p>
        @enderror
    </form>

    <div class="mb-6 grid gap-4 sm:grid-cols-4">
        <div class="card card-body">
            <p class="text-xs font-medium uppercase text-slate-500">Saldo Awal</p>
            <p class="mt-1 text-2xl font-semibold text-slate-800">{{ qty($opening) }}</p>
            <p class="text-xs text-slate-500">per {{ tanggal($from, false) }}</p>
        </div>
        <div class="card card-body">
            <p class="text-xs font-medium uppercase text-slate-500">Total Masuk</p>
            <p class="mt-1 text-2xl font-semibold text-green-600">+{{ qty($totalIn) }}</p>
        </div>
        <div class="card card-body">
            <p class="text-xs font-medium uppercase text-slate-500">Total Keluar</p>
            <p class="mt-1 text-2xl font-semibold text-red-600">-{{ qty($totalOut) }}</p>
        </div>
        <div class="card card-body">
            <p class="text-xs font-medium uppercase text-slate-500">Saldo Akhir</p>
            <p class="mt-1 text-2xl font-semibold text-primary-700">{{ qty($closing) }} <span class="text-sm font-normal text-slate-500">{{ $product->unit->name }}</span></p>
            <p class="text-xs text-slate-500">per {{ tanggal($to, false) }} · stok kini {{ qty($product->stock) }}</p>
        </div>
    </div>

    <div class="card">
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Jenis</th>
                        <th>Referensi</th>
                        <th class="text-right">Masuk</th>
                        <th class="text-right">Keluar</th>
                        <th class="text-right">Saldo</th>
                        <th>Oleh</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @if ($movements->onFirstPage() && ! $type)
                        <tr class="!bg-slate-100/70">
                            <td class="whitespace-nowrap">{{ tanggal($from, false) }}</td>
                            <td colspan="4" class="font-medium text-slate-600">Saldo awal periode</td>
                            <td class="text-right font-semibold">{{ qty($opening) }}</td>
                            <td colspan="2"></td>
                        </tr>
                    @endif
                    @forelse ($movements as $movement)
                        <tr>
                            <td class="whitespace-nowrap">{{ tanggal($movement->created_at) }}</td>
                            <td><span class="{{ $movement->type->badgeClass() }}">{{ $movement->type->label() }}</span></td>
                            <td><x-stock-reference :movement="$movement" /></td>
                            <td class="text-right font-medium text-green-600">{{ $movement->qty > 0 ? qty($movement->qty) : '' }}</td>
                            <td class="text-right font-medium text-red-600">{{ $movement->qty < 0 ? qty(abs($movement->qty)) : '' }}</td>
                            <td class="text-right font-semibold text-slate-800">{{ qty($movement->stock_after) }}</td>
                            <td>{{ $movement->user?->name ?? '-' }}</td>
                            <td class="text-slate-500">{{ $movement->notes ?: '-' }}</td>
                        </tr>
                    @empty
                        <x-table.empty colspan="8" message="Tidak ada pergerakan stok pada periode ini." />
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($movements->hasPages())
            <div class="border-t border-slate-200 px-5 py-3 print:hidden">{{ $movements->links() }}</div>
        @endif
    </div>
</x-app-layout>
