<x-app-layout :title="$number">
    <x-slot name="header">
        <x-page-header :title="'Penyesuaian '.$number" :subtitle="tanggal($first->created_at).' · oleh '.$first->user->name" :back="route('stock-adjustments.index')">
            <x-slot name="actions">
                <button type="button" onclick="window.print()" class="btn-secondary print:hidden">
                    <x-heroicon-o-printer class="h-4 w-4" /> Cetak
                </button>
            </x-slot>
        </x-page-header>
    </x-slot>

    @php
        $up = $adjustments->filter(fn ($a) => $a->difference > 0)->count();
        $down = $adjustments->filter(fn ($a) => $a->difference < 0)->count();
    @endphp

    <div class="mb-6 grid gap-4 sm:grid-cols-4">
        <div class="card card-body">
            <p class="text-xs font-medium uppercase text-slate-500">Produk Dihitung</p>
            <p class="mt-1 text-2xl font-semibold text-slate-800">{{ $adjustments->count() }}</p>
        </div>
        <div class="card card-body">
            <p class="text-xs font-medium uppercase text-slate-500">Stok Bertambah</p>
            <p class="mt-1 text-2xl font-semibold text-green-600">{{ $up }}</p>
        </div>
        <div class="card card-body">
            <p class="text-xs font-medium uppercase text-slate-500">Stok Berkurang</p>
            <p class="mt-1 text-2xl font-semibold text-red-600">{{ $down }}</p>
        </div>
        <div class="card card-body">
            <p class="text-xs font-medium uppercase text-slate-500">Nilai Selisih</p>
            <p @class(['mt-1 text-2xl font-semibold', 'text-red-600' => $valueDifference < 0, 'text-green-600' => $valueDifference >= 0])>{{ rupiah($valueDifference) }}</p>
            <p class="text-xs text-slate-500">dengan harga beli saat ini</p>
        </div>
    </div>

    <div class="card">
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th class="text-right">Stok Sistem</th>
                        <th class="text-right">Stok Fisik</th>
                        <th class="text-right">Selisih</th>
                        <th>Alasan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($adjustments as $adj)
                        <tr>
                            <td>
                                <p class="font-medium text-slate-800">{{ $adj->product->name }}</p>
                                <p class="font-mono text-xs text-slate-500">{{ $adj->product->sku }}</p>
                            </td>
                            <td class="text-right">{{ qty($adj->system_stock) }} {{ $adj->product->unit->name }}</td>
                            <td class="text-right">{{ qty($adj->physical_stock) }} {{ $adj->product->unit->name }}</td>
                            <td @class(['text-right font-semibold', 'text-green-600' => $adj->difference > 0, 'text-red-600' => $adj->difference < 0, 'text-slate-400' => $adj->difference == 0])>
                                {{ $adj->difference > 0 ? '+' : '' }}{{ qty($adj->difference) }}
                            </td>
                            <td>{{ $adj->reason->label() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($first->notes)
            <div class="border-t border-slate-200 px-5 py-4 text-sm">
                <p class="text-slate-500">Catatan</p>
                <p class="mt-1 whitespace-pre-line text-slate-700">{{ $first->notes }}</p>
            </div>
        @endif
    </div>
</x-app-layout>
