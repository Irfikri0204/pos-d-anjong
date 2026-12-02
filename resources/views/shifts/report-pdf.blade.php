<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Shift #{{ $shift->id }}</title>
    <style>
        @page { margin: 14mm 12mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5pt; color: #0f172a; }
        h1 { font-size: 15pt; margin: 0; color: #1e40af; }
        h2 { font-size: 11pt; margin: 16px 0 6px; color: #1e3a8a; }
        .muted { color: #64748b; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #eff6ff; color: #1e3a8a; text-align: left; font-size: 8.5pt; padding: 5px 6px; border-bottom: 1px solid #bfdbfe; }
        td { padding: 4px 6px; border-bottom: 1px solid #e2e8f0; }
        .right { text-align: right; }
        .summary td { border: none; padding: 3px 6px; }
        .total td { font-weight: bold; border-top: 1px solid #94a3b8; }
        .header { border-bottom: 2px solid #1e40af; padding-bottom: 8px; margin-bottom: 10px; }
        .grid { width: 100%; }
        .grid td { vertical-align: top; width: 50%; border: none; padding: 0 8px 0 0; }
        .red { color: #dc2626; } .green { color: #16a34a; } .amber { color: #d97706; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Laporan Shift Kasir #{{ $shift->id }}</h1>
        <div>{{ $store['store_name'] }}{{ $store['store_address'] ? ' · '.$store['store_address'] : '' }}</div>
        <div class="muted">Dicetak {{ tanggal(now()) }}</div>
    </div>

    <table class="grid">
        <tr>
            <td>
                <h2>Informasi Shift</h2>
                <table class="summary">
                    <tr><td class="muted">Kasir</td><td>{{ $shift->user->name }}</td></tr>
                    <tr><td class="muted">Dibuka</td><td>{{ tanggal($shift->opened_at) }}</td></tr>
                    <tr><td class="muted">Ditutup</td><td>{{ $shift->closed_at ? tanggal($shift->closed_at) : 'Masih terbuka' }}</td></tr>
                    <tr><td class="muted">Transaksi</td><td>{{ angka($summary['transactions']) }} ({{ $summary['voided'] }} void)</td></tr>
                    <tr><td class="muted">Qty terjual</td><td>{{ qty($summary['items_sold']) }}</td></tr>
                </table>
            </td>
            <td>
                <h2>Kas</h2>
                <table class="summary">
                    <tr><td class="muted">Modal awal</td><td class="right">{{ rupiah($shift->opening_cash) }}</td></tr>
                    <tr><td class="muted">+ Penjualan tunai</td><td class="right">{{ rupiah($summary['cash_sales']) }}</td></tr>
                    <tr><td class="muted">− Refund tunai</td><td class="right">{{ rupiah($summary['cash_refunds']) }}</td></tr>
                    <tr class="total"><td>Kas seharusnya</td><td class="right">{{ rupiah($shift->isOpen() ? $summary['expected_cash'] : $shift->expected_cash) }}</td></tr>
                    @unless ($shift->isOpen())
                        <tr><td class="muted">Kas aktual</td><td class="right">{{ rupiah($shift->actual_cash) }}</td></tr>
                        <tr><td class="muted">Selisih</td>
                            <td class="right {{ $shift->difference == 0 ? 'green' : ($shift->difference > 0 ? 'amber' : 'red') }}">{{ rupiah($shift->difference) }}</td></tr>
                    @endunless
                </table>
            </td>
        </tr>
    </table>

    <h2>Penjualan per Metode Bayar</h2>
    <table>
        <thead><tr><th>Metode</th><th class="right">Jumlah</th></tr></thead>
        <tbody>
            @foreach ($summary['by_method'] as $method => $amount)
                <tr><td>{{ \App\Enums\PaymentMethod::from($method)->label() }}</td><td class="right">{{ rupiah($amount) }}</td></tr>
            @endforeach
            <tr class="total"><td>Total Penjualan</td><td class="right">{{ rupiah($summary['gross_sales']) }}</td></tr>
        </tbody>
    </table>

    <h2>Daftar Transaksi</h2>
    <table>
        <thead>
            <tr><th>No. Invoice</th><th>Waktu</th><th>Metode</th><th>Status</th><th class="right">Total</th></tr>
        </thead>
        <tbody>
            @forelse ($sales as $sale)
                <tr>
                    <td>{{ $sale->invoice_number }}</td>
                    <td>{{ $sale->created_at->format('H:i') }}</td>
                    <td>{{ $sale->payment_method->label() }}</td>
                    <td>{{ $sale->status->label() }}</td>
                    <td class="right">{{ rupiah($sale->total) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">Tidak ada transaksi.</td></tr>
            @endforelse
        </tbody>
    </table>

    @if ($shift->opening_note || $shift->closing_note)
        <h2>Catatan</h2>
        @if ($shift->opening_note)<p>Buka: {{ $shift->opening_note }}</p>@endif
        @if ($shift->closing_note)<p>Tutup: {{ $shift->closing_note }}</p>@endif
    @endif

    <table class="grid" style="margin-top: 36px">
        <tr>
            <td style="text-align:center">Kasir<br><br><br><br>( {{ $shift->user->name }} )</td>
            <td style="text-align:center">Supervisor<br><br><br><br>( ........................ )</td>
        </tr>
    </table>
</body>
</html>
