<x-app-layout title="Produk">
    <x-slot name="header">
        <x-page-header title="Produk" subtitle="Daftar barang, harga, dan stok.">
            <x-slot name="actions">
                @can('products.manage')
                    <a href="{{ route('products.labels.create') }}" class="btn-secondary">
                        <x-heroicon-o-qr-code class="h-4 w-4" /> Cetak Label
                    </a>
                    <a href="{{ route('products.import.create') }}" class="btn-secondary">
                        <x-heroicon-o-arrow-up-tray class="h-4 w-4" /> Import
                    </a>
                    <a href="{{ route('products.create') }}" class="btn-primary">
                        <x-heroicon-o-plus class="h-4 w-4" /> Tambah Produk
                    </a>
                @endcan
            </x-slot>
        </x-page-header>
    </x-slot>

    <livewire:tables.product-table />
</x-app-layout>
