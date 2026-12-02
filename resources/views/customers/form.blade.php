@php($editing = $customer->exists)

<x-app-layout :title="$editing ? 'Ubah Pelanggan' : 'Tambah Pelanggan'">
    <x-slot name="header">
        <x-page-header :title="$editing ? 'Ubah Pelanggan' : 'Tambah Pelanggan'"
                       :back="$editing ? route('customers.show', $customer) : route('customers.index')" />
    </x-slot>

    <form method="POST" action="{{ $editing ? route('customers.update', $customer) : route('customers.store') }}" class="card max-w-2xl">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <div class="card-body grid gap-5 sm:grid-cols-2">
            <x-form.field name="name" label="Nama Pelanggan" required>
                <input id="name" name="name" type="text" class="form-input" maxlength="100" required autofocus
                       value="{{ old('name', $customer->name) }}">
            </x-form.field>

            <x-form.field name="phone" label="Nomor Telepon" required hint="Nomor unik untuk mencari pelanggan di kasir.">
                <input id="phone" name="phone" type="tel" class="form-input" maxlength="20" required inputmode="tel"
                       value="{{ old('phone', $customer->phone) }}" placeholder="08xxxxxxxxxx">
            </x-form.field>

            <x-form.field name="address" label="Alamat" class="sm:col-span-2">
                <textarea id="address" name="address" rows="3" class="form-input" maxlength="500">{{ old('address', $customer->address) }}</textarea>
            </x-form.field>
        </div>

        <div class="flex justify-end gap-2 border-t border-slate-200 px-5 py-4">
            <a href="{{ $editing ? route('customers.show', $customer) : route('customers.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary"><x-heroicon-o-check class="h-4 w-4" /> Simpan</button>
        </div>
    </form>
</x-app-layout>
