<x-app-layout title="Cetak Label Barcode">
    <x-slot name="header">
        <x-page-header title="Cetak Label Barcode" subtitle="Pilih produk dan jumlah label, lalu cetak ke PDF (kertas A4)." :back="route('products.index')" />
    </x-slot>

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <livewire:product-label-picker :preselected="$preselected" />
</x-app-layout>
