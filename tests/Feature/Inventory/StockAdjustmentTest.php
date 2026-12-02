<?php

use App\Enums\AdjustmentReason;
use App\Enums\Role;
use App\Enums\StockMovementType;
use App\Livewire\StockAdjustmentItems;
use App\Livewire\Tables\StockAdjustmentTable;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockAdjustment;
use App\Services\StockAdjustmentService;
use Livewire\Livewire;

test('penyesuaian stok mencatat selisih dan pergerakan stok untuk banyak produk', function () {
    $user = loginAs(Role::Manajer);
    $a = Product::factory()->withStock(20)->create(['name' => 'Kopi', 'cost_price' => 1000]);
    $b = Product::factory()->withStock(5)->create(['name' => 'Gula', 'cost_price' => 2000]);
    $c = Product::factory()->withStock(8)->create(['name' => 'Teh']);

    $this->get(route('stock-adjustments.create', ['produk' => [$a->id]]))->assertOk()->assertSee('Kopi');

    $response = $this->post(route('stock-adjustments.store'), [
        'notes' => 'Opname akhir bulan',
        'items' => [
            ['product_id' => $a->id, 'physical_stock' => 17, 'reason' => 'rusak'],
            ['product_id' => $b->id, 'physical_stock' => 6, 'reason' => 'stock_opname'],
            ['product_id' => $c->id, 'physical_stock' => 8, 'reason' => 'stock_opname'],
        ],
    ]);

    $number = 'ADJ-'.now()->format('Ymd').'-0001';
    $response->assertRedirect(route('stock-adjustments.show', $number))
        ->assertSessionHas('success', "Penyesuaian {$number} tersimpan: 2 dari 3 produk berubah stoknya.");

    expect((float) $a->fresh()->stock)->toBe(17.0)
        ->and((float) $b->fresh()->stock)->toBe(6.0)
        ->and((float) $c->fresh()->stock)->toBe(8.0)
        ->and(StockAdjustment::where('adjustment_number', $number)->count())->toBe(3);

    $adjA = StockAdjustment::where('product_id', $a->id)->sole();
    expect((float) $adjA->system_stock)->toBe(20.0)
        ->and((float) $adjA->difference)->toBe(-3.0)
        ->and($adjA->reason)->toBe(AdjustmentReason::Damaged)
        ->and($adjA->user_id)->toBe($user->id);

    $movement = $a->stockMovements()->sole();
    expect($movement->type)->toBe(StockMovementType::Adjustment)
        ->and((float) $movement->qty)->toBe(-3.0)
        ->and($movement->reference->is($adjA))->toBeTrue();

    // Produk tanpa selisih: tercatat di dokumen opname, tapi tidak membuat pergerakan stok.
    expect($c->stockMovements()->count())->toBe(0);

    // Nilai selisih: -3 x 1.000 + 1 x 2.000 = -1.000
    $this->get(route('stock-adjustments.show', $number))->assertOk()->assertSee('-Rp 1.000')->assertSee('Barang rusak');
});

test('selisih dihitung dari stok sistem saat disimpan, bukan saat form dibuka', function () {
    $user = userWithRole(Role::Admin);
    $product = Product::factory()->withStock(10)->create();

    // Stok berubah (mis. ada penjualan) setelah form dibuka dengan stok sistem 10.
    $product->forceFill(['stock' => 7])->saveQuietly();

    app(StockAdjustmentService::class)->create([['product_id' => $product->id, 'physical_stock' => 9, 'reason' => 'stock_opname']], $user);

    $adj = StockAdjustment::sole();
    expect((float) $adj->system_stock)->toBe(7.0)->and((float) $adj->difference)->toBe(2.0)
        ->and((float) $product->fresh()->stock)->toBe(9.0);
});

test('validasi penyesuaian: stok fisik negatif, pecahan pada pcs, alasan tidak valid, Lainnya wajib catatan', function () {
    loginAs(Role::Admin);
    $product = Product::factory()->withStock(10)->create();

    $this->post(route('stock-adjustments.store'), ['items' => []])->assertSessionHasErrors('items');

    $this->post(route('stock-adjustments.store'), ['items' => [
        ['product_id' => $product->id, 'physical_stock' => -1, 'reason' => 'ngawur'],
    ]])->assertSessionHasErrors(['items.0.physical_stock', 'items.0.reason']);

    $this->post(route('stock-adjustments.store'), ['items' => [
        ['product_id' => $product->id, 'physical_stock' => 2.5, 'reason' => 'lainnya'],
    ]])->assertSessionHasErrors(['items.0.physical_stock', 'notes' => 'Catatan wajib diisi bila ada alasan "Lainnya".']);

    expect(StockAdjustment::count())->toBe(0)->and((float) $product->fresh()->stock)->toBe(10.0);
});

test('form penyesuaian Livewire: muat per kategori, tolak duplikat, terapkan alasan', function () {
    loginAs(Role::Admin);
    $category = Category::factory()->create();
    Product::factory()->for($category)->withStock(3)->count(3)->create();
    Product::factory()->for($category)->inactive()->create();
    $other = Product::factory()->withStock(4)->create(['name' => 'Produk Lain']);

    Livewire::test(StockAdjustmentItems::class)
        ->set('categoryToLoad', (string) $category->id)->call('loadCategory')
        ->assertCount('items', 3)
        ->assertSet('items.0.physical_stock', 3.0)
        ->set('search', $other->sku)->call('addFirst')
        ->assertCount('items', 4)
        ->set('search', $other->sku)->call('addFirst')
        ->assertCount('items', 4)
        ->set('items.3.physical_stock', 1)
        ->assertSee('1 berselisih')
        ->set('defaultReason', 'hilang')->call('applyReasonToAll')
        ->assertSet('items.2.reason', 'hilang')
        ->call('clear')->assertCount('items', 0);
});

test('daftar penyesuaian bisa difilter alasan dan arah selisih', function () {
    $user = loginAs(Role::Manajer);
    $a = Product::factory()->withStock(10)->create(['name' => 'Produk Rusak']);
    $b = Product::factory()->withStock(10)->create(['name' => 'Produk Lebih']);

    app(StockAdjustmentService::class)->create([
        ['product_id' => $a->id, 'physical_stock' => 8, 'reason' => 'rusak'],
        ['product_id' => $b->id, 'physical_stock' => 12, 'reason' => 'stock_opname'],
    ], $user);

    $this->get(route('stock-adjustments.index'))->assertOk();

    Livewire::test(StockAdjustmentTable::class)
        ->set('filterReason', 'rusak')->assertSee('Produk Rusak')->assertDontSee('Produk Lebih')
        ->set('filterReason', '')
        ->set('filterDifference', 'naik')->assertSee('Produk Lebih')->assertDontSee('Produk Rusak');
});

test('kasir tidak bisa mengakses penyesuaian stok dan kartu stok', function () {
    loginAs(Role::Kasir);

    $this->get(route('stock-adjustments.index'))->assertForbidden();
    $this->get(route('stock-cards.index'))->assertForbidden();
});
