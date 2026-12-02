<?php

use App\Enums\Role;
use App\Livewire\Tables\SaleReturnTable;
use App\Livewire\Tables\SaleTable;
use App\Models\Customer;
use App\Models\Product;
use App\Services\CheckoutService;
use App\Services\ShiftService;
use Livewire\Livewire;

beforeEach(function () {
    $this->product = Product::factory()->withStock(100)->create(['selling_price' => 10000]);
    $checkout = app(CheckoutService::class);

    $this->kasirA = userWithRole(Role::Kasir, ['name' => 'Kasir Ani']);
    $this->kasirB = userWithRole(Role::Kasir, ['name' => 'Kasir Budi']);
    app(ShiftService::class)->open($this->kasirA, 0);
    app(ShiftService::class)->open($this->kasirB, 0);

    $this->customer = Customer::factory()->create(['name' => 'Bu Rina', 'phone' => '081211112222']);

    $this->saleA = $checkout->checkout($this->kasirA, ['items' => [['product_id' => $this->product->id, 'qty' => 1]], 'customer_id' => $this->customer->id, 'payments' => [['method' => 'cash', 'amount' => 10000]]]);
    $this->saleB = $checkout->checkout($this->kasirB, ['items' => [['product_id' => $this->product->id, 'qty' => 2]], 'payments' => [['method' => 'qris', 'amount' => 20000]]]);
    $this->saleSplit = $checkout->checkout($this->kasirB, ['items' => [['product_id' => $this->product->id, 'qty' => 3]], 'payments' => [['method' => 'qris', 'amount' => 10000], ['method' => 'cash', 'amount' => 20000]]]);
});

test('kasir hanya melihat transaksinya sendiri', function () {
    $this->actingAs($this->kasirA);

    $this->get(route('sales.index'))->assertOk()->assertSee('Transaksi yang Anda layani');

    Livewire::test(SaleTable::class)
        ->assertSee($this->saleA->invoice_number)
        ->assertDontSee($this->saleB->invoice_number)
        ->set('filterUser', (string) $this->kasirB->id) // diabaikan untuk kasir
        ->assertDontSee($this->saleB->invoice_number);

    $this->get(route('sales.show', $this->saleA))->assertOk();
    $this->get(route('sales.show', $this->saleB))->assertForbidden();
    $this->get(route('sales.receipt', $this->saleB))->assertForbidden();
});

test('manajer melihat semua transaksi dan bisa memfilter', function () {
    loginAs(Role::Manajer);

    Livewire::test(SaleTable::class)
        ->assertSee($this->saleA->invoice_number)->assertSee($this->saleB->invoice_number)
        ->assertSee('Rp 60.000')
        ->set('filterUser', (string) $this->kasirA->id)
        ->assertSee($this->saleA->invoice_number)->assertDontSee($this->saleB->invoice_number)
        ->set('filterUser', '')
        ->set('filterMethod', 'qris') // termasuk split yang memakai QRIS
        ->assertSee($this->saleB->invoice_number)->assertSee($this->saleSplit->invoice_number)->assertDontSee($this->saleA->invoice_number)
        ->set('filterMethod', 'split')
        ->assertSee($this->saleSplit->invoice_number)->assertDontSee($this->saleB->invoice_number)
        ->call('resetFilters')
        ->set('search', 'rina')
        ->assertSee($this->saleA->invoice_number)->assertDontSee($this->saleB->invoice_number)
        ->set('search', '')
        ->set('filterFrom', now()->addDay()->toDateString())
        ->assertDontSee($this->saleA->invoice_number);

    $this->get(route('sales.show', $this->saleB))->assertOk()->assertSee('Kasir Budi')->assertSee('QRIS');
});

test('daftar retur dapat dibuka manajer', function () {
    loginAs(Role::Manajer);

    $this->get(route('returns.index'))->assertOk();
    Livewire::test(SaleReturnTable::class)->assertSee('Belum ada retur');
});
