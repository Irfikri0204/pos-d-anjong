@php
    $editing = $product->exists;
    $unitDecimals = $units->mapWithKeys(fn ($u) => [$u->id => $u->allow_decimal]);
@endphp

<x-app-layout :title="$editing ? 'Ubah Produk' : 'Tambah Produk'">
    <x-slot name="header">
        <x-page-header :title="$editing ? 'Ubah Produk' : 'Tambah Produk'"
                       :subtitle="$editing ? $product->name : 'Kosongkan SKU / barcode untuk dibuat otomatis.'"
                       :back="$editing ? route('products.show', $product) : route('products.index')" />
    </x-slot>

    <form method="POST" enctype="multipart/form-data"
          action="{{ $editing ? route('products.update', $product) : route('products.store') }}"
          x-data="productForm({
              cost: @js((string) old('cost_price', $editing ? (float) $product->cost_price : '')),
              price: @js((string) old('selling_price', $editing ? (float) $product->selling_price : '')),
              categoryId: @js((string) old('category_id', $product->category_id)),
              unitId: @js((string) old('unit_id', $product->unit_id)),
              sku: @js(old('sku', $product->sku)),
              barcode: @js(old('barcode', $product->barcode)),
              imageUrl: @js($product->image_url),
              unitDecimals: @js($unitDecimals),
              codesUrl: @js(route('products.codes')),
          })"
          class="grid gap-6 xl:grid-cols-3">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <div class="space-y-6 xl:col-span-2">
            {{-- Informasi produk --}}
            <div class="card">
                <div class="card-header"><h2 class="card-title">Informasi Produk</h2></div>
                <div class="card-body grid gap-5 sm:grid-cols-2">
                    <x-form.field name="name" label="Nama Produk" required class="sm:col-span-2">
                        <input id="name" name="name" type="text" class="form-input" maxlength="255" required autofocus
                               value="{{ old('name', $product->name) }}" placeholder="mis. Indomie Goreng Original">
                    </x-form.field>

                    <x-form.field name="category_id" label="Kategori" required>
                        <select id="category_id" name="category_id" class="form-input" required x-model="categoryId">
                            <option value="">— Pilih kategori —</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }} ({{ $category->code }})</option>
                            @endforeach
                        </select>
                    </x-form.field>

                    <x-form.field name="unit_id" label="Satuan" required>
                        <select id="unit_id" name="unit_id" class="form-input" required x-model="unitId">
                            <option value="">— Pilih satuan —</option>
                            @foreach ($units as $unit)
                                <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                            @endforeach
                        </select>
                    </x-form.field>

                    <x-form.field name="sku" label="SKU" :hint="$editing ? null : 'Kosongkan untuk otomatis sesuai kode kategori.'">
                        <div class="flex gap-2">
                            <input id="sku" name="sku" type="text" class="form-input font-mono uppercase" maxlength="50"
                                   x-model="sku" placeholder="Otomatis" @if ($editing) required @endif>
                            <button type="button" class="btn-secondary shrink-0" x-on:click="generate('sku')" :disabled="!categoryId || loading"
                                    title="Generate SKU dari kategori">
                                <x-heroicon-o-arrow-path class="h-4 w-4" />
                            </button>
                        </div>
                    </x-form.field>

                    <x-form.field name="barcode" label="Barcode" hint="Scan barcode pabrik, atau kosongkan untuk EAN-13 otomatis.">
                        <div class="flex gap-2">
                            <input id="barcode" name="barcode" type="text" class="form-input font-mono" maxlength="50"
                                   x-model="barcode" placeholder="Otomatis (EAN-13)" x-on:keydown.enter.prevent>
                            <button type="button" class="btn-secondary shrink-0" x-on:click="generate('barcode')" :disabled="loading"
                                    title="Generate barcode EAN-13">
                                <x-heroicon-o-arrow-path class="h-4 w-4" />
                            </button>
                        </div>
                    </x-form.field>
                </div>
            </div>

            {{-- Harga --}}
            <div class="card">
                <div class="card-header"><h2 class="card-title">Harga</h2></div>
                <div class="card-body grid gap-5 sm:grid-cols-3">
                    <x-form.field name="cost_price" label="Harga Beli (Rp)" required>
                        <input id="cost_price" name="cost_price" type="number" min="0" step="any" class="form-input" required
                               inputmode="numeric" x-model="cost" placeholder="0">
                    </x-form.field>

                    <x-form.field name="selling_price" label="Harga Jual (Rp)" required>
                        <input id="selling_price" name="selling_price" type="number" min="0" step="any" class="form-input" required
                               inputmode="numeric" x-model="price" placeholder="0">
                    </x-form.field>

                    <div>
                        <span class="form-label">Margin</span>
                        <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm">
                            <span class="font-semibold" :class="margin < 0 ? 'text-red-600' : 'text-green-600'" x-text="rupiah(margin)"></span>
                            <span class="text-slate-500" x-show="cost > 0" x-text="'(' + marginPercent + '%)'"></span>
                        </div>
                    </div>

                    <p x-show="price !== '' && cost !== '' && Number(price) < Number(cost)" x-cloak
                       class="flex items-start gap-2 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-700 sm:col-span-3">
                        <x-heroicon-o-exclamation-triangle class="mt-0.5 h-4 w-4 shrink-0" />
                        Harga jual lebih rendah dari harga beli. Produk tetap bisa disimpan, tetapi akan dijual rugi.
                    </p>
                </div>
            </div>

            {{-- Stok --}}
            <div class="card">
                <div class="card-header"><h2 class="card-title">Stok</h2></div>
                <div class="card-body grid gap-5 sm:grid-cols-2">
                    @if ($editing)
                        <div>
                            <span class="form-label">Stok Saat Ini</span>
                            <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-semibold">
                                {{ qty($product->stock) }} {{ $product->unit?->name }}
                            </div>
                            <p class="mt-1 text-xs text-slate-500">Stok diubah lewat Pembelian atau Penyesuaian Stok agar tercatat di kartu stok.</p>
                        </div>
                    @else
                        <x-form.field name="initial_stock" label="Stok Awal" hint="Dicatat di kartu stok sebagai Stok Awal.">
                            <input id="initial_stock" name="initial_stock" type="number" min="0" :step="decimalUnit ? '0.01' : '1'"
                                   class="form-input" value="{{ old('initial_stock', 0) }}">
                        </x-form.field>
                    @endif

                    <x-form.field name="min_stock" label="Stok Minimum" hint="Notifikasi muncul bila stok ≤ angka ini.">
                        <input id="min_stock" name="min_stock" type="number" min="0" :step="decimalUnit ? '0.01' : '1'"
                               class="form-input" value="{{ old('min_stock', $editing ? (float) $product->min_stock : 0) }}">
                    </x-form.field>
                </div>
            </div>
        </div>

        <div class="space-y-6">
            {{-- Foto --}}
            <div class="card">
                <div class="card-header"><h2 class="card-title">Foto Produk</h2></div>
                <div class="card-body space-y-3">
                    <div class="flex aspect-square items-center justify-center overflow-hidden rounded-lg border border-dashed border-slate-300 bg-slate-50">
                        <template x-if="preview">
                            <img :src="preview" alt="Pratinjau foto" class="h-full w-full object-cover">
                        </template>
                        <template x-if="!preview">
                            <div class="text-center text-slate-400">
                                <x-heroicon-o-photo class="mx-auto h-12 w-12" />
                                <p class="mt-1 text-xs">Belum ada foto</p>
                            </div>
                        </template>
                    </div>
                    <input type="file" name="image" accept="image/jpeg,image/png,image/webp" x-ref="image"
                           x-on:change="pick($event)"
                           class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-primary-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-primary-700 hover:file:bg-primary-100">
                    <p class="text-xs text-slate-500">JPG, PNG, atau WEBP. Maks. 2 MB.</p>
                    @error('image')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                    @if ($editing && $product->image)
                        <label class="flex items-center gap-2 text-sm text-slate-600">
                            <input type="checkbox" name="remove_image" value="1" x-model="removeImage"
                                   class="rounded border-slate-300 text-red-600 focus:ring-red-500">
                            Hapus foto saat ini
                        </label>
                    @endif
                </div>
            </div>

            {{-- Status --}}
            <div class="card card-body">
                <label class="flex items-start gap-3">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" class="mt-0.5 rounded border-slate-300 text-primary-600 focus:ring-primary-500"
                           @checked(old('is_active', $editing ? $product->is_active : true))>
                    <span>
                        <span class="block text-sm font-medium text-slate-700">Produk aktif</span>
                        <span class="block text-xs text-slate-500">Produk nonaktif tidak muncul di layar kasir.</span>
                    </span>
                </label>
            </div>

            <div class="flex gap-2">
                <a href="{{ $editing ? route('products.show', $product) : route('products.index') }}" class="btn-secondary flex-1">Batal</a>
                <button type="submit" class="btn-primary flex-1"><x-heroicon-o-check class="h-4 w-4" /> Simpan</button>
            </div>
        </div>
    </form>

    @push('scripts')
        <script>
            function productForm(config) {
                return {
                    ...config,
                    loading: false,
                    preview: config.imageUrl,
                    removeImage: false,
                    get margin() {
                        return (Number(this.price) || 0) - (Number(this.cost) || 0);
                    },
                    get marginPercent() {
                        const cost = Number(this.cost) || 0;
                        return cost > 0 ? (this.margin / cost * 100).toLocaleString('id-ID', { maximumFractionDigits: 1 }) : 0;
                    },
                    get decimalUnit() {
                        return Boolean(this.unitDecimals[this.unitId]);
                    },
                    rupiah(n) {
                        const sign = n < 0 ? '-' : '';
                        return sign + 'Rp ' + Math.abs(Math.round(n)).toLocaleString('id-ID');
                    },
                    pick(event) {
                        const file = event.target.files[0];
                        this.preview = file ? URL.createObjectURL(file) : config.imageUrl;
                    },
                    async generate(field) {
                        this.loading = true;
                        try {
                            const url = new URL(this.codesUrl);
                            if (this.categoryId) url.searchParams.set('category_id', this.categoryId);
                            const res = await fetch(url, { headers: { Accept: 'application/json' } });
                            if (!res.ok) throw new Error();
                            const data = await res.json();
                            if (field === 'sku' && data.sku) this.sku = data.sku;
                            if (field === 'barcode') this.barcode = data.barcode;
                        } catch (e) {
                            window.toast('Gagal membuat kode otomatis. Coba lagi.', 'error');
                        } finally {
                            this.loading = false;
                        }
                    },
                };
            }
        </script>
    @endpush
</x-app-layout>
