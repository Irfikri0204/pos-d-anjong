<?php

use App\Enums\Role;
use App\Enums\SaleStatus;
use App\Enums\StockMovementType;
use App\Exceptions\BusinessException;
use App\Models\Customer;
use App\Models\Product;
use App\Services\CheckoutService;
use App\Services\ShiftService;
use App\Services\VoidService;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->kasir = userWithRole(Role::Kasir);
    $this->shift = app(ShiftService::class)->open($this->kasir, 100000);
    $this->product = Product::factory()->withStock(10)->create(['selling_price' => 10000]);
    $this->customer = Customer::factory()->create(['points' => 0]);

    $this->sale = app(CheckoutService::class)->checkout($this->kasir, [
        'items' => [['product_id' => $this->product->id, 'qty' => 3]],
        'customer_id' => $this->customer->id,
        'payments' => [['method' => 'cash', 'amount' => 30000]],
    ]);
});

test('void mengembalikan stok, mencatat kartu stok, menarik poin, dan keluar dari kas shift', function () {
    $manajer = loginAs(Role::Manajer);
    expect((float) $this->product->fresh()->stock)->toBe(7.0)->and($this->customer->fresh()->points)->toBe(3);

    $this->get(route('sales.show', $this->sale))->assertOk()->assertSee('Void Transaksi');

    $this->post(route('sales.void', $this->sale), ['void_reason' => 'Salah input item'])
        ->assertRedirect(route('sales.show', $this->sale))
        ->assertSessionHas('success');

    $sale = $this->sale->fresh();
    expect($sale->status)->toBe(SaleStatus::Voided)
        ->and($sale->voided_by)->toBe($manajer->id)
        ->and($sale->void_reason)->toBe('Salah input item')
        ->and($sale->voided_at)->not->toBeNull();

    expect((float) $this->product->fresh()->stock)->toBe(10.0);
    $movement = $this->product->stockMovements()->where('type', StockMovementType::Void)->sole();
    expect((float) $movement->qty)->toBe(3.0)->and($movement->reference->is($sale))->toBeTrue();

    expect($this->customer->fresh()->points)->toBe(0);

    $summary = app(ShiftService::class)->summary($this->shift);
    expect($summary['cash_sales'])->toBe(0.0)->and($summary['voided'])->toBe(1)->and($summary['expected_cash'])->toBe(100000.0);

    // Tercatat di log aktivitas.
    expect(Activity::where('description', 'like', 'Void transaksi%')->exists())->toBeTrue();
});

test('void wajib alasan', function () {
    loginAs(Role::Manajer);

    $this->post(route('sales.void', $this->sale), ['void_reason' => ''])->assertSessionHasErrors(['void_reason' => 'Alasan void wajib diisi.']);
    $this->post(route('sales.void', $this->sale), ['void_reason' => 'ab'])->assertSessionHasErrors('void_reason');

    expect($this->sale->fresh()->status)->toBe(SaleStatus::Completed);
});

test('kasir tidak bisa void, termasuk transaksinya sendiri', function () {
    $this->actingAs($this->kasir);

    $this->get(route('sales.show', $this->sale))->assertOk()->assertDontSee('Void Transaksi');
    $this->post(route('sales.void', $this->sale), ['void_reason' => 'Coba void'])->assertForbidden();

    expect($this->sale->fresh()->status)->toBe(SaleStatus::Completed);
});

test('tidak bisa void dua kali atau setelah shift ditutup', function () {
    $manajer = userWithRole(Role::Manajer);
    $service = app(VoidService::class);

    $service->void($this->sale, $manajer, 'Pertama kali');
    expect(fn () => $service->void($this->sale, $manajer, 'Kedua kali'))->toThrow(BusinessException::class, 'sudah di-void');
    expect((float) $this->product->fresh()->stock)->toBe(10.0);

    $other = app(CheckoutService::class)->checkout($this->kasir, [
        'items' => [['product_id' => $this->product->id, 'qty' => 1]], 'payments' => [['method' => 'cash', 'amount' => 10000]],
    ]);
    app(ShiftService::class)->close($this->shift, 110000);

    expect(fn () => $service->void($other, $manajer, 'Shift sudah tutup'))->toThrow(BusinessException::class, 'Gunakan Retur');

    $this->actingAs($manajer)->post(route('sales.void', $other), ['void_reason' => 'Shift sudah tutup'])->assertForbidden();
});
