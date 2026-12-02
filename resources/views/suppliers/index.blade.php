<x-app-layout title="Supplier">
    <x-slot name="header">
        <x-page-header title="Supplier" subtitle="Pemasok barang untuk pembelian / stok masuk.">
            <x-slot name="actions">
                <a href="{{ route('suppliers.create') }}" class="btn-primary">
                    <x-heroicon-o-plus class="h-4 w-4" /> Tambah Supplier
                </a>
            </x-slot>
        </x-page-header>
    </x-slot>

    <livewire:tables.supplier-table />
</x-app-layout>
