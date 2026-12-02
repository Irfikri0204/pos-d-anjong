<?php

use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\StockMovementType;
use App\Exceptions\BusinessException;
use App\Exceptions\InsufficientStockException;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Unit;
use App\Services\CheckoutService;
use App\Services\SettingService;
use App\Services\ShiftService;
use App\Support\CartCalculator;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->kasir = userWithRole(Role::Kasir);
    $this->shift = app(ShiftService::class)->open($this->kasir, 100000);
    $this->checkout = app(CheckoutService::class);

    $this->teh = Product::factory()->withStock(20)->create(['name' => 'Teh Botol', 'cost_price' => 4000, 'selling_price' => 5000]);
    $this->kopi = Product::factory()->withStock(10)->create(['name' => 'Kopi Sachet', 'cost_price' => 1500, 'selling_price' => 2500]);
});

function cashPayment(float $amount): array
{
    return [['method' => 'cash', 'amount' => $amount]];
}

// ------------------------------------------------------------------ Kalkulator

test('kalkulator: diskon item nominal & persen, diskon transaksi, PPN, pembulatan rupiah', function () {
    $calc = CartCalculator::calculate([
        'a' => ['price' => 5000, 'qty' => 3, 'discount_type' => 'nominal', 'discount_value' => 1000],   // 15.000 - 1.000
        'b' => ['price' => 2500, 'qty' => 4, 'discount_type' => 'percent', 'discount_value' => 10],     // 10.000 - 1.000
        'c' => ['price' => 15500, 'qty' => 1.25],                                                       // 19.375
    ], 'percent', 5, true, 11);

    expect($calc['lines']['a'])->toBe(['gross' => 15000.0, 'discount' => 1000.0, 'subtotal' => 14000.0])
        ->and($calc['lines']['b']['subtotal'])->toBe(9000.0)
        ->and($calc['lines']['c']['gross'])->toBe(19375.0)
        ->and($calc['gross_amount'])->toBe(44375.0)
        ->and($calc['item_discount_total'])->toBe(2000.0)
        ->and($calc['subtotal'])->toBe(42375.0)
        ->and($calc['discount_amount'])->toBe(2119.0)   // 5% x 42.375 = 2.118,75 -> 2.119
        ->and($calc['tax_amount'])->toBe(4428.0)        // 11% x 40.256 = 4.428,16 -> 4.428
        ->and($calc['total'])->toBe(44684.0);
});

test('kalkulator: diskon tidak pernah melebihi harga dan PPN nonaktif = 0', function () {
    $calc = CartCalculator::calculate([['price' => 5000, 'qty' => 1, 'discount_type' => 'nominal', 'discount_value' => 99999]], 'percent', 150, false, 11);

    expect($calc['lines'][0]['subtotal'])->toBe(0.0)
        ->and($calc['discount_amount'])->toBe(0.0)
        ->and($calc['tax_rate'])->toBe(0.0)
        ->and($calc['total'])->toBe(0.0);
});

// ------------------------------------------------------------------ Checkout

test('checkout sukses: stok berkurang, kartu stok tercatat, snapshot item & kembalian benar', function () {
    $sale = $this->checkout->checkout($this->kasir, [
        'items' => [
            ['product_id' => $this->teh->id, 'qty' => 3],
            ['product_id' => $this->kopi->id, 'qty' => 2, 'discount_type' => 'nominal', 'discount_value' => 500],
        ],
        'payments' => cashPayment(50000),
    ]);

    expect($sale->invoice_number)->toBe('INV-'.now()->format('Ymd').'-0001')
        ->and($sale->cash_shift_id)->toBe($this->shift->id)
        ->and($sale->payment_method)->toBe(PaymentMethod::Cash)
        ->and((float) $sale->gross_amount)->toBe(20000.0)
        ->and((float) $sale->item_discount_total)->toBe(500.0)
        ->and((float) $sale->total)->toBe(19500.0)
        ->and((float) $sale->cost_total)->toBe(3 * 4000 + 2 * 1500.0)
        ->and((float) $sale->paid_amount)->toBe(50000.0)
        ->and((float) $sale->change_amount)->toBe(30500.0);

    // Pembayaran tunai yang dicatat = uang diterima - kembalian.
    expect($sale->payments)->toHaveCount(1)
        ->and((float) $sale->payments->first()->amount)->toBe(19500.0);

    expect((float) $this->teh->fresh()->stock)->toBe(17.0)
        ->and((float) $this->kopi->fresh()->stock)->toBe(8.0);

    $movement = $this->teh->stockMovements()->sole();
    expect($movement->type)->toBe(StockMovementType::Sale)
        ->and((float) $movement->qty)->toBe(-3.0)
        ->and((float) $movement->stock_before)->toBe(20.0)
        ->and((float) $movement->stock_after)->toBe(17.0)
        ->and($movement->reference->is($sale))->toBeTrue()
        ->and($movement->user_id)->toBe($this->kasir->id);

    // Snapshot tidak ikut berubah saat harga produk diubah.
    $this->teh->update(['name' => 'Nama Baru', 'selling_price' => 9999, 'cost_price' => 8888]);
    $item = $sale->items()->where('product_id', $this->teh->id)->first();
    expect($item->product_name)->toBe('Teh Botol')
        ->and((float) $item->price)->toBe(5000.0)
        ->and((float) $item->cost_price)->toBe(4000.0);
});

