<?php

use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\SaleStatus;
use App\Enums\StockMovementType;
use App\Exceptions\BusinessException;
use App\Models\Customer;
use App\Models\Product;
use App\Models\SaleReturn;
use App\Services\CheckoutService;
use App\Services\ReturnService;
use App\Services\SettingService;
use App\Services\ShiftService;
use App\Services\VoidService;

beforeEach(function () {
    $this->kasir = userWithRole(Role::Kasir);
    $this->shift = app(ShiftService::class)->open($this->kasir, 100000);
    $this->teh = Product::factory()->withStock(20)->create(['name' => 'Teh Botol', 'selling_price' => 5000, 'cost_price' => 4000]);
    $this->kopi = Product::factory()->withStock(20)->create(['name' => 'Kopi', 'selling_price' => 10000, 'cost_price' => 7000]);
    $this->customer = Customer::factory()->create(['points' => 0]);

    $this->sale = app(CheckoutService::class)->checkout($this->kasir, [
        'items' => [
            ['product_id' => $this->teh->id, 'qty' => 4],   // 20.000
            ['product_id' => $this->kopi->id, 'qty' => 3],  // 30.000
        ],
        'customer_id' => $this->customer->id,
        'payments' => [['method' => 'cash', 'amount' => 50000]],
    ]);

    $this->items = $this->sale->items->keyBy('product_id');
});

test('retur sebagian: stok kembali, refund tercatat, status retur sebagian, kas shift berkurang', function () {
    loginAs(Role::Manajer);
    expect($this->customer->fresh()->points)->toBe(5);

    $this->get(route('returns.create', ['invoice' => $this->sale->invoice_number]))->assertOk()->assertSee('Teh Botol');

    $response = $this->post(route('returns.store'), [
        'sale_id' => $this->sale->id,
        'items' => [
            ['sale_item_id' => $this->items[$this->teh->id]->id, 'qty' => 2],
            ['sale_item_id' => $this->items[$this->kopi->id]->id, 'qty' => 0],
        ],
        'refund_method' => 'cash',
        'reason' => 'Botol penyok',
    ]);

    $return = SaleReturn::sole();
    $response->assertRedirect(route('returns.show', $return))->assertSessionHas('success');

    expect($return->return_number)->toBe('RTN-'.now()->format('Ymd').'-0001')
        ->and((float) $return->refund_amount)->toBe(10000.0)
        ->and($return->refund_method)->toBe(PaymentMethod::Cash)
        ->and($return->cash_shift_id)->toBe($this->shift->id) // shift asal masih terbuka
        ->and($return->items)->toHaveCount(1);

    $sale = $this->sale->fresh();
    expect($sale->status)->toBe(SaleStatus::PartiallyReturned)
        ->and((float) $sale->returned_amount)->toBe(10000.0)
        ->and((float) $this->items[$this->teh->id]->fresh()->returned_qty)->toBe(2.0);

    expect((float) $this->teh->fresh()->stock)->toBe(18.0);
    $movement = $this->teh->stockMovements()->where('type', StockMovementType::SaleReturn)->sole();
    expect((float) $movement->qty)->toBe(2.0)->and($movement->reference->is($return))->toBeTrue();

    // Poin: belanja bersih 40.000 -> 4 poin.
    expect($sale->points_earned)->toBe(4)->and($this->customer->fresh()->points)->toBe(4);

    // Kas seharusnya = 100.000 + 50.000 - 10.000
    expect(app(ShiftService::class)->summary($this->shift)['expected_cash'])->toBe(140000.0);

    $this->get(route('returns.show', $return))->assertOk()->assertSee('Botol penyok')->assertSee('Rp 10.000');
    $this->get(route('sales.show', $sale))->assertOk()->assertSee($return->return_number)->assertSee('Retur Sebagian');
});

test('retur bertahap sampai habis: status Diretur dan total refund = total transaksi', function () {
    $manajer = userWithRole(Role::Manajer);
    $service = app(ReturnService::class);

    $service->create($this->sale, [['sale_item_id' => $this->items[$this->kopi->id]->id, 'qty' => 1]], PaymentMethod::Cash, 'Retur pertama', $manajer);
    $service->create($this->sale->fresh(), [
        ['sale_item_id' => $this->items[$this->teh->id]->id, 'qty' => 4],
        ['sale_item_id' => $this->items[$this->kopi->id]->id, 'qty' => 2],
    ], PaymentMethod::Transfer, 'Retur sisa', $manajer);

    $sale = $this->sale->fresh();
    expect($sale->status)->toBe(SaleStatus::Returned)
        ->and((float) $sale->returned_amount)->toBe((float) $sale->total)
        ->and((float) SaleReturn::sum('refund_amount'))->toBe(50000.0)
        ->and($this->customer->fresh()->points)->toBe(0);

    // Refund non-tunai tidak mengurangi kas laci.
    expect(app(ShiftService::class)->summary($this->shift)['cash_refunds'])->toBe(10000.0);

    $this->actingAs($manajer)->get(route('returns.create', ['invoice' => $sale->invoice_number]))
        ->assertOk()->assertSee('sudah diretur');
});

