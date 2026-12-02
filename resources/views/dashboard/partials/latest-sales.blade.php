{{-- Variabel: $latestSales, $emptyMessage --}}
<div class="card">
    <div class="card-header">
        <h2 class="card-title">5 Transaksi Terakhir</h2>
        <a href="{{ route('sales.index') }}" class="text-sm font-medium text-primary-600 hover:underline">Lihat semua</a>
    </div>
    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    <th>No. Invoice</th>
                    <th>Waktu</th>
                    <th>Kasir</th>
                    <th>Pelanggan</th>
                    <th>Metode</th>
                    <th class="text-right">Total</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($latestSales as $sale)
                    <tr>
                        <td><a href="{{ route('sales.show', $sale) }}" class="font-mono text-sm font-medium text-primary-600 hover:underline">{{ $sale->invoice_number }}</a></td>
                        <td class="whitespace-nowrap">{{ tanggal($sale->created_at) }}</td>
                        <td>{{ $sale->cashier->name }}</td>
                        <td>{{ $sale->customer?->name ?? 'Umum' }}</td>
                        <td>{{ $sale->payment_method->label() }}</td>
                        <td @class(['whitespace-nowrap text-right font-medium', 'text-slate-400 line-through' => $sale->isVoided()])>{{ rupiah($sale->total) }}</td>
                        <td><span class="{{ $sale->status->badgeClass() }}">{{ $sale->status->label() }}</span></td>
                    </tr>
                @empty
                    <x-table.empty colspan="7" :message="$emptyMessage" />
                @endforelse
            </tbody>
        </table>
    </div>
</div>
