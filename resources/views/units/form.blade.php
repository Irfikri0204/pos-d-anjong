@php($editing = $unit->exists)

<x-app-layout :title="$editing ? 'Ubah Satuan' : 'Tambah Satuan'">
    <x-slot name="header">
        <x-page-header :title="$editing ? 'Ubah Satuan' : 'Tambah Satuan'" :back="route('units.index')" />
    </x-slot>

    <form method="POST" action="{{ $editing ? route('units.update', $unit) : route('units.store') }}" class="card max-w-2xl">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <div class="card-body space-y-5">
            <x-form.field name="name" label="Nama Satuan" required>
                <input id="name" name="name" type="text" class="form-input" maxlength="50" required autofocus
                       value="{{ old('name', $unit->name) }}" placeholder="mis. Pcs, Box, Kg">
            </x-form.field>

            <x-form.field name="description" label="Deskripsi">
                <input id="description" name="description" type="text" class="form-input" maxlength="255"
                       value="{{ old('description', $unit->description) }}">
            </x-form.field>

            <label class="flex items-start gap-3 rounded-lg border border-slate-200 p-3">
                <input type="hidden" name="allow_decimal" value="0">
                <input type="checkbox" name="allow_decimal" value="1" class="mt-0.5 rounded border-slate-300 text-primary-600 focus:ring-primary-500"
                       @checked(old('allow_decimal', $unit->allow_decimal))>
                <span>
                    <span class="block text-sm font-medium text-slate-700">Boleh qty pecahan</span>
                    <span class="block text-xs text-slate-500">Aktifkan untuk barang curah/timbang, mis. 1,5 kg atau 0,25 liter.</span>
                </span>
            </label>
        </div>

        <div class="flex justify-end gap-2 border-t border-slate-200 px-5 py-4">
            <a href="{{ route('units.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary"><x-heroicon-o-check class="h-4 w-4" /> Simpan</button>
        </div>
    </form>
</x-app-layout>
