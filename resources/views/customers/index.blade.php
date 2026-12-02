<x-app-layout title="Pelanggan">
    <x-slot name="header">
        <x-page-header title="Pelanggan" subtitle="Data pelanggan, total belanja, dan poin member.">
            <x-slot name="actions">
                <a href="{{ route('customers.create') }}" class="btn-primary">
                    <x-heroicon-o-plus class="h-4 w-4" /> Tambah Pelanggan
                </a>
            </x-slot>
        </x-page-header>
    </x-slot>

    <livewire:tables.customer-table />
</x-app-layout>
