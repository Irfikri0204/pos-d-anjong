<?php

use App\Enums\Role;
use App\Enums\StockMovementType;
use App\Livewire\PurchaseItems;
use App\Livewire\Tables\PurchaseTable;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\Unit;
use App\Services\PurchaseService;
use Livewire\Livewire;

beforeEach(function () {
    $this->supplier = Supplier::factory()->create(['name' => 'CV Maju Jaya']);
    $this->teh = Product::factory()->withStock(10)->create(['name' => 'Teh Botol', 'cost_price' => 4000, 'selling_price' => 5000]);
    $this->gula = Product::factory()
        ->for(Unit::factory()->create(['name' => 'Kg', 'allow_decimal' => true]))
        ->withStock(2.5)->create(['name' => 'Gula Pasir', 'cost_price' => 15000]);
});

function purchasePayload(array $items, array $overrides = []): array
{
    return array_merge([
        'supplier_id' => test()->supplier->id,
        'purchase_date' => now()->toDateString(),
        'reference_number' => 'FAK-001',
        'notes' => 'Kiriman rutin',
        'items' => $items,
    ], $overrides);
}

test('pembelian menambah stok, mencatat kartu stok, dan memperbarui harga beli', function () {
    $manajer = loginAs(Role::Manajer);

    $this->get(route('purchases.create'))->assertOk()->assertSee('CV Maju Jaya');

    $response = $this->post(route('purchases.store'), purchasePayload([
        ['product_id' => $this->teh->id, 'qty' => 24, 'cost_price' => 4200],
        ['product_id' => $this->gula->id, 'qty' => 12.5, 'cost_price' => 15000],
    ]));

    $purchase = Purchase::sole();
    $response->assertRedirect(route('purchases.show', $purchase))->assertSessionHas('success');

    expect($purchase->purchase_number)->toBe('PO-'.now()->format('Ymd').'-0001')
        ->and((float) $purchase->total)->toBe(24 * 4200 + 12.5 * 15000.0)
        ->and($purchase->user_id)->toBe($manajer->id)
        ->and($purchase->items)->toHaveCount(2);

    $this->teh->refresh();
    expect((float) $this->teh->stock)->toBe(34.0)
        ->and((float) $this->teh->cost_price)->toBe(4200.0)
        ->and((float) $this->gula->fresh()->stock)->toBe(15.0);

    $movement = $this->teh->stockMovements()->sole();
    expect($movement->type)->toBe(StockMovementType::Purchase)
        ->and((float) $movement->qty)->toBe(24.0)
        ->and((float) $movement->stock_before)->toBe(10.0)
        ->and((float) $movement->stock_after)->toBe(34.0)
        ->and($movement->reference->is($purchase))->toBeTrue()
        ->and($movement->user_id)->toBe($manajer->id);

    $this->get(route('purchases.show', $purchase))->assertOk()->assertSee('Teh Botol')->assertSee('Rp 288.300');
});

test('nomor pembelian berurutan per hari dan reset di hari berikutnya', function () {
    $user = userWithRole(Role::Admin);
    $service = app(PurchaseService::class);
    $item = fn () => [['product_id' => $this->teh->id, 'qty' => 1, 'cost_price' => 4000]];

    $this->travelTo(now()->setDate(2026, 11, 24)->setTime(10, 0));
    $a = $service->create(purchasePayload($item()), $user);
    $b = $service->create(purchasePayload($item()), $user);

    $this->travelTo(now()->setDate(2026, 11, 25)->setTime(8, 0));
    $c = $service->create(purchasePayload($item()), $user);

    expect([$a->purchase_number, $b->purchase_number, $c->purchase_number])
        ->toBe(['PO-20261124-0001', 'PO-20261124-0002', 'PO-20261125-0001']);
});

test('total dihitung ulang di server, mengabaikan angka dari browser', function () {
    loginAs(Role::Admin);

    $this->post(route('purchases.store'), purchasePayload([
        ['product_id' => $this->teh->id, 'qty' => 2, 'cost_price' => 1000, 'subtotal' => 999999],
    ], ['total' => 1]));

    expect((float) Purchase::sole()->total)->toBe(2000.0)
        ->and((float) Purchase::sole()->items->first()->subtotal)->toBe(2000.0);
});

