<x-app-layout title="Satuan">
    <x-slot name="header">
        <x-page-header title="Satuan" subtitle="Satuan jual produk (pcs, botol, kg, liter, dll.).">
            <x-slot name="actions">
                <a href="{{ route('units.create') }}" class="btn-primary">
                    <x-heroicon-o-plus class="h-4 w-4" /> Tambah Satuan
                </a>
            </x-slot>
        </x-page-header>
    </x-slot>

    <livewire:tables.unit-table />
</x-app-layout>
