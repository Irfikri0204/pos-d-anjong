<x-app-layout title="Retur Penjualan">
    <x-slot name="header">
        <x-page-header title="Retur Penjualan" subtitle="Barang dikembalikan pelanggan: stok kembali & refund tercatat.">
            <x-slot name="actions">
                <a href="{{ route('returns.create') }}" class="btn-primary">
                    <x-heroicon-o-plus class="h-4 w-4" /> Retur Baru
                </a>
            </x-slot>
        </x-page-header>
    </x-slot>

    <livewire:tables.sale-return-table />
</x-app-layout>