test('harga diambil dari database, bukan dari data yang dikirim', function () {
    $sale = $this->checkout->checkout($this->kasir, [
        'items' => [['product_id' => $this->teh->id, 'qty' => 1, 'price' => 1, 'subtotal' => 1]],
        'payments' => cashPayment(5000),
        'total' => 1,
    ]);

    expect((float) $sale->total)->toBe(5000.0)->and((float) $sale->items->first()->price)->toBe(5000.0);
});

test('checkout ditolak bila stok tidak cukup, menyebutkan semua produk bermasalah, tanpa perubahan data', function () {
    try {
        $this->checkout->checkout($this->kasir, [
            'items' => [
                ['product_id' => $this->teh->id, 'qty' => 25],
                ['product_id' => $this->kopi->id, 'qty' => 11],
            ],
            'payments' => cashPayment(1000000),
        ]);
        $this->fail('Seharusnya gagal');
    } catch (InsufficientStockException $e) {
        expect(array_column($e->problems, 'name'))->toBe(['Teh Botol', 'Kopi Sachet'])
            ->and($e->problems[0]['available'])->toBe(20.0)
            ->and($e->getMessage())->toContain('Stok tidak cukup');
    }

    expect(Sale::count())->toBe(0)
        ->and((float) $this->teh->fresh()->stock)->toBe(20.0)
        ->and($this->teh->stockMovements()->count())->toBe(0);
});

test('tidak bisa bertransaksi tanpa shift terbuka', function () {
    app(ShiftService::class)->close($this->shift, 100000);

    expect(fn () => $this->checkout->checkout($this->kasir, [
        'items' => [['product_id' => $this->teh->id, 'qty' => 1]],
        'payments' => cashPayment(5000),
    ]))->toThrow(BusinessException::class, 'Anda belum membuka shift');

    $lain = userWithRole(Role::Kasir);
    expect(fn () => $this->checkout->checkout($lain, [
        'items' => [['product_id' => $this->teh->id, 'qty' => 1]],
        'payments' => cashPayment(5000),
    ]))->toThrow(BusinessException::class);

    expect(Sale::count())->toBe(0);
});

test('diskon transaksi, PPN dari pengaturan, dan kembalian dihitung benar', function () {
    app(SettingService::class)->set(['tax_enabled' => true, 'tax_rate' => 11]);

    $sale = $this->checkout->checkout($this->kasir, [
        'items' => [['product_id' => $this->teh->id, 'qty' => 4]],                     // 20.000
        'discount_type' => 'percent', 'discount_value' => 10,                         // -2.000
        'payments' => cashPayment(20000),                                             // PPN 11% x 18.000 = 1.980
    ]);

    expect((float) $sale->subtotal)->toBe(20000.0)
        ->and((float) $sale->discount_amount)->toBe(2000.0)
        ->and((float) $sale->tax_rate)->toBe(11.0)
        ->and((float) $sale->tax_amount)->toBe(1980.0)
        ->and((float) $sale->total)->toBe(19980.0)
        ->and((float) $sale->change_amount)->toBe(20.0);
});

