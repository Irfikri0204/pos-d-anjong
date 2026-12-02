<?php

use App\Enums\Role;
use App\Enums\StockMovementType;
use App\Livewire\ProductLabelPicker;
use App\Livewire\Tables\ProductTable;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Support\ProductCode;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function productPayload(array $overrides = []): array
{
    $category = Category::firstWhere('code', 'MNM') ?? Category::factory()->create(['code' => 'MNM']);
    $unit = Unit::firstWhere('name', 'Botol') ?? Unit::factory()->create(['name' => 'Botol', 'allow_decimal' => false]);

    return array_merge([
        'name' => 'Teh Botol 450ml',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'cost_price' => 4000,
        'selling_price' => 5000,
        'min_stock' => 12,
        'initial_stock' => 48,
        'is_active' => '1',
    ], $overrides);
}

test('tambah produk: SKU & barcode otomatis, stok awal tercatat di kartu stok', function () {
    $admin = loginAs(Role::Admin);

    $this->get(route('products.create'))->assertOk();

    $response = $this->post(route('products.store'), productPayload());

    $product = Product::firstWhere('name', 'Teh Botol 450ml');
    $response->assertRedirect(route('products.show', $product))->assertSessionHas('success');

    expect($product->sku)->toBe('MNM-0001')
        ->and(ProductCode::isValidEan13($product->barcode))->toBeTrue()
        ->and((float) $product->stock)->toBe(48.0);

    $movement = $product->stockMovements()->sole();
    expect($movement->type)->toBe(StockMovementType::Initial)
        ->and((float) $movement->qty)->toBe(48.0)
        ->and((float) $movement->stock_before)->toBe(0.0)
        ->and((float) $movement->stock_after)->toBe(48.0)
        ->and($movement->user_id)->toBe($admin->id);
});

test('produk tanpa stok awal tidak membuat pergerakan stok', function () {
    loginAs(Role::Admin);

    $this->post(route('products.store'), productPayload(['initial_stock' => 0]))->assertSessionHasNoErrors();

    expect(Product::firstWhere('name', 'Teh Botol 450ml')->stockMovements()->count())->toBe(0);
});

test('SKU & barcode manual dipakai bila diisi, dan barcode EAN-13 salah ditolak', function () {
    loginAs(Role::Admin);

    $this->post(route('products.store'), productPayload(['barcode' => '4006381333932']))
        ->assertSessionHasErrors(['barcode' => 'Barcode EAN-13 tidak valid (digit terakhir/checksum salah). Periksa kembali angkanya.']);

    $this->post(route('products.store'), productPayload(['sku' => 'teh-01', 'barcode' => '4006381333931']))->assertSessionHasNoErrors();

    $product = Product::firstWhere('sku', 'TEH-01');
    expect($product->barcode)->toBe('4006381333931');
});

test('SKU dan barcode harus unik termasuk terhadap produk yang sudah dihapus', function () {
    loginAs(Role::Admin);
    $trashed = Product::factory()->create(['sku' => 'DUP-1', 'barcode' => '4006381333931']);
    $trashed->delete();

    $this->post(route('products.store'), productPayload(['sku' => 'DUP-1', 'barcode' => '4006381333931']))
        ->assertSessionHasErrors(['sku', 'barcode']);
});

test('harga jual di bawah harga beli tetap tersimpan dengan peringatan', function () {
    loginAs(Role::Admin);

    $this->post(route('products.store'), productPayload(['cost_price' => 6000, 'selling_price' => 5000]))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('warning', fn ($msg) => str_contains($msg, 'lebih rendah dari harga beli'));

    expect(Product::where('name', 'Teh Botol 450ml')->exists())->toBeTrue();
});

test('satuan non-pecahan menolak stok desimal, satuan pecahan menerimanya', function () {
    loginAs(Role::Admin);

    $this->post(route('products.store'), productPayload(['initial_stock' => 1.5]))
        ->assertSessionHasErrors(['initial_stock' => 'Satuan Botol tidak mendukung angka pecahan.']);

    $kg = Unit::factory()->create(['name' => 'Kg', 'allow_decimal' => true]);
    $this->post(route('products.store'), productPayload(['name' => 'Gula Curah', 'unit_id' => $kg->id, 'initial_stock' => 2.5]))
        ->assertSessionHasNoErrors();

    expect((float) Product::firstWhere('name', 'Gula Curah')->stock)->toBe(2.5);
});

