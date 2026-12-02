<?php

use App\Enums\Role;
use App\Livewire\Tables\ActivityLogTable;
use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\PurchaseService;
use App\Services\ShiftService;
use App\Services\StockAdjustmentService;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

test('log menampilkan siapa melakukan apa dalam bahasa Indonesia', function () {
    $admin = userWithRole(Role::Admin, ['name' => 'Bu Admin']);
    $this->actingAs($admin);

    $product = Product::factory()->create(['name' => 'Teh Kotak', 'selling_price' => 5000]);
    $category = Category::factory()->create(['name' => 'Minuman Dingin']);
    $product->update(['selling_price' => 6000, 'category_id' => $category->id, 'is_active' => false]);
    $product->delete();

    $this->get(route('activity-logs.index'))->assertOk()->assertSee('Log Aktivitas');

    Livewire::test(ActivityLogTable::class)
        ->set('filterModule', 'produk')
        ->assertSee('Bu Admin')
        ->assertSeeInOrder(['Hapus produk Teh Kotak', 'Ubah produk Teh Kotak', 'Tambah produk Teh Kotak'])
        ->assertSee('Harga jual')->assertSee('Rp 5.000')->assertSee('Rp 6.000')
        ->assertSee('Minuman Dingin')
        ->assertDontSee('selling_price')->assertDontSee('updated');
});

test('login, shift, pembelian, dan penyesuaian stok tercatat', function () {
    $admin = userWithRole(Role::Admin, ['name' => 'Bu Admin']);
    $this->post('/login', ['email' => $admin->email, 'password' => 'password']);

    $product = Product::factory()->create();
    $shift = app(ShiftService::class)->open($admin, 100000);
    app(ShiftService::class)->close($shift, 99000);
    $purchase = app(PurchaseService::class)->create(['supplier_id' => Supplier::factory()->create()->id, 'purchase_date' => now()->toDateString(),
        'items' => [['product_id' => $product->id, 'qty' => 5, 'cost_price' => 1000]]], $admin);
    app(StockAdjustmentService::class)->create([['product_id' => $product->id, 'physical_stock' => 4, 'reason' => 'rusak']], $admin);

    Livewire::test(ActivityLogTable::class)
        ->set('perPage', 50)
        ->assertSee('Login')
        ->assertSee("Buka shift #{$shift->id}")->assertSee("Tutup shift #{$shift->id}")->assertSee('-Rp 1.000')
        ->assertSee('Pembelian '.$purchase->purchase_number)
        ->assertSee('Penyesuaian stok ADJ-');

    $this->post(route('logout'));
    expect(Activity::where('description', 'Logout')->value('causer_id'))->toBe($admin->id);
});

test('log bisa difilter user, tanggal, dan dicari', function () {
    $admin = userWithRole(Role::Admin);
    $manajer = userWithRole(Role::Manajer);
    $this->actingAs($manajer);
    Category::factory()->create(['name' => 'Dibuat Manajer']);
    $this->actingAs($admin);
    Category::factory()->create(['name' => 'Dibuat Admin']);

    Livewire::test(ActivityLogTable::class)
        ->set('filterUser', (string) $manajer->id)->assertSee('Dibuat Manajer')->assertDontSee('Dibuat Admin')
        ->set('filterUser', '')
        ->set('search', 'dibuat admin')->assertSee('Dibuat Admin')->assertDontSee('Dibuat Manajer')
        ->call('resetFilters')
        ->set('filterFrom', now()->addDay()->toDateString())->assertSee('Belum ada aktivitas');
});
