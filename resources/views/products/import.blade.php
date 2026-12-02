<x-app-layout title="Import Produk">
    <x-slot name="header">
        <x-page-header title="Import Produk dari Excel" subtitle="Tambah atau perbarui banyak produk sekaligus." :back="route('products.index')" />
    </x-slot>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            @if (session('importErrors'))
                <div class="card border-red-200">
                    <div class="card-header bg-red-50">
                        <h2 class="card-title text-red-700">Baris yang Perlu Diperbaiki</h2>
                    </div>
                    <div class="max-h-96 overflow-y-auto">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th class="w-24">Baris</th>
                                    <th>Masalah</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach (session('importErrors') as $line => $messages)
                                    <tr>
                                        <td class="font-mono">{{ $line > 0 ? $line : '-' }}</td>
                                        <td>
                                            <ul class="list-inside list-disc space-y-0.5 text-red-700">
                                                @foreach ($messages as $message)
                                                    <li>{{ $message }}</li>
                                                @endforeach
                                            </ul>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('products.import.store') }}" enctype="multipart/form-data" class="card"
                  x-data="{ name: '', busy: false }" x-on:submit="busy = true">
                @csrf
                <div class="card-header"><h2 class="card-title">Upload File</h2></div>
                <div class="card-body">
                    <label for="file"
                           class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 px-6 py-10 text-center transition hover:border-primary-400 hover:bg-primary-50">
                        <x-heroicon-o-document-arrow-up class="h-10 w-10 text-primary-500" />
                        <span class="mt-2 text-sm font-medium text-slate-700" x-text="name || 'Klik untuk memilih file'"></span>
                        <span class="mt-1 text-xs text-slate-500">.xlsx, .xls, atau .csv — maks. 5 MB, {{ angka(\App\Services\ProductImportService::MAX_ROWS) }} baris</span>
                        <input id="file" name="file" type="file" accept=".xlsx,.xls,.csv" class="sr-only" required
                               x-on:change="name = $event.target.files[0]?.name ?? ''">
                    </label>
                    @error('file')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-200 px-5 py-4">
                    <a href="{{ route('products.index') }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary" :disabled="busy">
                        <x-heroicon-o-arrow-up-tray class="h-4 w-4" />
                        <span x-text="busy ? 'Memproses...' : 'Import Sekarang'"></span>
                    </button>
                </div>
            </form>
        </div>

        <div class="card h-fit">
            <div class="card-header"><h2 class="card-title">Cara Import</h2></div>
            <div class="card-body space-y-4 text-sm text-slate-600">
                <ol class="list-inside list-decimal space-y-2">
                    <li>Download template, lalu isi sheet <b>Produk</b>.</li>
                    <li>Kategori & satuan harus sudah terdaftar (lihat sheet <b>Kategori</b> dan <b>Satuan</b>).</li>
                    <li><b>SKU yang sudah ada</b> akan memperbarui produk tersebut. SKU kosong = produk baru dengan SKU otomatis.</li>
                    <li>Kolom <b>Stok</b> hanya dipakai sebagai stok awal produk baru.</li>
                    <li>Jika ada baris yang salah, <b>tidak ada data yang disimpan</b>. Perbaiki lalu upload ulang.</li>
                </ol>
                <p class="rounded-lg bg-primary-50 px-3 py-2 text-primary-800">
                    Tips: hasil <b>Export Excel</b> di halaman Produk memakai format yang sama, jadi bisa diedit lalu di-import kembali untuk ubah harga massal.
                </p>
                <a href="{{ route('products.import.template') }}" class="btn-secondary w-full">
                    <x-heroicon-o-arrow-down-tray class="h-4 w-4" /> Download Template
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