test('ubah produk tidak mengubah stok dan menolak field stok', function () {
    loginAs(Role::Manajer);
    $product = Product::factory()->withStock(10)->create();

    $this->get(route('products.edit', $product))->assertOk();

    $payload = [
        'sku' => $product->sku, 'barcode' => $product->barcode, 'name' => 'Nama Baru',
        'category_id' => $product->category_id, 'unit_id' => $product->unit_id,
        'cost_price' => 1000, 'selling_price' => 2000, 'min_stock' => 3, 'is_active' => '0',
    ];

    $this->put(route('products.update', $product), $payload + ['initial_stock' => 999])->assertSessionHasErrors('initial_stock');

    $this->put(route('products.update', $product), $payload)->assertRedirect(route('products.show', $product));

    $product->refresh();
    expect($product->name)->toBe('Nama Baru')
        ->and($product->is_active)->toBeFalse()
        ->and((float) $product->stock)->toBe(10.0);
});

test('upload, ganti, dan hapus foto produk', function () {
    Storage::fake('public');
    loginAs(Role::Admin);

    $this->post(route('products.store'), productPayload(['image' => UploadedFile::fake()->image('teh.jpg', 400, 400)]))
        ->assertSessionHasNoErrors();

    $product = Product::firstWhere('name', 'Teh Botol 450ml');
    Storage::disk('public')->assertExists($product->image);
    $old = $product->image;

    $base = $product->only(['sku', 'barcode', 'name', 'category_id', 'unit_id', 'cost_price', 'selling_price', 'min_stock']) + ['is_active' => '1'];

    $this->put(route('products.update', $product), $base + ['image' => UploadedFile::fake()->image('baru.png')]);
    $product->refresh();
    Storage::disk('public')->assertMissing($old);
    Storage::disk('public')->assertExists($product->image);

    $this->put(route('products.update', $product), $base + ['remove_image' => '1']);
    expect($product->fresh()->image)->toBeNull();

    $this->post(route('products.store'), productPayload(['name' => 'Bukan Gambar', 'image' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')]))
        ->assertSessionHasErrors('image');
});

test('halaman detail menampilkan barcode, harga, dan pergerakan stok', function () {
    loginAs(Role::Manajer);
    $this->post(route('products.store'), productPayload());
    $product = Product::firstWhere('name', 'Teh Botol 450ml');

    $this->get(route('products.show', $product))
        ->assertOk()
        ->assertSee($product->barcode)
        ->assertSee('<svg', false)
        ->assertSee('Rp 5.000')
        ->assertSee('Stok Awal');
});

test('generate kode mengembalikan SKU sesuai kategori dan EAN-13 valid', function () {
    loginAs(Role::Admin);
    $category = Category::factory()->create(['code' => 'SNK']);

    $this->getJson(route('products.codes', ['category_id' => $category->id]))
        ->assertOk()
        ->assertJson(['sku' => 'SNK-0001'])
        ->assertJsonPath('barcode', fn ($code) => ProductCode::isValidEan13($code));
});

test('hapus produk = soft delete, lalu bisa dipulihkan oleh admin', function () {
    loginAs(Role::Admin);
    $product = Product::factory()->create();

    $this->delete(route('products.destroy', $product))->assertRedirect(route('products.index'));
    expect($product->fresh()->trashed())->toBeTrue();

    $this->get(route('products.show', $product))->assertNotFound();

    $this->post(route('products.restore', $product->id))->assertRedirect(route('products.show', $product));
    expect($product->fresh()->trashed())->toBeFalse();
});

test('hak akses produk per role', function () {
    $product = Product::factory()->create();

    loginAs(Role::Manajer);
    $this->get(route('products.index'))->assertOk();
    $this->delete(route('products.destroy', $product))->assertForbidden();
    $this->post(route('products.restore', $product->id))->assertForbidden();

    loginAs(Role::Kasir);
    $this->get(route('products.index'))->assertForbidden();
    $this->get(route('products.show', $product))->assertForbidden();
    $this->get(route('products.create'))->assertForbidden();
    $this->get(route('products.export'))->assertForbidden();
});

test('tabel produk: cari barcode, filter kategori, status, dan stok', function () {
    loginAs(Role::Admin);
    $minuman = Category::factory()->create(['name' => 'Minuman']);
    $snack = Category::factory()->create(['name' => 'Snack']);

    Product::factory()->for($minuman)->withStock(50)->create(['name' => 'Air Mineral', 'barcode' => '4006381333931', 'min_stock' => 5]);
    Product::factory()->for($minuman)->withStock(2)->create(['name' => 'Soda Jeruk', 'min_stock' => 5]);
    Product::factory()->for($snack)->withStock(0)->create(['name' => 'Keripik Pedas', 'min_stock' => 5]);
    Product::factory()->for($snack)->inactive()->withStock(10)->create(['name' => 'Wafer Lama']);
    Product::factory()->for($snack)->create(['name' => 'Produk Terhapus'])->delete();

    Livewire::test(ProductTable::class)
        ->assertSee('Air Mineral')->assertDontSee('Produk Terhapus')
        ->set('search', '4006381333931')->assertSee('Air Mineral')->assertDontSee('Soda Jeruk')
        ->set('search', '')
        ->set('filterCategory', (string) $snack->id)->assertSee('Keripik Pedas')->assertDontSee('Air Mineral')
        ->set('filterCategory', '')
        ->set('filterStock', 'menipis')->assertSee('Soda Jeruk')->assertDontSee('Keripik Pedas')->assertDontSee('Air Mineral')
        ->set('filterStock', 'habis')->assertSee('Keripik Pedas')->assertDontSee('Soda Jeruk')
        ->set('filterStock', '')
        ->set('filterStatus', 'nonaktif')->assertSee('Wafer Lama')->assertDontSee('Air Mineral')
        ->set('filterStatus', 'dihapus')->assertSee('Produk Terhapus')->assertSee('Pulihkan')
        ->call('resetFilters')->assertSet('filterStatus', '')->assertSee('Air Mineral');
});

test('manajer tidak bisa melihat produk terhapus lewat filter', function () {
    loginAs(Role::Manajer);
    Product::factory()->create(['name' => 'Produk Terhapus'])->delete();

    Livewire::test(ProductTable::class)->set('filterStatus', 'dihapus')->assertDontSee('Produk Terhapus');
});

test('cetak label: picker menambah produk via scan dan PDF berhasil dibuat', function () {
    loginAs(Role::Manajer);
    $a = Product::factory()->create(['name' => 'Kopi Sachet', 'barcode' => '4006381333931']);
    $b = Product::factory()->create(['name' => 'Teh Celup']);

    $this->get(route('products.labels.create', ['produk' => [$b->id]]))->assertOk()->assertSee('Teh Celup');

    Livewire::test(ProductLabelPicker::class, ['preselected' => [$b->id]])
        ->set('search', '4006381333931')
        ->call('addFirst')
        ->assertSet("items.{$a->id}", 1)
        ->set("items.{$a->id}", 9999)
        ->assertSet("items.{$a->id}", ProductLabelPicker::MAX_PER_PRODUCT)
        ->call('remove', $b->id)
        ->assertSee('Kopi Sachet');

    $response = $this->post(route('products.labels.print'), [
        'items' => [['product_id' => $a->id, 'qty' => 6], ['product_id' => $b->id, 'qty' => 2]],
        'columns' => 4, 'show_name' => '1', 'show_price' => '1',
    ]);

    $response->assertOk()->assertHeader('content-type', 'application/pdf');
    expect($response->getContent())->toStartWith('%PDF');
});

test('cetak label menolak input tidak valid', function () {
    loginAs(Role::Admin);
    $product = Product::factory()->create();

    $this->post(route('products.labels.print'), ['items' => [], 'columns' => 4])->assertSessionHasErrors('items');
    $this->post(route('products.labels.print'), ['items' => [['product_id' => $product->id, 'qty' => 0]], 'columns' => 7])
        ->assertSessionHasErrors(['items.0.qty', 'columns']);
});
