<x-app-layout title="Penyesuaian Stok Baru">
    <x-slot name="header">
        <x-page-header title="Penyesuaian Stok Baru" subtitle="Isi stok fisik hasil hitung. Selisih dicatat otomatis ke kartu stok." :back="route('stock-adjustments.index')" />
    </x-slot>

    <form method="POST" action="{{ route('stock-adjustments.store') }}" class="grid gap-6 xl:grid-cols-4"
          x-data="{ busy: false }" x-on:submit="busy = true">
        @csrf

        <div class="xl:col-span-3">
            <livewire:stock-adjustment-items :old-items="old('items', [])" :server-errors="$errors->getMessages()" :preselected="$preselected" />
        </div>

        <div class="space-y-6">
            <div class="card card-body space-y-4">
                <x-form.field name="notes" label="Catatan" hint="Wajib diisi bila ada alasan 'Lainnya'.">
                    <textarea id="notes" name="notes" rows="4" class="form-input" maxlength="1000"
                              placeholder="mis. Stock opname akhir bulan rak minuman">{{ old('notes') }}</textarea>
                </x-form.field>
            </div>

            <div class="rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800">
                Selisih dihitung dari stok sistem <b>saat disimpan</b>. Jika ada penjualan selama Anda menghitung,
                stok sistem bisa berbeda dari yang tampil di layar.
            </div>

            <div class="flex gap-2">
                <a href="{{ route('stock-adjustments.index') }}" class="btn-secondary flex-1">Batal</a>
                <button type="submit" class="btn-primary flex-1" :disabled="busy">
                    <x-heroicon-o-check class="h-4 w-4" />
                    <span x-text="busy ? 'Menyimpan...' : 'Simpan'"></span>
                </button>
            </div>
        </div>
    </form>
</x-app-layout>
