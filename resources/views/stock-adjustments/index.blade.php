<x-app-layout title="Penyesuaian Stok">
    <x-slot name="header">
        <x-page-header title="Penyesuaian Stok" subtitle="Stock opname & koreksi stok: samakan stok sistem dengan stok fisik.">
            <x-slot name="actions">
                <a href="{{ route('stock-adjustments.create') }}" class="btn-primary">
                    <x-heroicon-o-plus class="h-4 w-4" /> Penyesuaian Baru
                </a>
            </x-slot>
        </x-page-header>
    </x-slot>

    <livewire:tables.stock-adjustment-table />
</x-app-layout>
