<?php

use App\Enums\Role;
use App\Models\Product;
use App\Services\CheckoutService;
use App\Services\SettingService;
use App\Services\ShiftService;

beforeEach(function () {
    $this->kasir = userWithRole(Role::Kasir);
    app(ShiftService::class)->open($this->kasir, 0);
    $product = Product::factory()->withStock(10)->create(['name' => 'Indomie Goreng', 'selling_price' => 3500]);

    app(SettingService::class)->set(['store_name' => 'Toko Uji', 'store_address' => 'Jl. Uji 1', 'receipt_footer' => 'Terima kasih!', 'receipt_paper' => '58']);

    $this->sale = app(CheckoutService::class)->checkout($this->kasir, [
        'items' => [['product_id' => $product->id, 'qty' => 2, 'discount_type' => 'nominal', 'discount_value' => 500]],
        'payments' => [['method' => 'cash', 'amount' => 10000]],
    ]);
});

test('struk berisi data toko, item, total, bayar, kembalian, dan footer', function () {
    $this->actingAs($this->kasir)
        ->get(route('sales.receipt', $this->sale))
        ->assertOk()
        ->assertSee('Toko Uji')->assertSee('Jl. Uji 1')
        ->assertSee($this->sale->invoice_number)
        ->assertSee($this->kasir->name)
        ->assertSee('Indomie Goreng')
        ->assertSee('2 x 3.500')
        ->assertSee('-500')
        ->assertSee('Rp 6.500')    // total
        ->assertSee('3.500')       // kembalian
        ->assertSee('Terima kasih!')
        ->assertSee('size: 58mm auto', false);
});

test('ukuran kertas bisa diganti 80mm dan mode cetak otomatis', function () {
    $this->actingAs($this->kasir)
        ->get(route('sales.receipt', ['sale' => $this->sale, 'kertas' => '80', 'print' => 1]))
        ->assertOk()
        ->assertSee('size: 80mm auto', false)
        ->assertSee('window.print()', false);
});

test('kasir lain tidak bisa mencetak ulang struk transaksi yang bukan miliknya, manajer bisa', function () {
    $this->actingAs(userWithRole(Role::Kasir))->get(route('sales.receipt', $this->sale))->assertForbidden();
    $this->actingAs(userWithRole(Role::Manajer))->get(route('sales.receipt', $this->sale))->assertOk();
});
