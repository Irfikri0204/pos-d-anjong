<x-app-layout :title="$customer->name">
    <x-slot name="header">
        <x-page-header :title="$customer->name" :subtitle="'Pelanggan sejak '.tanggal($customer->created_at, false)" :back="route('customers.index')">
            <x-slot name="actions">
                <a href="{{ route('customers.edit', $customer) }}" class="btn-secondary">
                    <x-heroicon-o-pencil-square class="h-4 w-4" /> Ubah
                </a>
                @can('master-data.delete')
                    <x-delete-button :action="route('customers.destroy', $customer)" label="Hapus" title="Hapus pelanggan?"
                                     message="Pelanggan {{ $customer->name }} akan dihapus. Riwayat transaksinya tetap tersimpan." />
                @endcan
            </x-slot>
        </x-page-header>
    </x-slot>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6">
            <div class="card card-body">
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-slate-500">Telepon</dt>
                        <dd class="font-mono font-medium text-slate-800">{{ $customer->phone }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Alamat</dt>
                        <dd class="text-slate-800">{{ $customer->address ?: '-' }}</dd>
                    </div>
                </dl>
            </div>

            <div @class(['grid gap-4', 'grid-cols-2' => setting('points_enabled')])>
                <div class="card card-body">
                    <p class="text-xs font-medium uppercase text-slate-500">Total Belanja</p>
                    <p class="mt-1 text-lg font-semibold text-slate-800">{{ rupiah($customer->total_spent) }}</p>
                    <p class="text-xs text-slate-500">{{ angka($customer->transactions_count) }} transaksi</p>
                </div>
                @if (setting('points_enabled'))
                    <div class="card card-body">
                        <p class="text-xs font-medium uppercase text-slate-500">Poin Member</p>
                        <p class="mt-1 text-lg font-semibold text-primary-700">{{ angka($customer->points) }}</p>
                        <p class="text-xs text-slate-500">1 poin / {{ rupiah(setting('points_per_amount')) }}</p>
                    </div>
                @endif
            </div>
        </div>

        <div class="card lg:col-span-2">
            <div class="card-header">
                <h2 class="card-title">Riwayat Transaksi</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>No. Invoice</th>
                            <th>Tanggal</th>
                            <th>Kasir</th>
                            <th class="text-right">Total</th>
                            <th>Status</th>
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
                                <td>{{ tanggal($sale->created_at) }}</td>
                                <td>{{ $sale->user?->name ?? '-' }}</td>
                                <td class="text-right font-medium">{{ rupiah($sale->total) }}</td>
                                <td><span class="{{ $sale->status->badgeClass() }}">{{ $sale->status->label() }}</span></td>
                            </tr>
                        @empty
                            <x-table.empty colspan="5" message="Pelanggan ini belum pernah bertransaksi." />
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
