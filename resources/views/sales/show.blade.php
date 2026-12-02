<x-app-layout :title="$sale->invoice_number">
    <x-slot name="header">
        <x-page-header :title="$sale->invoice_number" :subtitle="tanggal($sale->created_at).' · kasir '.$sale->cashier->name" :back="route('sales.index')">
            <x-slot name="actions">
                <span class="{{ $sale->status->badgeClass() }}">{{ $sale->status->label() }}</span>
                @can('reprint', $sale)
                    <a href="{{ route('sales.receipt', $sale) }}" target="_blank" class="btn-secondary">
                        <x-heroicon-o-printer class="h-4 w-4" /> Cetak Ulang Struk
                    </a>
                @endcan
                @can('return', $sale)
                    <a href="{{ route('returns.create', ['invoice' => $sale->invoice_number]) }}" class="btn-secondary">
                        <x-heroicon-o-arrow-uturn-left class="h-4 w-4" /> Retur
                    </a>
                @endcan
                @can('void', $sale)
                    <button type="button" class="btn-danger" x-data x-on:click="$dispatch('open-void')">
                        <x-heroicon-o-no-symbol class="h-4 w-4" /> Void
                    </button>
                @endcan
            </x-slot>
        </x-page-header>
    </x-slot>

    @if ($sale->isVoided())
        <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-800">
            <p class="font-semibold">Transaksi ini dibatalkan (void)</p>
            <p class="mt-1">Oleh {{ $sale->voidedBy?->name ?? '-' }} pada {{ tanggal($sale->voided_at) }}. Alasan: {{ $sale->void_reason }}</p>
        </div>
    @endif

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Item ({{ $sale->items->count() }})</h2></div>
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th class="text-right">Qty</th>
                                <th class="text-right">Harga</th>
                                <th class="text-right">Diskon</th>
                                <th class="text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($sale->items as $item)
                                <tr>
                                    <td>
                                        <p class="font-medium text-slate-800">{{ $item->product_name }}</p>
                                        <p class="font-mono text-xs text-slate-500">{{ $item->sku }}</p>
                                        @if ((float) $item->returned_qty > 0)
                                            <span class="badge-warning mt-1">Diretur {{ qty($item->returned_qty) }}</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap text-right">{{ qty($item->qty) }} {{ $item->unit_name }}</td>
                                    <td class="text-right">{{ rupiah($item->price) }}</td>
                                    <td class="text-right text-green-600">
                                        @if ((float) $item->discount > 0)
                                            -{{ rupiah($item->discount) }}
                                            @if ($item->discount_type?->value === 'percent')
                                                <span class="block text-xs text-slate-500">{{ angka($item->discount_value, 1) }}%</span>
                                            @endif
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="text-right font-medium">{{ rupiah($item->subtotal) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            @if ($sale->returns->isNotEmpty())
                <div class="card">
                    <div class="card-header"><h2 class="card-title">Riwayat Retur</h2></div>
                    <div class="overflow-x-auto">
                        <table class="table">
                            <thead>
                                <tr><th>No. Retur</th><th>Tanggal</th><th>Item</th><th>Refund</th><th>Oleh</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($sale->returns as $return)
                                    <tr>
                                        <td><a href="{{ route('returns.show', $return) }}" class="font-mono text-xs text-primary-600 hover:underline">{{ $return->return_number }}</a></td>
                                        <td class="whitespace-nowrap">{{ tanggal($return->created_at) }}</td>
                                        <td class="text-slate-600">
                                            @foreach ($return->items as $ri)
                                                <span class="block">{{ $ri->saleItem->product_name }} × {{ qty($ri->qty) }}</span>
                                            @endforeach
                                        </td>
                                        <td class="whitespace-nowrap font-medium">{{ rupiah($return->refund_amount) }} <span class="text-xs text-slate-500">({{ $return->refund_method->label() }})</span></td>
                                        <td>{{ $return->user->name }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>

        <div class="space-y-6">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Ringkasan</h2></div>
                <dl class="card-body space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Harga sebelum diskon</dt><dd>{{ rupiah($sale->gross_amount) }}</dd></div>
                    @if ((float) $sale->item_discount_total > 0)
                        <div class="flex justify-between"><dt class="text-slate-500">Diskon item</dt><dd class="text-green-600">-{{ rupiah($sale->item_discount_total) }}</dd></div>
                    @endif
                    <div class="flex justify-between"><dt class="text-slate-500">Subtotal</dt><dd>{{ rupiah($sale->subtotal) }}</dd></div>
                    @if ((float) $sale->discount_amount > 0)
                        <div class="flex justify-between">
                            <dt class="text-slate-500">Diskon transaksi{{ $sale->discount_type?->value === 'percent' ? ' ('.angka($sale->discount_value, 1).'%)' : '' }}</dt>
                            <dd class="text-green-600">-{{ rupiah($sale->discount_amount) }}</dd>
                        </div>
                    @endif
                    @if ((float) $sale->tax_amount > 0)
                        <div class="flex justify-between"><dt class="text-slate-500">PPN {{ angka($sale->tax_rate, 1) }}%</dt><dd>{{ rupiah($sale->tax_amount) }}</dd></div>
                    @endif
                    <div class="flex justify-between border-t border-slate-200 pt-2 text-base">
                        <dt class="font-semibold">Total</dt><dd class="font-bold text-primary-700">{{ rupiah($sale->total) }}</dd>
                    </div>
                    @if ((float) $sale->returned_amount > 0)
                        <div class="flex justify-between"><dt class="text-slate-500">Total retur</dt><dd class="text-red-600">-{{ rupiah($sale->returned_amount) }}</dd></div>
                        <div class="flex justify-between font-semibold"><dt>Bersih</dt><dd>{{ rupiah($sale->netTotal()) }}</dd></div>
                    @endif
                    @can('reports.view')
                        <div class="flex justify-between border-t border-slate-100 pt-2 text-xs">
                            <dt class="text-slate-500">HPP · laba kotor</dt>
                            <dd>{{ rupiah($sale->cost_total) }} · {{ rupiah((float) $sale->total - (float) $sale->tax_amount - (float) $sale->cost_total) }}</dd>
                        </div>
                    @endcan
                </dl>
            </div>

            <div class="card">
                <div class="card-header"><h2 class="card-title">Pembayaran</h2></div>
                <dl class="card-body space-y-2 text-sm">
                    @foreach ($sale->payments as $payment)
                        <div class="flex justify-between">
                            <dt class="text-slate-600">{{ $payment->method->label() }}@if ($payment->reference) <span class="text-xs text-slate-400">({{ $payment->reference }})</span>@endif</dt>
                            <dd class="font-medium">{{ rupiah($payment->amount) }}</dd>
                        </div>
                    @endforeach
                    <div class="flex justify-between border-t border-slate-200 pt-2"><dt class="text-slate-500">Uang diterima</dt><dd>{{ rupiah($sale->paid_amount) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Kembalian</dt><dd>{{ rupiah($sale->change_amount) }}</dd></div>
                </dl>
            </div>

            <div class="card card-body">
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Pelanggan</dt>
                        <dd class="text-right">
                            @if ($sale->customer && auth()->user()->can('customers.manage') && ! $sale->customer->trashed())
                                <a href="{{ route('customers.show', $sale->customer) }}" class="text-primary-600 hover:underline">{{ $sale->customer->name }}</a>
                            @else
                                {{ $sale->customer?->name ?? 'Umum' }}
                            @endif
                        </dd>
                    </div>
                    @if ($sale->points_earned > 0)
                        <div class="flex justify-between"><dt class="text-slate-500">Poin didapat</dt><dd>{{ angka($sale->points_earned) }}</dd></div>
                    @endif
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Shift</dt>
                        <dd>
                            @can('view', $sale->cashShift)
                                <a href="{{ route('shifts.show', $sale->cashShift) }}" class="text-primary-600 hover:underline">#{{ $sale->cash_shift_id }}</a>
                            @else
                                #{{ $sale->cash_shift_id }}
                            @endcan
                            ({{ $sale->cashShift->isOpen() ? 'terbuka' : 'ditutup' }})
                        </dd>
                    </div>
                    @if ($sale->notes)
                        <div class="border-t border-slate-100 pt-2"><dt class="text-slate-500">Catatan</dt><dd class="mt-1">{{ $sale->notes }}</dd></div>
                    @endif
                </dl>
            </div>
        </div>
    </div>

    {{-- Dialog void --}}
    @can('void', $sale)
        <div x-data="{ open: @js($errors->has('void_reason')) }" x-on:open-void.window="open = true" x-on:keydown.escape.window="open = false"
             x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <form method="POST" action="{{ route('sales.void', $sale) }}" class="w-full max-w-md rounded-xl bg-white shadow-xl" x-on:click.outside="open = false">
                @csrf
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-lg font-semibold text-red-700">Void Transaksi {{ $sale->invoice_number }}</h2>
                    <p class="mt-1 text-sm text-slate-500">Seluruh transaksi dibatalkan: stok {{ $sale->items->count() }} produk dikembalikan, penjualan {{ rupiah($sale->total) }} tidak dihitung di kas shift, dan poin pelanggan ditarik.</p>
                </div>
                <div class="p-5">
                    <x-form.field name="void_reason" label="Alasan void" required>
                        <textarea id="void_reason" name="void_reason" rows="3" maxlength="500" required minlength="5" class="form-input"
                                  placeholder="mis. Salah input item, pelanggan batal membeli">{{ old('void_reason') }}</textarea>
                    </x-form.field>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-200 px-5 py-4">
                    <button type="button" class="btn-secondary" x-on:click="open = false">Batal</button>
                    <button type="submit" class="btn-danger"><x-heroicon-o-no-symbol class="h-4 w-4" /> Void Transaksi</button>
                </div>
            </form>
        </div>
    @endcan
</x-app-layout>