test('validasi pembelian: item wajib, qty > 0, satuan bulat, tanggal, supplier terhapus', function () {
    loginAs(Role::Admin);

    $this->post(route('purchases.store'), purchasePayload([]))
        ->assertSessionHasErrors(['items' => 'Tambahkan minimal satu barang yang dibeli.']);

    $this->post(route('purchases.store'), purchasePayload([
        ['product_id' => $this->teh->id, 'qty' => 0, 'cost_price' => 4000],
        ['product_id' => $this->teh->id, 'qty' => 1.5, 'cost_price' => -1],
    ], ['purchase_date' => now()->addDay()->toDateString()]))
        ->assertSessionHasErrors(['items.0.qty', 'items.1.product_id', 'items.1.cost_price', 'purchase_date']);

    $this->post(route('purchases.store'), purchasePayload([['product_id' => $this->teh->id, 'qty' => 1.5, 'cost_price' => 1]]))
        ->assertSessionHasErrors('items.0.qty');

    $this->supplier->delete();
    $this->post(route('purchases.store'), purchasePayload([['product_id' => $this->teh->id, 'qty' => 1, 'cost_price' => 1]]))
        ->assertSessionHasErrors('supplier_id');

    expect(Purchase::count())->toBe(0)->and((float) $this->teh->fresh()->stock)->toBe(10.0);
});

test('form pembelian Livewire: scan barcode menambah qty dan menampilkan error server', function () {
    loginAs(Role::Admin);

    Livewire::test(PurchaseItems::class, ['serverErrors' => ['items.0.qty' => ['Qty harus lebih dari 0.']]])
        ->set('search', $this->teh->barcode)->call('addFirst')
        ->set('search', $this->teh->barcode)->call('addFirst')
        ->assertSet('items.0.qty', 2.0)
        ->assertSet('items.0.cost_price', 4000.0)
        ->assertSet('serverErrors', [])
        ->set('search', 'gula')->call('addFirst')
        ->assertCount('items', 2)
        ->assertSee('Rp 23.000') // 2 x 4.000 + 1 x 15.000
        ->call('remove', 0)
        ->assertCount('items', 1)
        ->set('search', 'tidak-ada-xyz')->call('addFirst')
        ->assertDispatched('toast');
});

test('daftar pembelian bisa difilter supplier dan tanggal', function () {
    $user = loginAs(Role::Manajer);
    $other = Supplier::factory()->create(['name' => 'PT Lain']);
    $service = app(PurchaseService::class);
    $item = [['product_id' => $this->teh->id, 'qty' => 1, 'cost_price' => 4000]];

    $service->create(purchasePayload($item, ['reference_number' => 'FAK-LAMA', 'purchase_date' => now()->subDays(10)->toDateString()]), $user);
    $service->create(purchasePayload($item, ['reference_number' => 'FAK-BARU', 'supplier_id' => $other->id]), $user);

    $this->get(route('purchases.index'))->assertOk();

    Livewire::test(PurchaseTable::class)
        ->assertSee('FAK-LAMA')->assertSee('FAK-BARU')
        ->set('filterSupplier', (string) $other->id)->assertSee('FAK-BARU')->assertDontSee('FAK-LAMA')
        ->set('filterSupplier', '')
        ->set('filterFrom', now()->subDays(2)->toDateString())->assertSee('FAK-BARU')->assertDontSee('FAK-LAMA')
        ->call('resetFilters')
        ->set('search', 'lama')->assertSee('FAK-LAMA')->assertDontSee('FAK-BARU');
});

test('kasir tidak bisa mengakses pembelian', function () {
    loginAs(Role::Kasir);

    $this->get(route('purchases.index'))->assertForbidden();
    $this->post(route('purchases.store'), purchasePayload([['product_id' => $this->teh->id, 'qty' => 1, 'cost_price' => 1]]))->assertForbidden();
});