test('split payment: QRIS + tunai, kembalian hanya dari tunai', function () {
    $sale = $this->checkout->checkout($this->kasir, [
        'items' => [['product_id' => $this->teh->id, 'qty' => 5]], // 25.000
        'payments' => [
            ['method' => 'qris', 'amount' => 15000, 'reference' => 'QR123'],
            ['method' => 'cash', 'amount' => 20000],
        ],
    ]);

    expect($sale->payment_method)->toBe(PaymentMethod::Split)
        ->and((float) $sale->paid_amount)->toBe(35000.0)
        ->and((float) $sale->change_amount)->toBe(10000.0);

    $payments = $sale->payments->keyBy(fn ($p) => $p->method->value);
    expect((float) $payments['qris']->amount)->toBe(15000.0)
        ->and($payments['qris']->reference)->toBe('QR123')
        ->and((float) $payments['cash']->amount)->toBe(10000.0);
});

test('pembayaran kurang atau non-tunai berlebih ditolak', function () {
    $items = [['product_id' => $this->teh->id, 'qty' => 2]]; // 10.000

    expect(fn () => $this->checkout->checkout($this->kasir, ['items' => $items, 'payments' => cashPayment(9000)]))
        ->toThrow(BusinessException::class, 'Pembayaran kurang Rp 1.000');

    expect(fn () => $this->checkout->checkout($this->kasir, ['items' => $items, 'payments' => [['method' => 'debit', 'amount' => 12000]]]))
        ->toThrow(BusinessException::class, 'melebihi total');

    expect(Sale::count())->toBe(0)->and((float) $this->teh->fresh()->stock)->toBe(20.0);
});

test('validasi input checkout', function () {
    expect(fn () => $this->checkout->checkout($this->kasir, ['items' => [], 'payments' => []]))
        ->toThrow(ValidationException::class);

    expect(fn () => $this->checkout->checkout($this->kasir, [
        'items' => [['product_id' => $this->teh->id, 'qty' => 0]],
        'payments' => [['method' => 'bitcoin', 'amount' => 1]],
    ]))->toThrow(ValidationException::class);

    // Qty pecahan untuk satuan non-pecahan
    expect(fn () => $this->checkout->checkout($this->kasir, [
        'items' => [['product_id' => $this->teh->id, 'qty' => 1.5]],
        'payments' => cashPayment(10000),
    ]))->toThrow(BusinessException::class, 'bilangan bulat');

    // Produk nonaktif
    $this->kopi->update(['is_active' => false]);
    expect(fn () => $this->checkout->checkout($this->kasir, [
        'items' => [['product_id' => $this->kopi->id, 'qty' => 1]],
        'payments' => cashPayment(10000),
    ]))->toThrow(BusinessException::class, 'tidak tersedia');
});

test('qty pecahan untuk satuan kg diterima', function () {
    $beras = Product::factory()->for(Unit::factory()->create(['allow_decimal' => true]))->withStock(10)->create(['selling_price' => 15500]);

    $sale = $this->checkout->checkout($this->kasir, [
        'items' => [['product_id' => $beras->id, 'qty' => 1.25]],
        'payments' => cashPayment(20000),
    ]);

    expect((float) $sale->total)->toBe(19375.0)->and((float) $beras->fresh()->stock)->toBe(8.75);
});

test('poin member: 1 poin per Rp 10.000', function () {
    $customer = Customer::factory()->create(['points' => 3]);

    $sale = $this->checkout->checkout($this->kasir, [
        'items' => [['product_id' => $this->teh->id, 'qty' => 9]], // 45.000 -> 4 poin
        'customer_id' => $customer->id,
        'payments' => cashPayment(50000),
    ]);

    expect($sale->points_earned)->toBe(4)->and($customer->fresh()->points)->toBe(7);
});

test('nomor invoice memakai prefix dari pengaturan dan berurutan', function () {
    app(SettingService::class)->set(['invoice_prefix' => 'TKO']);
    $data = ['items' => [['product_id' => $this->teh->id, 'qty' => 1]], 'payments' => cashPayment(5000)];

    $a = $this->checkout->checkout($this->kasir, $data);
    $b = $this->checkout->checkout($this->kasir, $data);

    expect($a->invoice_number)->toBe('TKO-'.now()->format('Ymd').'-0001')
        ->and($b->invoice_number)->toBe('TKO-'.now()->format('Ymd').'-0002');
});
