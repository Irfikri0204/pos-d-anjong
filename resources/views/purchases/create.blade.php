<x-app-layout title="Pembelian Baru">
    <x-slot name="header">
        <x-page-header title="Pembelian Baru" subtitle="Catat barang masuk dari supplier." :back="route('purchases.index')" />
    </x-slot>

    <form method="POST" action="{{ route('purchases.store') }}" class="grid gap-6 xl:grid-cols-3"
          x-data="{ busy: false }" x-on:submit="busy = true">
        @csrf

        <div class="xl:col-span-2">
            <livewire:purchase-items :old-items="old('items', [])" :server-errors="$errors->getMessages()" />
        </div>

        <div class="space-y-6">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Informasi Pembelian</h2></div>
                <div class="card-body space-y-4">
                    <x-form.field name="supplier_id" label="Supplier" required>
                        <select id="supplier_id" name="supplier_id" class="form-input" required>
                            <option value="">— Pilih supplier —</option>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}" @selected(old('supplier_id') == $supplier->id)>{{ $supplier->name }}</option>
                            @endforeach
                        </select>
                        @if ($suppliers->isEmpty())
                            <p class="mt-1 text-xs text-amber-600">
                                Belum ada supplier.
                                @can('suppliers.manage')
                                    <a href="{{ route('suppliers.create') }}" class="underline">Tambah supplier</a>
                                @endcan
                            </p>
                        @endif
                    </x-form.field>

                    <x-form.field name="purchase_date" label="Tanggal Pembelian" required>
                        <input id="purchase_date" name="purchase_date" type="date" class="form-input" required
                               max="{{ now()->toDateString() }}" value="{{ old('purchase_date', now()->toDateString()) }}">
                    </x-form.field>

                    <x-form.field name="reference_number" label="No. Faktur / Nota Supplier">
                        <input id="reference_number" name="reference_number" type="text" class="form-input" maxlength="100"
                               value="{{ old('reference_number') }}" placeholder="Opsional">
                    </x-form.field>

                    <x-form.field name="notes" label="Catatan">
                        <textarea id="notes" name="notes" rows="3" class="form-input" maxlength="1000">{{ old('notes') }}</textarea>
                    </x-form.field>
                </div>
            </div>

            <div class="rounded-lg bg-primary-50 px-4 py-3 text-sm text-primary-800">
                Setelah disimpan, stok bertambah dan <b>harga beli produk diperbarui</b> sesuai harga di pembelian ini.
                Pembelian tidak dapat diubah; koreksi dilakukan lewat Penyesuaian Stok.
            </div>

            <div class="flex gap-2">
                <a href="{{ route('purchases.index') }}" class="btn-secondary flex-1">Batal</a>
                <button type="submit" class="btn-primary flex-1" :disabled="busy">
                    <x-heroicon-o-check class="h-4 w-4" />
                    <span x-text="busy ? 'Menyimpan...' : 'Simpan Pembelian'"></span>
                </button>
            </div>
        </div>
    </form>
</x-app-layout>
