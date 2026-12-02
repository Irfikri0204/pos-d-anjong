<x-app-layout :title="$product->name">
    <x-slot name="header">
        <x-page-header :title="$product->name" :subtitle="$product->sku.' · '.$product->category->name" :back="route('products.index')">
            <x-slot name="actions">
                @can('products.manage')
                    <a href="{{ route('products.labels.create', ['produk' => [$product->id]]) }}" class="btn-secondary">
                        <x-heroicon-o-qr-code class="h-4 w-4" /> Cetak Label
                    </a>
                    <a href="{{ route('products.edit', $product) }}" class="btn-primary">
                        <x-heroicon-o-pencil-square class="h-4 w-4" /> Ubah
                    </a>
                @endcan
                @can('master-data.delete')
                    <x-delete-button :action="route('products.destroy', $product)" label="Hapus" title="Hapus produk?"
                                     message="Produk {{ $product->name }} akan dihapus dari daftar. Riwayat penjualan & kartu stok tetap tersimpan, dan produk bisa dipulihkan." />
                @endcan
            </x-slot>
        </x-page-header>
    </x-slot>

    @php
        $outOfStock = (float) $product->stock <= 0;
        $low = $product->isLowStock();
    @endphp

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <div class="card">
                <div class="card-body flex flex-col gap-6 sm:flex-row">
                    <div class="flex h-40 w-40 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                        @if ($product->image_url)
                            <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="h-full w-full object-cover">
                        @else
                            <x-heroicon-o-photo class="h-12 w-12 text-slate-300" />
                        @endif
                    </div>

                    <dl class="grid flex-1 gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-slate-500">SKU</dt>
                            <dd class="font-mono font-medium text-slate-800">{{ $product->sku }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">Barcode</dt>
                            <dd class="font-mono font-medium text-slate-800">{{ $product->barcode ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">Kategori</dt>
                            <dd class="font-medium text-slate-800">{{ $product->category->name }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">Satuan</dt>
                            <dd class="font-medium text-slate-800">{{ $product->unit->name }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">Status</dt>
                            <dd>
                                @if ($product->is_active)
                                    <span class="badge-success">Aktif</span>
                                @else
                                    <span class="badge-muted">Nonaktif</span>
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">Terakhir diubah</dt>
                            <dd class="font-medium text-slate-800">{{ tanggal($product->updated_at) }}</dd>
                        </div>
                    </dl>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div class="card card-body">
                    <p class="text-xs font-medium uppercase text-slate-500">Harga Beli</p>
                    <p class="mt-1 text-lg font-semibold text-slate-800">{{ rupiah($product->cost_price) }}</p>
                </div>
                <div class="card card-body">
                    <p class="text-xs font-medium uppercase text-slate-500">Harga Jual</p>
                    <p class="mt-1 text-lg font-semibold text-primary-700">{{ rupiah($product->selling_price) }}</p>
                </div>
                <div class="card card-body">
                    <p class="text-xs font-medium uppercase text-slate-500">Margin</p>
                    <p @class(['mt-1 text-lg font-semibold', 'text-red-600' => $product->margin < 0, 'text-green-600' => $product->margin >= 0])>
                        {{ rupiah($product->margin) }}
                    </p>
                    @if ((float) $product->cost_price > 0)
                        <p class="text-xs text-slate-500">{{ angka($product->margin / (float) $product->cost_price * 100, 1) }}% dari harga beli</p>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Pergerakan Stok Terakhir</h2>
                    @if (Route::has('stock-cards.show'))
                        @can('stock-card.view')
                            <a href="{{ route('stock-cards.show', $product) }}" class="text-sm font-medium text-primary-600 hover:underline">Lihat kartu stok</a>
                        @endcan
                    @endif
                </div>
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Jenis</th>
                                <th class="text-right">Qty</th>
                                <th class="text-right">Stok Akhir</th>
                                <th>Oleh</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($movements as $movement)
                                <tr>
                                    <td class="whitespace-nowrap">{{ tanggal($movement->created_at) }}</td>
                                    <td><span class="{{ $movement->type->badgeClass() }}">{{ $movement->type->label() }}</span></td>
                                    <td @class(['text-right font-medium', 'text-green-600' => $movement->qty > 0, 'text-red-600' => $movement->qty < 0])>
                                        {{ $movement->qty > 0 ? '+' : '' }}{{ qty($movement->qty) }}
                                    </td>
                                    <td class="text-right">{{ qty($movement->stock_after) }}</td>
                                    <td>{{ $movement->user?->name ?? '-' }}</td>
                                    <td class="text-slate-500">{{ $movement->notes ?: '-' }}</td>
                                </tr>
                            @empty
                                <x-table.empty colspan="6" message="Belum ada pergerakan stok." />
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <div @class(['card card-body border-l-4', 'border-l-red-500' => $outOfStock, 'border-l-amber-500' => ! $outOfStock && $low, 'border-l-green-500' => ! $outOfStock && ! $low])>
                <p class="text-xs font-medium uppercase text-slate-500">Stok Saat Ini</p>
                <p class="mt-1 text-3xl font-bold text-slate-800">{{ qty($product->stock) }} <span class="text-base font-medium text-slate-500">{{ $product->unit->name }}</span></p>
                <p class="mt-1 text-sm text-slate-500">Stok minimum: {{ qty($product->min_stock) }}</p>
                @if ($outOfStock)
                    <p class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">Stok habis — produk tidak bisa dijual.</p>
                @elseif ($low)
                    <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-700">Stok menipis, segera lakukan pembelian.</p>
                @endif
                <p class="mt-3 text-sm text-slate-500">Nilai persediaan: <span class="font-medium text-slate-700">{{ rupiah((float) $product->stock * (float) $product->cost_price) }}</span></p>
            </div>

            @if ($barcodeSvg)
                <div class="card">
                    <div class="card-header"><h2 class="card-title">Barcode</h2></div>
                    <div class="card-body text-center">
                        <div class="mx-auto inline-block max-w-full [&>svg]:h-16 [&>svg]:max-w-full">{!! $barcodeSvg !!}</div>
                        <p class="mt-2 font-mono tracking-widest text-slate-700">{{ $product->barcode }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ \App\Support\ProductCode::isValidEan13($product->barcode) ? 'EAN-13' : 'Code 128' }}</p>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
