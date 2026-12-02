<?php

use App\Enums\Role;
use App\Livewire\Pos\Terminal;
use App\Models\Customer;
use App\Models\HeldCart;
use App\Models\Product;
use App\Models\Sale;
use App\Services\ShiftService;
use Livewire\Livewire;

beforeEach(function () {
    $this->kasir = loginAs(Role::Kasir);
    app(ShiftService::class)->open($this->kasir, 100000);

    $this->teh = Product::factory()->withStock(10)->create(['name' => 'Teh Botol', 'barcode' => '4006381333931', 'selling_price' => 5000]);
    $this->kopi = Product::factory()->withStock(2)->create(['name' => 'Kopi Sachet', 'selling_price' => 2500]);
});

test('scan barcode + Enter menambah item, scan ulang menambah qty', function () {
    Livewire::test(Terminal::class)
        ->set('search', '4006381333931')->call('scan')
        ->set('search', '4006381333931')->call('scan')
        ->assertSet('cart.p'.$this->teh->id.'.qty', 2.0)
        ->assertSet('search', '')
        ->assertSee('Rp 10.000')
        ->assertDispatched('pos-focus-search');
});

test('pencarian nama: satu hasil langsung masuk, tidak ditemukan memberi peringatan', function () {
    Livewire::test(Terminal::class)
        ->set('search', 'kopi')->call('scan')
        ->assertSet('cart.p'.$this->kopi->id.'.qty', 1)
        ->set('search', 'xyz-tidak-ada')->call('scan')
        ->assertDispatched('toast', message: 'Produk "xyz-tidak-ada" tidak ditemukan.', type: 'warning');
});

test('qty tidak bisa melebihi stok dan item bisa dihapus', function () {
    $key = 'p'.$this->kopi->id;

    Livewire::test(Terminal::class)
        ->call('add', $this->kopi->id)
        ->call('increment', $key)
        ->call('increment', $key) // stok hanya 2
        ->assertSet("cart.{$key}.qty", 2.0)
        ->assertDispatched('toast')
        ->call('setQty', $key, 99)
        ->assertSet("cart.{$key}.qty", 2.0)
        ->call('decrement', $key)->call('decrement', $key)
        ->assertSet('cart', []);
});

test('diskon item & transaksi tampil di total', function () {
    $key = 'p'.$this->teh->id;

    Livewire::test(Terminal::class)
        ->call('add', $this->teh->id)->call('increment', $key) // 10.000
        ->call('openItemDiscount', $key)
        ->set('editDiscountType', 'percent')->set('editDiscountValue', 150)
        ->call('saveItemDiscount')->assertHasErrors('editDiscountValue')
        ->set('editDiscountValue', 10)->call('saveItemDiscount')->assertHasNoErrors()
        ->set('discountType', 'nominal')->set('discountValue', 1000)
        ->assertSee('Rp 8.000'); // 10.000 - 1.000 - 1.000
});

test('bayar tunai dari layar kasir: transaksi tersimpan dan modal sukses tampil', function () {
    $component = Livewire::test(Terminal::class)
        ->call('add', $this->teh->id)
        ->call('openPayment')
        ->assertSet('modal', 'payment')
        ->call('quickCash', 20000)
        ->assertSee('Rp 15.000') // kembalian
        ->call('pay')
        ->assertHasNoErrors()
        ->assertSet('modal', 'success')
        ->assertSet('cart', []);

    $sale = Sale::sole();
    expect($component->get('lastSaleId'))->toBe($sale->id)
        ->and((float) $sale->change_amount)->toBe(15000.0)
        ->and((float) $this->teh->fresh()->stock)->toBe(9.0);

    $component->assertSee($sale->invoice_number)
        ->assertSee('Cetak Struk (P)')
        ->assertSee('\/sales\/'.$sale->id.'\/receipt?print=1', false)
        ->call('newTransaction')->assertSet('modal', null);
});

