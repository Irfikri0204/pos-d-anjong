<x-app-layout :title="$purchase->purchase_number">
    <x-slot name="header">
        <x-page-header :title="'Pembelian '.$purchase->purchase_number" :subtitle="$purchase->supplier->name" :back="route('purchases.index')">
            <x-slot name="actions">
                <button type="button" onclick="window.print()" class="btn-secondary print:hidden">
                    <x-heroicon-o-printer class="h-4 w-4" /> Cetak
                </button>
            </x-slot>
        </x-page-header>
    </x-slot>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="card xl:col-span-2">
            <div class="card-header"><h2 class="card-title">Daftar Barang</h2></div>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th class="text-right">Qty</th>
                            <th class="text-right">Harga Beli</th>
                            <th class="text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($purchase->items as $item)
                            <tr>
                                <td>
                                    <p class="font-medium text-slate-800">{{ $item->product->name }}</p>
                                    <p class="font-mono text-xs text-slate-500">{{ $item->product->sku }}</p>
                                </td>
                                <td class="whitespace-nowrap text-right">{{ qty($item->qty) }} {{ $item->product->unit->name }}</td>
                                <td class="text-right">{{ rupiah($item->cost_price) }}</td>
                                <td class="text-right font-medium">{{ rupiah($item->subtotal) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="bg-primary-50">
                            <td colspan="3" class="px-4 py-3 text-right font-semibold text-slate-700">Total</td>
                            <td class="px-4 py-3 text-right text-lg font-bold text-primary-800">{{ rupiah($purchase->total) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="card card-body h-fit">
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-slate-500">No. Pembelian</dt><dd class="font-mono font-medium">{{ $purchase->purchase_number }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Tanggal</dt><dd class="font-medium">{{ tanggal($purchase->purchase_date, false) }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Supplier</dt><dd class="text-right font-medium">{{ $purchase->supplier->name }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">No. Faktur</dt><dd class="font-medium">{{ $purchase->reference_number ?: '-' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Dicatat oleh</dt><dd class="font-medium">{{ $purchase->user->name }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Waktu input</dt><dd class="font-medium">{{ tanggal($purchase->created_at) }}</dd></div>
                @if ($purchase->notes)
                    <div class="border-t border-slate-100 pt-3">
                        <dt class="text-slate-500">Catatan</dt>
                        <dd class="mt-1 whitespace-pre-line text-slate-700">{{ $purchase->notes }}</dd>
                    </div>
                @endif
            </dl>
        </div>
    </div>
</x-app-layout>
