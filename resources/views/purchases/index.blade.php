<x-app-layout title="Pembelian">
    <x-slot name="header">
        <x-page-header title="Pembelian / Stok Masuk" subtitle="Barang masuk dari supplier menambah stok dan memperbarui harga beli.">
            <x-slot name="actions">
                <a href="{{ route('purchases.create') }}" class="btn-primary">
                    <x-heroicon-o-plus class="h-4 w-4" /> Pembelian Baru
                </a>
            </x-slot>
        </x-page-header>
    </x-slot>

    <livewire:tables.purchase-table />
</x-app-layout>
