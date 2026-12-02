@php($editing = $supplier->exists)

<x-app-layout :title="$editing ? 'Ubah Supplier' : 'Tambah Supplier'">
    <x-slot name="header">
        <x-page-header :title="$editing ? 'Ubah Supplier' : 'Tambah Supplier'" :back="route('suppliers.index')" />
    </x-slot>

    <form method="POST" action="{{ $editing ? route('suppliers.update', $supplier) : route('suppliers.store') }}" class="card max-w-3xl">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <div class="card-body grid gap-5 sm:grid-cols-2">
            <x-form.field name="name" label="Nama Supplier" required class="sm:col-span-2">
                <input id="name" name="name" type="text" class="form-input" maxlength="150" required autofocus
                       value="{{ old('name', $supplier->name) }}" placeholder="mis. CV Maju Jaya">
            </x-form.field>

            <x-form.field name="contact_person" label="Nama Kontak">
                <input id="contact_person" name="contact_person" type="text" class="form-input" maxlength="100"
                       value="{{ old('contact_person', $supplier->contact_person) }}">
            </x-form.field>

            <x-form.field name="phone" label="Telepon">
                <input id="phone" name="phone" type="tel" class="form-input" maxlength="30" inputmode="tel"
                       value="{{ old('phone', $supplier->phone) }}" placeholder="0812-xxxx-xxxx">
            </x-form.field>

            <x-form.field name="email" label="Email" class="sm:col-span-2">
                <input id="email" name="email" type="email" class="form-input" maxlength="150"
                       value="{{ old('email', $supplier->email) }}">
            </x-form.field>

            <x-form.field name="address" label="Alamat" class="sm:col-span-2">
                <textarea id="address" name="address" rows="3" class="form-input" maxlength="500">{{ old('address', $supplier->address) }}</textarea>
            </x-form.field>
        </div>

        <div class="flex justify-end gap-2 border-t border-slate-200 px-5 py-4">
            <a href="{{ route('suppliers.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary"><x-heroicon-o-check class="h-4 w-4" /> Simpan</button>
        </div>
    </form>
</x-app-layout>
