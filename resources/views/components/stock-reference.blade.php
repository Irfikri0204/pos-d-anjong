@props(['movement'])

{{-- Link ke dokumen sumber pergerakan stok (pembelian, penyesuaian, penjualan, retur). --}}
@php
    $ref = $movement->reference;
    [$label, $url] = match (true) {
        $ref instanceof \App\Models\Purchase => [$ref->purchase_number, route('purchases.show', $ref)],
        $ref instanceof \App\Models\StockAdjustment => [$ref->adjustment_number, route('stock-adjustments.show', $ref->adjustment_number)],
        $ref instanceof \App\Models\Sale => [$ref->invoice_number, Route::has('sales.show') ? route('sales.show', $ref) : null],
        $ref instanceof \App\Models\SaleReturn => [$ref->return_number, Route::has('returns.show') ? route('returns.show', $ref) : null],
        default => [null, null],
    };
@endphp

@if ($label && $url)
    <a href="{{ $url }}" class="font-mono text-xs text-primary-600 hover:underline">{{ $label }}</a>
@elseif ($label)
    <span class="font-mono text-xs">{{ $label }}</span>
@else
    <span class="text-slate-400">-</span>
@endif
