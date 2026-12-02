<?php

use App\Enums\Role;
use App\Enums\ShiftStatus;
use App\Exceptions\BusinessException;
use App\Livewire\Tables\ShiftTable;
use App\Models\CashShift;
use App\Models\Product;
use App\Models\SaleReturn;
use App\Services\CheckoutService;
use App\Services\ShiftService;
use Livewire\Livewire;

test('kasir membuka shift lalu diarahkan ke layar kasir', function () {
    $kasir = loginAs(Role::Kasir);

    $this->get(route('pos.index'))->assertRedirect(route('shifts.create'));
    $this->get(route('shifts.create'))->assertOk()->assertSee('Modal Awal Kas');

    $this->post(route('shifts.store'), ['opening_cash' => 200000, 'opening_note' => 'Pagi'])
        ->assertRedirect(route('pos.index'));

    $shift = CashShift::sole();
    expect($shift->user_id)->toBe($kasir->id)
        ->and($shift->status)->toBe(ShiftStatus::Open)
        ->and((float) $shift->opening_cash)->toBe(200000.0);

    $this->get(route('pos.index'))->assertOk()->assertSeeLivewire('pos.terminal');
    $this->get(route('dashboard'))->assertSee('Shift aktif sejak');

    // Tidak bisa membuka shift kedua.
    $this->get(route('shifts.create'))->assertRedirect(route('shifts.show', $shift));
    expect(fn () => app(ShiftService::class)->open($kasir, 1000))->toThrow(BusinessException::class);
});

test('tutup shift menghitung kas seharusnya (modal + tunai - refund) dan selisih', function () {
    $kasir = loginAs(Role::Kasir);
    $shift = app(ShiftService::class)->open($kasir, 100000);
    $product = Product::factory()->withStock(50)->create(['selling_price' => 10000]);
    $checkout = app(CheckoutService::class);

    $checkout->checkout($kasir, ['items' => [['product_id' => $product->id, 'qty' => 3]], 'payments' => [['method' => 'cash', 'amount' => 50000]]]); // tunai 30.000
    $checkout->checkout($kasir, ['items' => [['product_id' => $product->id, 'qty' => 2]], 'payments' => [['method' => 'qris', 'amount' => 20000]]]);
    $sale = $checkout->checkout($kasir, ['items' => [['product_id' => $product->id, 'qty' => 1]], 'payments' => [['method' => 'cash', 'amount' => 10000]]]);

    // Refund tunai (modul retur lengkap dibuat di Fase 6).
    SaleReturn::create(['return_number' => 'RTN-TEST', 'sale_id' => $sale->id, 'user_id' => $kasir->id,
        'cash_shift_id' => $shift->id, 'refund_method' => 'cash', 'refund_amount' => 5000, 'reason' => 'Rusak']);

    $summary = app(ShiftService::class)->summary($shift);
    expect($summary['cash_sales'])->toBe(40000.0)
        ->and($summary['by_method']['qris'])->toBe(20000.0)
        ->and($summary['cash_refunds'])->toBe(5000.0)
        ->and($summary['expected_cash'])->toBe(135000.0)
        ->and($summary['transactions'])->toBe(3);

    $this->get(route('shifts.edit', $shift))->assertOk()->assertSee('Rp 135.000');

    $this->put(route('shifts.update', $shift), ['actual_cash' => 132000, 'closing_note' => 'Uang receh kurang'])
        ->assertRedirect(route('shifts.show', $shift))
        ->assertSessionHas('warning', 'Shift ditutup. Kas kurang Rp 3.000.');

    $shift->refresh();
    expect($shift->status)->toBe(ShiftStatus::Closed)
        ->and((float) $shift->expected_cash)->toBe(135000.0)
        ->and((float) $shift->actual_cash)->toBe(132000.0)
        ->and((float) $shift->difference)->toBe(-3000.0)
        ->and($shift->closed_at)->not->toBeNull();

    // Shift tertutup tidak bisa ditutup lagi & POS kembali minta buka shift.
    $this->get(route('shifts.edit', $shift))->assertForbidden();
    $this->get(route('pos.index'))->assertRedirect(route('shifts.create'));
});

test('kasir tidak bisa melihat atau menutup shift kasir lain', function () {
    $lain = userWithRole(Role::Kasir);
    $shiftLain = app(ShiftService::class)->open($lain, 50000);

    loginAs(Role::Kasir);
    $this->get(route('shifts.show', $shiftLain))->assertForbidden();
    $this->get(route('shifts.edit', $shiftLain))->assertForbidden();
    $this->put(route('shifts.update', $shiftLain), ['actual_cash' => 0])->assertForbidden();
    $this->get(route('shifts.report', $shiftLain))->assertForbidden();

    Livewire::test(ShiftTable::class)->assertDontSee($lain->name);
});

test('manajer melihat semua shift dan bisa menutup shift yang lupa ditutup', function () {
    $kasir = userWithRole(Role::Kasir, ['name' => 'Kasir Lupa']);
    $shift = app(ShiftService::class)->open($kasir, 50000);

    loginAs(Role::Manajer);
    $this->get(route('shifts.index'))->assertOk();
    Livewire::test(ShiftTable::class)->assertSee('Kasir Lupa');
    $this->get(route('shifts.show', $shift))->assertOk();

    $this->put(route('shifts.update', $shift), ['actual_cash' => 50000])->assertSessionHas('success', 'Shift ditutup. Kas sesuai.');
    expect($shift->fresh()->status)->toBe(ShiftStatus::Closed);

    // Manajer tidak membuka shift sendiri (bukan kasir).
    $this->get(route('shifts.create'))->assertForbidden();
});

test('laporan shift PDF dapat dicetak', function () {
    $kasir = loginAs(Role::Kasir);
    $shift = app(ShiftService::class)->open($kasir, 100000);

    $response = $this->get(route('shifts.report', $shift));

    $response->assertOk()->assertHeader('content-type', 'application/pdf');
    expect($response->getContent())->toStartWith('%PDF');
});

test('validasi buka & tutup shift', function () {
    $kasir = loginAs(Role::Kasir);

    $this->post(route('shifts.store'), ['opening_cash' => -5])->assertSessionHasErrors('opening_cash');

    $shift = app(ShiftService::class)->open($kasir, 0);
    $this->put(route('shifts.update', $shift), [])->assertSessionHasErrors(['actual_cash' => 'Hitung uang di laci lalu isi kas aktual.']);
});
