@php
    // Lebar area cetak efektif printer thermal.
    $width = $paper === '58' ? '48mm' : '72mm';
    $fontSize = $paper === '58' ? '10px' : '12px';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Struk {{ $sale->invoice_number }}</title>
    <style>
        @page { size: {{ $paper }}mm auto; margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #f1f5f9; font-family: 'Courier New', Courier, monospace; color: #000; }
        .receipt { width: {{ $width }}; margin: 12px auto; padding: 8px 0; background: #fff; font-size: {{ $fontSize }}; line-height: 1.35; }
        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: bold; }
        .big { font-size: 1.25em; }
        .line { border-top: 1px dashed #000; margin: 6px 0; }
        .row { display: flex; justify-content: space-between; gap: 6px; }
        .row > span:last-child { text-align: right; white-space: nowrap; }
        .item-name { word-break: break-word; }
        .muted { color: #333; }
        .logo { max-width: 60%; max-height: 60px; margin: 0 auto 4px; display: block; }
        .toolbar { width: {{ $width }}; margin: 12px auto 0; display: flex; gap: 6px; font-family: system-ui, sans-serif; }
        .toolbar button, .toolbar a { flex: 1; padding: 8px; border: 1px solid #cbd5e1; border-radius: 6px; background: #fff; cursor: pointer; font-size: 13px; text-align: center; color: #0f172a; text-decoration: none; }
        .toolbar button.primary { background: #2563eb; border-color: #2563eb; color: #fff; }
        .void { border: 2px solid #000; padding: 4px; margin: 6px 0; text-align: center; font-weight: bold; }
        @media print {
            body { background: #fff; }
            .receipt { margin: 0 auto; padding: 0 0 8mm; }
            .toolbar { display: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" class="primary" onclick="window.print()">Cetak</button>
        <a href="?kertas={{ $paper === '58' ? '80' : '58' }}">Kertas {{ $paper === '58' ? '80' : '58' }}mm</a>
        <button type="button" onclick="window.close()">Tutup</button>
    </div>

    <div class="receipt">
        <div class="center">
            @if ($store['store_logo'])
                <img class="logo" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($store['store_logo']) }}" alt="">
            @endif
            <div class="bold big">{{ $store['store_name'] }}</div>
            @if ($store['store_address'])<div>{{ $store['store_address'] }}</div>@endif
            @if ($store['store_phone'])<div>Telp. {{ $store['store_phone'] }}</div>@endif
        </div>

        <div class="line"></div>
        <div class="row"><span>No</span><span>{{ $sale->invoice_number }}</span></div>
        <div class="row"><span>Tanggal</span><span>{{ tanggal($sale->created_at) }}</span></div>
        <div class="row"><span>Kasir</span><span>{{ $sale->cashier->name }}</span></div>
        @if ($sale->customer)
            <div class="row"><span>Pelanggan</span><span>{{ $sale->customer->name }}</span></div>
        @endif

        @if ($sale->isVoided())
            <div class="void">*** TRANSAKSI DIBATALKAN (VOID) ***</div>
        @endif

        <div class="line"></div>
        @foreach ($sale->items as $item)
            <div class="item-name">{{ $item->product_name }}</div>
            <div class="row muted">
                <span>{{ qty($item->qty) }} x {{ rupiah($item->price, false) }}</span>
                <span>{{ rupiah($item->price * $item->qty, false) }}</span>
            </div>
            @if ((float) $item->discount > 0)
                <div class="row muted">
                    <span>&nbsp;&nbsp;Diskon{{ $item->discount_type?->value === 'percent' ? ' '.angka($item->discount_value, 1).'%' : '' }}</span>
                    <span>-{{ rupiah($item->discount, false) }}</span>
                </div>
            @endif
        @endforeach

        <div class="line"></div>
        <div class="row"><span>Subtotal</span><span>{{ rupiah($sale->subtotal, false) }}</span></div>
        @if ((float) $sale->discount_amount > 0)
            <div class="row"><span>Diskon{{ $sale->discount_type?->value === 'percent' ? ' '.angka($sale->discount_value, 1).'%' : '' }}</span><span>-{{ rupiah($sale->discount_amount, false) }}</span></div>
        @endif
        @if ((float) $sale->tax_amount > 0)
            <div class="row"><span>PPN {{ angka($sale->tax_rate, 1) }}%</span><span>{{ rupiah($sale->tax_amount, false) }}</span></div>
        @endif
        <div class="row bold big"><span>TOTAL</span><span>{{ rupiah($sale->total) }}</span></div>

        <div class="line"></div>
        @foreach ($sale->payments as $payment)
            <div class="row">
                <span>{{ $payment->method->label() }}{{ $payment->reference ? ' ('.$payment->reference.')' : '' }}</span>
                <span>{{ rupiah($payment->method->value === 'cash' ? (float) $payment->amount + (float) $sale->change_amount : $payment->amount, false) }}</span>
            </div>
        @endforeach
        <div class="row"><span>Bayar</span><span>{{ rupiah($sale->paid_amount, false) }}</span></div>
        <div class="row bold"><span>Kembali</span><span>{{ rupiah($sale->change_amount, false) }}</span></div>

        @if ((float) $sale->item_discount_total + (float) $sale->discount_amount > 0)
            <div class="center" style="margin-top:4px">Anda hemat {{ rupiah((float) $sale->item_discount_total + (float) $sale->discount_amount) }}</div>
        @endif

        @if ($sale->customer && setting('points_enabled'))
            <div class="line"></div>
            <div class="row"><span>Poin didapat</span><span>+{{ angka($sale->points_earned) }}</span></div>
            <div class="row"><span>Total poin</span><span>{{ angka($sale->customer->points) }}</span></div>
        @endif

        @if ($store['receipt_footer'])
            <div class="line"></div>
            <div class="center" style="white-space: pre-line">{{ $store['receipt_footer'] }}</div>
        @endif
        <div class="center muted" style="margin-top:6px">{{ count($sale->items) }} item · {{ qty($sale->items->sum('qty')) }} qty</div>
    </div>

    @if ($autoPrint)
        <script>
            window.addEventListener('load', () => {
                setTimeout(() => window.print(), 200);
                // Tutup otomatis jika dibuka sebagai popup dari layar kasir.
                window.addEventListener('afterprint', () => { if (window.opener) window.close(); });
            });
        </script>
    @endif
</body>
</html>
