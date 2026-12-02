<x-app-layout title="Kartu Stok">
    <x-slot name="header">
        <x-page-header title="Kartu Stok" subtitle="Pilih produk untuk melihat riwayat stok masuk, keluar, retur, dan penyesuaian." />
    </x-slot>

    <livewire:tables.stock-card-table />
</x-app-layout>
