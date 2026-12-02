<x-app-layout title="Kategori">
    <x-slot name="header">
        <x-page-header title="Kategori" subtitle="Kelompokkan produk agar mudah dicari dan dilaporkan.">
            <x-slot name="actions">
                <a href="{{ route('categories.create') }}" class="btn-primary">
                    <x-heroicon-o-plus class="h-4 w-4" /> Tambah Kategori
                </a>
            </x-slot>
        </x-page-header>
    </x-slot>

    <livewire:tables.category-table />
</x-app-layout>
