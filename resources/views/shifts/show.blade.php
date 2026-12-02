<x-app-layout :title="'Shift #'.$shift->id">
    <x-slot name="header">
        <x-page-header :title="'Shift #'.$shift->id.' · '.$shift->user->name"
                       :subtitle="'Dibuka '.tanggal($shift->opened_at).($shift->closed_at ? ' · ditutup '.tanggal($shift->closed_at) : '')"
                       :back="route('shifts.index')">
            <x-slot name="actions">
                @if ($shift->isOpen())
                    <span class="badge-success">Terbuka</span>
                    @if ($shift->user_id === auth()->id() && auth()->user()->can('pos.access'))
                        <a href="{{ route('pos.index') }}" class="btn-secondary"><x-heroicon-o-shopping-cart class="h-4 w-4" /> Layar Kasir</a>
                    @endif
                    @can('close', $shift)
                        <a href="{{ route('shifts.edit', $shift) }}" class="btn-danger"><x-heroicon-o-lock-closed class="h-4 w-4" /> Tutup Shift</a>
                    @endcan
                @else
                    <span class="badge-muted">Ditutup</span>
                @endif
                <a href="{{ route('shifts.report', $shift) }}" target="_blank" class="btn-secondary">
                    <x-heroicon-o-printer class="h-4 w-4" /> Laporan PDF
                </a>
            </x-slot>
        </x-page-header>
    </x-slot>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6">
            @include('shifts.partials.summary')

            @if ($shift->opening_note || $shift->closing_note)
                <div class="card card-body space-y-2 text-sm">
                    @if ($shift->opening_note)<p><span class="text-slate-500">Catatan buka:</span> {{ $shift->opening_note }}</p>@endif
                    @if ($shift->closing_note)<p><span class="text-slate-500">Catatan tutup:</span> {{ $shift->closing_note }}</p>@endif
                </div>
            @endif
        </div>

        <div class="card xl:col-span-2">
            <div class="card-header"><h2 class="card-title">Transaksi Shift Ini</h2></div>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>No. Invoice</th>
                            <th>Waktu</th>
                            <th>Pelanggan</th>
                            <th>Bayar</th>
                            <th class="text-right">Total</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($sales as $sale)
                            <tr>
                                <td class="font-mono text-xs">
                                    @if (Route::has('sales.show'))
                                        <a href="{{ route('sales.show', $sale) }}" class="text-primary-600 hover:underline">{{ $sale->invoice_number }}</a>
                                    @else
                                        {{ $sale->invoice_number }}
                                    @endif
                                </td>
                                <td class="whitespace-nowrap">{{ $sale->created_at->format('H:i') }}</td>
                                <td>{{ $sale->customer?->name ?? 'Umum' }}</td>
                                <td>{{ $sale->payment_method->label() }}</td>
                                <td class="text-right font-medium">{{ rupiah($sale->total) }}</td>
                                <td><span class="{{ $sale->status->badgeClass() }}">{{ $sale->status->label() }}</span></td>
                                <td class="text-right">
                                    @can('reprint', $sale)
                                        <a href="{{ route('sales.receipt', $sale) }}" target="_blank" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100" title="Cetak ulang struk">
                                            <x-heroicon-o-printer class="inline h-4 w-4" />
                                        </a>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <x-table.empty colspan="7" message="Belum ada transaksi di shift ini." />
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($sales->hasPages())
                <div class="border-t border-slate-200 px-5 py-3">{{ $sales->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
