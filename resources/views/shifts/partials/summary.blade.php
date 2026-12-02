{{-- Ringkasan kas shift. Variabel: $shift, $summary --}}
<div class="card">
    <div class="card-header"><h2 class="card-title">Ringkasan Kas</h2></div>
    <dl class="card-body space-y-2 text-sm">
        <div class="flex justify-between"><dt class="text-slate-500">Modal awal</dt><dd class="font-medium">{{ rupiah($shift->opening_cash) }}</dd></div>
        <div class="flex justify-between"><dt class="text-slate-500">+ Penjualan tunai</dt><dd class="font-medium text-green-600">{{ rupiah($summary['cash_sales']) }}</dd></div>
        <div class="flex justify-between"><dt class="text-slate-500">− Refund tunai</dt><dd class="font-medium text-red-600">{{ rupiah($summary['cash_refunds']) }}</dd></div>
        <div class="flex justify-between border-t border-slate-200 pt-2 text-base">
            <dt class="font-semibold text-slate-700">Kas seharusnya</dt>
            <dd class="font-bold text-primary-700">{{ rupiah($shift->isOpen() ? $summary['expected_cash'] : $shift->expected_cash) }}</dd>
        </div>
        @unless ($shift->isOpen())
            <div class="flex justify-between"><dt class="text-slate-500">Kas aktual</dt><dd class="font-medium">{{ rupiah($shift->actual_cash) }}</dd></div>
            <div class="flex justify-between">
                <dt class="text-slate-500">Selisih</dt>
                <dd @class(['font-bold', 'text-green-600' => $shift->difference == 0, 'text-amber-600' => $shift->difference > 0, 'text-red-600' => $shift->difference < 0])>
                    {{ rupiah($shift->difference) }} {{ $shift->difference == 0 ? '(sesuai)' : ($shift->difference > 0 ? '(lebih)' : '(kurang)') }}
                </dd>
            </div>
        @endunless
    </dl>

    <div class="border-t border-slate-200 px-5 py-4">
        <p class="mb-2 text-xs font-semibold uppercase text-slate-500">Penjualan per metode</p>
        <dl class="space-y-1.5 text-sm">
            @foreach ($summary['by_method'] as $method => $amount)
                <div class="flex justify-between">
                    <dt class="text-slate-600">{{ \App\Enums\PaymentMethod::from($method)->label() }}</dt>
                    <dd class="font-medium">{{ rupiah($amount) }}</dd>
                </div>
            @endforeach
            <div class="flex justify-between border-t border-slate-100 pt-1.5">
                <dt class="font-semibold text-slate-700">Total penjualan</dt>
                <dd class="font-semibold">{{ rupiah($summary['gross_sales']) }}</dd>
            </div>
        </dl>
        <p class="mt-3 text-xs text-slate-500">
            {{ angka($summary['transactions']) }} transaksi · {{ qty($summary['items_sold']) }} qty terjual
            @if ($summary['voided']) · {{ $summary['voided'] }} void @endif
            @if ($summary['refunds_total'] > 0) · retur {{ rupiah($summary['refunds_total']) }} @endif
        </p>
    </div>
</div>
