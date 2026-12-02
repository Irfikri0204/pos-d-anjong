<x-app-layout :title="$return->return_number">
    <x-slot name="header">
        <x-page-header :title="'Retur '.$return->return_number" :subtitle="tanggal($return->created_at).' · oleh '.$return->user->name" :back="route('returns.index')">
            <x-slot name="actions">
                <a href="{{ route('sales.show', $return->sale) }}" class="btn-secondary">
                    <x-heroicon-o-receipt-percent class="h-4 w-4" /> {{ $return->sale->invoice_number }}
                </a>
                <button type="button" onclick="window.print()" class="btn-secondary print:hidden">
                    <x-heroicon-o-printer class="h-4 w-4" /> Cetak
                </button>
            </x-slot>
        </x-page-header>
    </x-slot>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="card xl:col-span-2">
            <div class="card-header"><h2 class="card-title">Item Diretur</h2></div>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr><th>Produk</th><th class="text-right">Qty</th><th class="text-right">Refund / Unit</th><th class="text-right">Subtotal</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($return->items as $item)
                            <tr>
                                <td>
                                    <p class="font-medium text-slate-800">{{ $item->saleItem->product_name }}</p>
                                    <p class="font-mono text-xs text-slate-500">{{ $item->saleItem->sku }}</p>
                                </td>
                                <td class="text-right">{{ qty($item->qty) }} {{ $item->product->unit->name }}</td>
                                <td class="text-right">{{ rupiah($item->price) }}</td>
                                <td class="text-right font-medium">{{ rupiah($item->subtotal) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="bg-primary-50">
                            <td colspan="3" class="px-4 py-3 text-right font-semibold">Total Refund</td>
                            <td class="px-4 py-3 text-right text-lg font-bold text-primary-800">{{ rupiah($return->refund_amount) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="card card-body h-fit">
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Metode refund</dt><dd class="font-medium">{{ $return->refund_method->label() }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Invoice asal</dt><dd class="font-mono">{{ $return->sale->invoice_number }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Kasir asal</dt><dd>{{ $return->sale->cashier->name }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Pelanggan</dt><dd>{{ $return->sale->customer?->name ?? 'Umum' }}</dd></div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500">Kas shift</dt>
                    <dd>{{ $return->cashShift ? '#'.$return->cashShift->id.' ('.$return->cashShift->user->name.')' : '-' }}</dd>
                </div>
                <div class="border-t border-slate-100 pt-3">
                    <dt class="text-slate-500">Alasan</dt>
                    <dd class="mt-1 whitespace-pre-line text-slate-700">{{ $return->reason }}</dd>
                </div>
            </dl>
        </div>
    </div>
</x-app-layout>