test('refund proporsional terhadap diskon transaksi & PPN, tidak pernah melebihi yang dibayar', function () {
    app(SettingService::class)->set(['tax_enabled' => true, 'tax_rate' => 11]);
    $sale = app(CheckoutService::class)->checkout($this->kasir, [
        'items' => [['product_id' => $this->kopi->id, 'qty' => 3]],        // 30.000
        'discount_type' => 'percent', 'discount_value' => 10,              // -3.000 -> 27.000
        'payments' => [['method' => 'cash', 'amount' => 30000]],           // +PPN 2.970 = 29.970
    ]);
    $manajer = userWithRole(Role::Manajer);
    $item = $sale->items->first();

    $first = app(ReturnService::class)->create($sale, [['sale_item_id' => $item->id, 'qty' => 1]], PaymentMethod::Cash, 'Satu rusak', $manajer);
    expect((float) $first->refund_amount)->toBe(9990.0); // 10.000 x (29.970 / 30.000)

    $last = app(ReturnService::class)->create($sale->fresh(), [['sale_item_id' => $item->id, 'qty' => 2]], PaymentMethod::Cash, 'Sisanya', $manajer);
    expect((float) $first->refund_amount + (float) $last->refund_amount)->toBe(29970.0);
});

test('qty retur melebihi sisa, transaksi void, dan input kosong ditolak', function () {
    $manajer = loginAs(Role::Manajer);
    $service = app(ReturnService::class);
    $tehItem = $this->items[$this->teh->id];

    expect(fn () => $service->create($this->sale, [['sale_item_id' => $tehItem->id, 'qty' => 5]], PaymentMethod::Cash, 'Kebanyakan', $manajer))
        ->toThrow(BusinessException::class, 'melebihi sisa');

    $this->post(route('returns.store'), ['sale_id' => $this->sale->id, 'items' => [['sale_item_id' => $tehItem->id, 'qty' => 0]], 'refund_method' => 'cash', 'reason' => 'Kosong'])
        ->assertSessionHasErrors(['items' => 'Isi qty retur minimal pada satu item.']);

    $this->post(route('returns.store'), ['sale_id' => $this->sale->id, 'items' => [['sale_item_id' => $tehItem->id, 'qty' => 1]], 'refund_method' => 'split', 'reason' => ''])
        ->assertSessionHasErrors(['refund_method', 'reason']);

    app(VoidService::class)->void($this->sale, $manajer, 'Batal semua');
    $this->post(route('returns.store'), ['sale_id' => $this->sale->id, 'items' => [['sale_item_id' => $tehItem->id, 'qty' => 1]], 'refund_method' => 'cash', 'reason' => 'Setelah void'])
        ->assertForbidden();

    expect(SaleReturn::count())->toBe(0)->and((float) $this->teh->fresh()->stock)->toBe(20.0);
});

test('retur dari shift yang sudah ditutup: refund tunai dicatat di shift kasir yang sedang buka', function () {
    app(ShiftService::class)->close($this->shift, 150000);
    $admin = userWithRole(Role::Admin);
    $adminShift = app(ShiftService::class)->open($admin, 50000);

    $return = app(ReturnService::class)->create($this->sale, [['sale_item_id' => $this->items[$this->teh->id]->id, 'qty' => 1]], PaymentMethod::Cash, 'Retur besok', $admin);

    expect($return->cash_shift_id)->toBe($adminShift->id)
        ->and(app(ShiftService::class)->summary($adminShift)['expected_cash'])->toBe(45000.0);
});

test('kasir tidak bisa mengakses retur', function () {
    $this->actingAs($this->kasir);

    $this->get(route('returns.index'))->assertForbidden();
    $this->get(route('returns.create'))->assertForbidden();
    $this->get(route('sales.show', $this->sale))->assertOk()->assertDontSee(route('returns.create', ['invoice' => $this->sale->invoice_number]));
});
