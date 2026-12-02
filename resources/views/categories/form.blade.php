@php($editing = $category->exists)

<x-app-layout :title="$editing ? 'Ubah Kategori' : 'Tambah Kategori'">
    <x-slot name="header">
        <x-page-header :title="$editing ? 'Ubah Kategori' : 'Tambah Kategori'" :back="route('categories.index')" />
    </x-slot>

    <form method="POST" action="{{ $editing ? route('categories.update', $category) : route('categories.store') }}" class="card max-w-2xl"
          x-data="{ name: @js(old('name', $category->name)), code: @js(old('code', $category->code)), touched: @js($editing) }">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <div class="card-body grid gap-5 sm:grid-cols-3">
            <x-form.field name="name" label="Nama Kategori" required class="sm:col-span-2">
                <input id="name" name="name" type="text" class="form-input" maxlength="100" required autofocus
                       x-model="name"
                       x-on:input="if (!touched) code = name.normalize('NFD').replace(/[^A-Za-z0-9]/g, '').substring(0, 3).toUpperCase()">
            </x-form.field>

            <x-form.field name="code" label="Kode" hint="Prefix SKU, mis. MNM → MNM-0001.">
                <input id="code" name="code" type="text" class="form-input font-mono uppercase" maxlength="10"
                       x-model="code" x-on:input="touched = true">
            </x-form.field>

            <x-form.field name="description" label="Deskripsi" class="sm:col-span-3">
                <textarea id="description" name="description" rows="3" class="form-input" maxlength="255">{{ old('description', $category->description) }}</textarea>
            </x-form.field>

            @if ($editing)
                <p class="rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-700 sm:col-span-3">
                    Mengubah kode hanya berlaku untuk SKU produk baru. SKU produk yang sudah ada tidak berubah.
                </p>
            @endif
        </div>

        <div class="flex justify-end gap-2 border-t border-slate-200 px-5 py-4">
            <a href="{{ route('categories.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary"><x-heroicon-o-check class="h-4 w-4" /> Simpan</button>
        </div>
    </form>
</x-app-layout>