test('pembayaran kurang menampilkan error di modal, transaksi tidak tersimpan', function () {
    Livewire::test(Terminal::class)
        ->call('add', $this->teh->id)
        ->call('openPayment')
        ->set('cashAmount', 1000)
        ->call('pay')
        ->assertHasErrors('payment')
        ->assertSee('Pembayaran kurang Rp 4.000')
        ->assertSet('modal', 'payment');

    expect(Sale::count())->toBe(0);
});

test('split payment dari layar kasir', function () {
    Livewire::test(Terminal::class)
        ->call('add', $this->teh->id)->call('add', $this->kopi->id) // 7.500
        ->call('openPayment')
        ->call('setPayMode', 'split')
        ->set('splits.1.amount', 5000)  // QRIS
        ->call('fillSplit', 0)          // tunai = sisa 2.500
        ->assertSet('splits.0.amount', 2500.0)
        ->call('pay')
        ->assertSet('modal', 'success');

    expect(Sale::sole()->payment_method->value)->toBe('split');
});

test('stok berubah saat transaksi berjalan: checkout ditolak dan item bermasalah ditandai', function () {
    $component = Livewire::test(Terminal::class)->call('add', $this->kopi->id)->call('add', $this->kopi->id);

    // Kasir lain menjual stok kopi yang tersisa.
    $this->kopi->forceFill(['stock' => 1])->saveQuietly();

    $component->call('openPayment')->call('quickCash', 10000)->call('pay')
        ->assertSet('modal', null)
        ->assertSet('stockProblems.0.name', 'Kopi Sachet')
        ->assertSee('Stok tidak cukup, kurangi qty');

    expect(Sale::count())->toBe(0);
});

test('tahan transaksi lalu lanjutkan', function () {
    $customer = Customer::factory()->create(['name' => 'Bu Siti']);

    $component = Livewire::test(Terminal::class)
        ->call('add', $this->teh->id)
        ->call('selectCustomer', $customer->id)
        ->call('openHold')
        ->assertSet('holdLabel', 'Bu Siti')
        ->call('confirmHold')
        ->assertSet('cart', [])
        ->assertSet('customerId', null);

    $held = HeldCart::sole();
    expect($held->user_id)->toBe($this->kasir->id)->and((float) $held->total)->toBe(5000.0);

    $component->call('openHeld')->assertSee('Bu Siti')
        ->call('resume', $held->id)
        ->assertSet('cart.p'.$this->teh->id.'.qty', 1)
        ->assertSet('customerId', $customer->id);

    expect(HeldCart::count())->toBe(0);
});

test('tidak bisa melanjutkan transaksi tertunda milik kasir lain', function () {
    $lain = userWithRole(Role::Kasir);
    $held = HeldCart::create(['user_id' => $lain->id, 'label' => 'Punya orang', 'payload' => ['items' => [['product_id' => $this->teh->id, 'qty' => 1]]], 'total' => 5000]);

    Livewire::test(Terminal::class)
        ->assertDontSee('Punya orang')
        ->call('resume', $held->id)
        ->assertSet('cart', [])
        ->assertDispatched('toast');

    expect(HeldCart::count())->toBe(1);
});

test('tambah pelanggan cepat dari layar kasir', function () {
    Livewire::test(Terminal::class)
        ->call('openCustomer')
        ->set('customerSearch', '0812 9999 8888')
        ->call('openQuickCustomer')
        ->assertSet('newCustomer.phone', '0812 9999 8888')
        ->call('saveQuickCustomer')
        ->assertHasErrors('newCustomer.name')
        ->set('newCustomer.name', 'Pak Joko')
        ->call('saveQuickCustomer')
        ->assertHasNoErrors()
        ->assertSet('modal', null);

    $customer = Customer::firstWhere('name', 'Pak Joko');
    expect($customer->phone)->toBe('081299998888');
});

test('user tanpa akses kasir ditolak', function () {
    loginAs(Role::Manajer);

    $this->get(route('pos.index'))->assertForbidden();
    Livewire::test(Terminal::class)->assertForbidden();
});
