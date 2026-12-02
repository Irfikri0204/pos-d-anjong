<x-app-layout title="Manajemen User">
    <x-slot name="header">
        <x-page-header title="Manajemen User" subtitle="Akun, role, dan akses pengguna aplikasi.">
            <x-slot name="actions">
                <a href="{{ route('users.create') }}" class="btn-primary"><x-heroicon-o-plus class="h-4 w-4" /> Tambah User</a>
            </x-slot>
        </x-page-header>
    </x-slot>

    <livewire:tables.user-table />
</x-app-layout>
