<x-app-layout title="Dashboard">
    <x-slot name="header">
        <x-page-header title="Dashboard" :subtitle="'Selamat datang, '.$user->name.'. '.now()->translatedFormat('l, j F Y').'.'">
            @if ($shift)
                <x-slot name="actions">
                    <a href="{{ route('shifts.show', $shift) }}" class="btn-secondary"><x-heroicon-o-clock class="h-4 w-4" /> Detail Shift</a>
                    <a href="{{ route('pos.index') }}" class="btn-primary"><x-heroicon-o-shopping-cart class="h-4 w-4" /> Layar Kasir</a>
                </x-slot>
            @endif
        </x-page-header>
    </x-slot>

    @if (! $shift)
        <div class="card card-body mx-auto max-w-lg py-12 text-center">
            <x-heroicon-o-lock-closed class="mx-auto h-12 w-12 text-slate-300" />
            <h2 class="mt-3 text-lg font-semibold text-slate-800">Anda belum membuka shift</h2>
            <p class="mt-1 text-sm text-slate-500">Buka shift dan masukkan modal awal kas untuk mulai berjualan.</p>
            <div class="mt-5 flex justify-center gap-2">
                <a href="{{ route('shifts.index') }}" class="btn-secondary">Riwayat Shift</a>
                <a href="{{ route('shifts.create') }}" class="btn-primary"><x-heroicon-o-lock-open class="h-4 w-4" /> Buka Shift</a>
            </div>
        </div>
    @else
        <div class="space-y-6">
            <p class="text-sm text-slate-500">Data shift Anda sejak <span class="font-medium text-slate-700">{{ tanggal($shift->opened_at) }}</span></p>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <x-stat-card label="Penjualan shift ini" :value="rupiah($summary['gross_sales'])" icon="heroicon-o-banknotes">
                    {{ $summary['refunds_total'] > 0 ? 'Refund '.rupiah($summary['refunds_total']) : 'Belum ada refund' }}
                </x-stat-card>
                <x-stat-card label="Transaksi" :value="angka($summary['transactions'])" icon="heroicon-o-receipt-percent">
                    {{ qty($summary['items_sold']) }} qty terjual
                </x-stat-card>
                <x-stat-card label="Kas seharusnya di laci" :value="rupiah($summary['expected_cash'])" icon="heroicon-o-wallet" tone="success">
                    Modal awal {{ rupiah($shift->opening_cash) }}
                </x-stat-card>
                <x-stat-card label="Transaksi tertunda" :value="angka($heldCarts)" icon="heroicon-o-pause-circle" :tone="$heldCarts ? 'warning' : 'primary'" :href="route('pos.index')">
                    {{ $heldCarts ? 'Lanjutkan di layar kasir' : 'Tidak ada yang ditahan' }}
                </x-stat-card>
            </div>

            @include('dashboard.partials.latest-sales', ['emptyMessage' => 'Belum ada transaksi di shift ini.'])
        </div>
    @endif
</x-app-layout>
