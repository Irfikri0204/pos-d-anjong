@php
    $logoUrl = $settings['store_logo'] ? Storage::disk('public')->url($settings['store_logo']) : null;
    // Checkbox yang tidak dicentang tidak terkirim, jadi old() hanya dipakai bila form pernah dikirim.
    $checked = fn (string $key) => old('_token') ? (bool) old($key) : $settings[$key];
@endphp

<x-app-layout title="Pengaturan Toko">
    <x-slot name="header">
        <x-page-header title="Pengaturan Toko" subtitle="Profil toko, struk, pajak, nomor invoice, dan poin member." />
    </x-slot>

    <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="max-w-5xl space-y-6"
          x-data="{ preview: @js($logoUrl), remove: false, tax: @js($checked('tax_enabled')), points: @js($checked('points_enabled')), prefix: @js(old('invoice_prefix', $settings['invoice_prefix'])) }">
        @csrf
        @method('PUT')

        <div class="card">
            <div class="card-header"><h2 class="card-title">Profil Toko</h2></div>
            <div class="card-body grid gap-5 sm:grid-cols-3">
                <div>
                    <span class="form-label">Logo</span>
                    <div class="flex h-32 items-center justify-center overflow-hidden rounded-lg border border-dashed border-slate-300 bg-slate-50">
                        <template x-if="preview && !remove"><img :src="preview" alt="Logo toko" class="h-full w-full object-contain p-2"></template>
                        <template x-if="!preview || remove"><span class="text-xs text-slate-400">Belum ada logo</span></template>
                    </div>
                    <input type="file" name="logo" accept="image/jpeg,image/png,image/webp" aria-label="Pilih logo"
                           x-on:change="if ($event.target.files[0]) { preview = URL.createObjectURL($event.target.files[0]); remove = false }"
                           class="mt-2 block w-full text-xs text-slate-600 file:mr-2 file:rounded-lg file:border-0 file:bg-primary-50 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-primary-700">
                    <p class="mt-1 text-xs text-slate-500">JPG, PNG, atau WEBP. Maks. 1 MB.</p>
                    @error('logo') <p class="form-error">{{ $message }}</p> @enderror
                    @if ($logoUrl)
                        <label class="mt-2 flex items-center gap-2 text-sm text-slate-600">
                            <input type="checkbox" name="remove_logo" value="1" x-model="remove" class="rounded border-slate-300 text-red-600 focus:ring-red-500"> Hapus logo
                        </label>
                    @endif
                </div>

                <div class="space-y-5 sm:col-span-2">
                    <x-form.field name="store_name" label="Nama Toko" required>
                        <input id="store_name" name="store_name" type="text" class="form-input" maxlength="100" required value="{{ old('store_name', $settings['store_name']) }}">
                    </x-form.field>
                    <x-form.field name="store_address" label="Alamat">
                        <input id="store_address" name="store_address" type="text" class="form-input" maxlength="255" value="{{ old('store_address', $settings['store_address']) }}">
                    </x-form.field>
                    <x-form.field name="store_phone" label="Telepon">
                        <input id="store_phone" name="store_phone" type="tel" class="form-input" maxlength="30" value="{{ old('store_phone', $settings['store_phone']) }}">
                    </x-form.field>
                </div>
            </div>
        </div>

        <div class="grid items-start gap-6 lg:grid-cols-2">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Struk & Invoice</h2></div>
                <div class="card-body space-y-5">
                    <x-form.field name="receipt_paper" label="Ukuran Kertas Struk" required>
                        <select id="receipt_paper" name="receipt_paper" class="form-input">
                            @foreach (['58' => '58 mm (kecil)', '80' => '80 mm (standar)'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('receipt_paper', $settings['receipt_paper']) == $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </x-form.field>
                    <x-form.field name="receipt_footer" label="Footer Struk">
                        <textarea id="receipt_footer" name="receipt_footer" rows="3" maxlength="500" class="form-input">{{ old('receipt_footer', $settings['receipt_footer']) }}</textarea>
                    </x-form.field>
                    <x-form.field name="invoice_prefix" label="Prefix Nomor Invoice" required>
                        <input id="invoice_prefix" name="invoice_prefix" type="text" class="form-input font-mono uppercase" minlength="2" maxlength="10" required x-model="prefix">
                        <p class="mt-1 text-xs text-slate-500">Contoh: <span class="font-mono" x-text="prefix.toUpperCase() + '-{{ now()->format('Ymd') }}-0001'"></span>. Hanya berlaku untuk transaksi baru.</p>
                    </x-form.field>
                </div>
            </div>

            <div class="space-y-6">
                <div class="card">
                    <div class="card-header"><h2 class="card-title">Pajak (PPN)</h2></div>
                    <div class="card-body space-y-4">
                        <label class="flex items-center gap-3 text-sm font-medium text-slate-700">
                            <input type="checkbox" name="tax_enabled" value="1" x-model="tax" class="rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                            Kenakan PPN pada setiap penjualan
                        </label>
                        <x-form.field name="tax_rate" label="Persentase (%)" hint="Ditambahkan di atas harga jual setelah diskon.">
                            <input id="tax_rate" name="tax_rate" type="number" min="0" max="100" step="0.01" class="form-input read-only:bg-slate-100 read-only:text-slate-500" :readonly="!tax"
                                   value="{{ old('tax_rate', $settings['tax_rate']) }}">
                        </x-form.field>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h2 class="card-title">Poin Member</h2></div>
                    <div class="card-body space-y-4">
                        <label class="flex items-center gap-3 text-sm font-medium text-slate-700">
                            <input type="checkbox" name="points_enabled" value="1" x-model="points" class="rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                            Beri poin ke pelanggan terdaftar
                        </label>
                        <x-form.field name="points_per_amount" label="1 poin untuk setiap belanja (Rp)">
                            <input id="points_per_amount" name="points_per_amount" type="number" min="100" step="1" class="form-input read-only:bg-slate-100 read-only:text-slate-500" :readonly="!points"
                                   value="{{ old('points_per_amount', $settings['points_per_amount']) }}">
                        </x-form.field>
                    </div>
                </div>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="btn-primary"><x-heroicon-o-check class="h-4 w-4" /> Simpan Pengaturan</button>
        </div>
    </form>
</x-app-layout>
