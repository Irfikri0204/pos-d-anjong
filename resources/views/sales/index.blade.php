<x-app-layout title="Riwayat Penjualan">
    <x-slot name="header">
        <x-page-header title="Riwayat Penjualan"
                       :subtitle="auth()->user()->can('sales.view-all') ? 'Semua transaksi penjualan.' : 'Transaksi yang Anda layani.'">
            <x-slot name="actions">
                @can('sales.return')
                    <a href="{{ route('returns.create') }}" class="btn-secondary">
                        <x-heroicon-o-arrow-uturn-left class="h-4 w-4" /> Retur Penjualan
                    </a>
                @endcan
                @can('pos.access')
                    <a href="{{ route('pos.index') }}" class="btn-primary">
                        <x-heroicon-o-shopping-cart class="h-4 w-4" /> Layar Kasir
                    </a>
                @endcan
            </x-slot>
        </x-page-header>
    </x-slot>

    <livewire:tables.sale-table />
</x-app-layout>
