<x-app-layout title="Retur Penjualan Baru">
    <x-slot name="header">
        <x-page-header title="Retur Penjualan Baru" subtitle="Cari transaksi, pilih item & qty yang dikembalikan." :back="route('returns.index')" />
    </x-slot>

    <form method="GET" action="{{ route('returns.create') }}" class="card mb-6 flex flex-wrap items-end gap-3 px-5 py-4">
        <div class="min-w-64 flex-1">
            <label for="invoice" class="form-label">No. Invoice</label>
            <input id="invoice" name="invoice" type="text" value="{{ $invoice }}" class="form-input font-mono uppercase" placeholder="INV-20261201-0001" @if (! $sale) autofocus @endif>
        </div>
        <button type="submit" class="btn-primary"><x-heroicon-o-magnifying-glass class="h-4 w-4" /> Cari Transaksi</button>
        @if ($notice)
            <p class="form-error w-full">{{ $notice }}</p>
        @endif
    </form>

    @if ($sale)
        @php
            $lines = $sale->items->map(fn ($i) => [
                'id' => $i->id,
                'returnable' => $i->returnableQty(),
                'unitRefund' => $i->netUnitPrice() * $ratio,
            ])->values();
        @endphp

        <form method="POST" action="{{ route('returns.store') }}" class="grid gap-6 xl:grid-cols-3"
              x-data="{
                  lines: @js($lines),
                  qty: @js(collect(old('items', []))->mapWithKeys(fn ($i) => [$i['sale_item_id'] => $i['qty']])->all()),
                  remaining: {{ (float) $sale->total - (float) $sale->returned_amount }},
                  busy: false,
                  get estimate() {
                      let sum = 0, full = true;
                      this.lines.forEach(l => {
                          const q = Math.min(Number(this.qty[l.id] || 0), l.returnable);
                          sum += Math.round(l.unitRefund * Math.max(0, q));
                          if (l.returnable - q > 0) full = false;
                      });
                      return full ? this.remaining : Math.min(this.remaining, sum);
                  },
                  all() { this.lines.forEach(l => this.qty[l.id] = l.returnable); },
              }"
              x-on:submit="busy = true">
            @csrf
            <input type="hidden" name="sale_id" value="{{ $sale->id }}">

            <div class="card xl:col-span-2">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">{{ $sale->invoice_number }}</h2>
                        <p class="text-xs text-slate-500">{{ tanggal($sale->created_at) }} · {{ $sale->cashier->name }} · {{ $sale->customer?->name ?? 'Umum' }} · total {{ rupiah($sale->total) }}</p>
                    </div>
                    <button type="button" x-on:click="all()" class="text-sm text-primary-600 hover:underline">Retur semua</button>
                </div>
                @error('items')
                    <p class="form-error px-5 pt-3">{{ $message }}</p>
                @enderror
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th class="text-right">Dibeli</th>
                                <th class="text-right">Sudah Diretur</th>
                                <th class="text-right">Harga Bersih</th>
                                <th class="w-36">Qty Retur</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($sale->items as $i => $item)
                                <tr @class(['opacity-50' => $item->returnableQty() <= 0])>
                                    <td>
                                        <input type="hidden" name="items[{{ $i }}][sale_item_id]" value="{{ $item->id }}">
                                        <p class="font-medium text-slate-800">{{ $item->product_name }}</p>
                                        <p class="font-mono text-xs text-slate-500">{{ $item->sku }}</p>
                                    </td>
                                    <td class="whitespace-nowrap text-right">{{ qty($item->qty) }} {{ $item->unit_name }}</td>
                                    <td class="text-right">{{ qty($item->returned_qty) }}</td>
                                    <td class="text-right">{{ rupiah($item->netUnitPrice()) }}</td>
                                    <td>
                                        @if ($item->returnableQty() > 0)
                                            <input type="number" name="items[{{ $i }}][qty]" min="0" max="{{ $item->returnableQty() }}" step="any"
                                                   x-model="qty[{{ $item->id }}]" class="form-input text-right" placeholder="0">
                                            @error("items.{$i}.qty") <p class="form-error">{{ $message }}</p> @enderror
                                        @else
                                            <span class="text-xs text-slate-500">Sudah diretur semua</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ((float) $sale->discount_amount > 0 || (float) $sale->tax_amount > 0)
                    <p class="border-t border-slate-200 px-5 py-3 text-xs text-slate-500">
                        Nilai refund disesuaikan proporsional dengan diskon transaksi dan PPN, sehingga sesuai dengan yang dibayar pelanggan.
                    </p>
                @endif
            </div>

            <div class="space-y-6">
                <div class="card card-body space-y-4">
                    <div class="rounded-lg bg-primary-50 px-4 py-3">
                        <p class="text-xs uppercase text-primary-700">Perkiraan refund</p>
                        <p class="text-2xl font-bold text-primary-800" x-text="'Rp ' + Math.round(estimate).toLocaleString('id-ID')"></p>
                        <p class="text-xs text-primary-700">Maks. {{ rupiah((float) $sale->total - (float) $sale->returned_amount) }}</p>
                    </div>

                    <x-form.field name="refund_method" label="Metode Refund" required>
                        <select id="refund_method" name="refund_method" class="form-input" required>
                            @foreach ($methods as $method)
                                <option value="{{ $method->value }}" @selected(old('refund_method', $sale->payments->first()?->method->value ?? 'cash') === $method->value)>{{ $method->label() }}</option>
                            @endforeach
                        </select>
                    </x-form.field>

                    <p class="text-xs text-slate-500">
                        @if ($refundShift)
                            Refund tunai akan mengurangi kas <b>shift #{{ $refundShift->id }} ({{ $refundShift->user->name }})</b>.
                        @else
                            Tidak ada shift terbuka: refund tunai tidak tercatat di laci kas mana pun.
                        @endif
                    </p>

                    <x-form.field name="reason" label="Alasan Retur" required>
                        <textarea id="reason" name="reason" rows="3" maxlength="500" required minlength="5" class="form-input"
                                  placeholder="mis. Barang rusak / kedaluwarsa">{{ old('reason') }}</textarea>
                    </x-form.field>
                </div>

                <div class="flex gap-2">
                    <a href="{{ route('sales.show', $sale) }}" class="btn-secondary flex-1">Batal</a>
                    <button type="submit" class="btn-primary flex-1" :disabled="busy || estimate <= 0">
                        <x-heroicon-o-arrow-uturn-left class="h-4 w-4" /> Simpan Retur
                    </button>
                </div>
            </div>
        </form>
    @endif
</x-app-layout>
