<?php

use App\Enums\Role;
use App\Enums\StockMovementType;
use App\Exceptions\BusinessException;
use App\Livewire\Tables\StockCardTable;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\PurchaseService;
use App\Services\StockAdjustmentService;
use App\Services\StockService;
use Livewire\Livewire;

test('kartu stok menampilkan saldo awal, masuk, keluar, dan saldo akhir periode', function () {
    $user = loginAs(Role::Manajer);
    $product = Product::factory()->create(['name' => 'Kopi Bubuk']);
    $stock = app(StockService::class);

    $this->travelTo(now()->setDate(2026, 10, 15));
    $stock->initial($product, 50); // sebelum periode

    $this->travelTo(now()->setDate(2026, 11, 3));
    $purchase = app(PurchaseService::class)->create([
        'supplier_id' => Supplier::factory()->create()->id, 'purchase_date' => '2026-11-03',
        'items' => [['product_id' => $product->id, 'qty' => 20, 'cost_price' => 1000]],
    ], $user);

    $this->travelTo(now()->setDate(2026, 11, 10));
    app(StockAdjustmentService::class)->create([['product_id' => $product->id, 'physical_stock' => 64, 'reason' => 'rusak']], $user);

    $response = $this->get(route('stock-cards.show', ['product' => $product->id, 'dari' => '2026-11-01', 'sampai' => '2026-11-30']));

    $response->assertOk()
        ->assertViewHas('opening', 50.0)
        ->assertViewHas('totalIn', 20.0)
        ->assertViewHas('totalOut', 6.0)
        ->assertViewHas('closing', 64.0)
        ->assertSee($purchase->purchase_number)
        ->assertSee(route('purchases.show', $purchase), false)
        ->assertSee('Penyesuaian')
        ->assertDontSee('Stok awal'); // pergerakan Oktober di luar periode

    // Filter jenis
    $this->get(route('stock-cards.show', ['product' => $product->id, 'dari' => '2026-11-01', 'sampai' => '2026-11-30', 'jenis' => 'purchase']))
        ->assertOk()->assertViewHas('movements', fn ($m) => $m->count() === 1 && $m->first()->type === StockMovementType::Purchase);

    $this->get(route('stock-cards.show', ['product' => $product->id, 'dari' => '2026-11-30', 'sampai' => '2026-11-01']))
        ->assertSessionHasErrors('sampai');
});

test('kartu stok tetap bisa dibuka untuk produk yang sudah dihapus', function () {
    loginAs(Role::Admin);
    $product = Product::factory()->create();
    $product->delete();

    $this->get(route('stock-cards.show', $product->id))->assertOk()->assertSee('produk terhapus');
});

test('daftar kartu stok bisa dicari', function () {
    loginAs(Role::Manajer);
    Product::factory()->create(['name' => 'Kecap Manis']);
    Product::factory()->create(['name' => 'Saus Sambal']);

    $this->get(route('stock-cards.index'))->assertOk();
    Livewire::test(StockCardTable::class)->set('search', 'kecap')->assertSee('Kecap Manis')->assertDontSee('Saus Sambal');
});

test('StockService menolak stok minus dan saldo pergerakan selalu konsisten', function () {
    loginAs(Role::Admin);
    $product = Product::factory()->withStock(5)->create();
    $stock = app(StockService::class);

    expect(fn () => $stock->move($product, -6, StockMovementType::Sale))->toThrow(BusinessException::class);
    expect((float) $product->fresh()->stock)->toBe(5.0)->and($product->stockMovements()->count())->toBe(0);

    $stock->move($product, -2, StockMovementType::Sale);
    $stock->move($product, 10, StockMovementType::Purchase);

    $movements = $product->stockMovements()->orderBy('id')->get();
    expect($movements->pluck('stock_before')->map(fn ($v) => (float) $v)->all())->toBe([5.0, 3.0])
        ->and($movements->pluck('stock_after')->map(fn ($v) => (float) $v)->all())->toBe([3.0, 13.0])
        ->and((float) $product->fresh()->stock)->toBe(13.0);
});

test('notifikasi stok menipis tampil di topbar untuk manajer, tidak untuk kasir', function () {
    Product::factory()->withStock(1)->create(['name' => 'Yakult Menipis', 'min_stock' => 5]);
    Product::factory()->withStock(0)->create(['name' => 'Roti Habis', 'min_stock' => 2]);
    Product::factory()->inactive()->withStock(0)->create(['name' => 'Produk Nonaktif', 'min_stock' => 5]);
    Product::factory()->withStock(50)->create(['name' => 'Aman Sentosa', 'min_stock' => 5]);

    loginAs(Role::Manajer);
    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('2 produk stok menipis')
        ->assertSee('Yakult Menipis')->assertSee('Roti Habis')
        ->assertDontSee('Produk Nonaktif')->assertDontSee('Aman Sentosa')
        ->assertSee(route('products.index', ['stok' => 'menipis']), false);

    loginAs(Role::Kasir);
    $this->get(route('dashboard'))->assertOk()->assertDontSee('produk stok menipis')->assertDontSee('Yakult Menipis');
});
