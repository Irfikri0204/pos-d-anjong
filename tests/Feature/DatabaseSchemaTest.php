<?php

use App\Enums\DiscountType;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\SaleStatus;
use App\Exceptions\BusinessException;
use App\Models\CashShift;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Setting;
use App\Services\SettingService;
use App\Support\ProductCode;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Buat penjualan minimal langsung di DB (CheckoutService dibuat di Fase 5).
 */
function makeSale(array $attributes = []): Sale
{
    $kasir = userWithRole(Role::Kasir);
    $shift = CashShift::factory()->for($kasir)->create();

    return Sale::create(array_merge([
        'invoice_number' => 'INV-TEST-'.uniqid(),
        'user_id' => $kasir->id,
        'cash_shift_id' => $shift->id,
        'payment_method' => PaymentMethod::Cash,
        'gross_amount' => 10000,
        'subtotal' => 10000,
        'total' => 10000,
        'paid_amount' => 10000,
    ], $attributes));
}

test('semua tabel wajib tersedia', function () {
    $tables = ['users', 'roles', 'permissions', 'categories', 'units', 'products', 'suppliers', 'customers',
        'sales', 'sale_items', 'sale_payments', 'sale_returns', 'sale_return_items', 'purchases', 'purchase_items',
        'stock_adjustments', 'stock_movements', 'cash_shifts', 'held_carts', 'settings', 'activity_log'];

    foreach ($tables as $table) {
        expect(Schema::hasTable($table))->toBeTrue("Tabel {$table} tidak ada");
    }
});

test('tidak ada kolom FLOAT/DOUBLE dan kolom uang memakai DECIMAL(15,2)', function () {
    $db = DB::getDatabaseName();

    $floats = DB::table('information_schema.COLUMNS')
        ->where('TABLE_SCHEMA', $db)->whereIn('DATA_TYPE', ['float', 'double'])->count();
    expect($floats)->toBe(0);

    $moneyColumns = [
        'products' => ['cost_price', 'selling_price'],
        'sales' => ['subtotal', 'discount_amount', 'tax_amount', 'total', 'paid_amount', 'change_amount'],
        'sale_items' => ['price', 'cost_price', 'discount', 'subtotal'],
        'sale_payments' => ['amount'],
        'purchases' => ['total'],
        'cash_shifts' => ['opening_cash', 'expected_cash', 'actual_cash', 'difference'],
    ];

    foreach ($moneyColumns as $table => $columns) {
        foreach ($columns as $column) {
            $type = DB::table('information_schema.COLUMNS')
                ->where(['TABLE_SCHEMA' => $db, 'TABLE_NAME' => $table, 'COLUMN_NAME' => $column])
                ->value('COLUMN_TYPE');
            expect($type)->toBe('decimal(15,2)', "{$table}.{$column}");
        }
    }
});

test('generator SKU berurutan per kategori', function () {
    $category = Category::factory()->create(['code' => 'MNM']);

    expect(ProductCode::nextSku($category))->toBe('MNM-0001');

    Product::factory()->for($category)->create(['sku' => 'MNM-0001']);
    Product::factory()->for($category)->create(['sku' => 'MNM-0007']);

    expect(ProductCode::nextSku($category))->toBe('MNM-0008');
});

test('barcode EAN-13 hasil generate valid dan checksum dihitung benar', function () {
    // Contoh baku EAN-13: 4006381333931 (checksum = 1)
    expect(ProductCode::ean13Checksum('400638133393'))->toBe(1)
        ->and(ProductCode::isValidEan13('4006381333931'))->toBeTrue()
        ->and(ProductCode::isValidEan13('4006381333932'))->toBeFalse()
        ->and(ProductCode::isValidEan13('12345'))->toBeFalse();

    foreach (range(1, 20) as $i) {
        $code = ProductCode::generateEan13();
        expect($code)->toStartWith('20')->and(ProductCode::isValidEan13($code))->toBeTrue();
    }
});

test('stok produk tidak bisa diisi lewat mass assignment', function () {
    $product = Product::factory()->create();

    expect(fn () => $product->update(['stock' => 999]))
        ->toThrow(MassAssignmentException::class);
});

test('produk yang sudah terjual tidak bisa dihapus permanen, tetapi bisa soft delete', function () {
    $product = Product::factory()->create();
    $sale = makeSale();

    SaleItem::create([
        'sale_id' => $sale->id, 'product_id' => $product->id, 'product_name' => $product->name,
        'sku' => $product->sku, 'unit_name' => 'Pcs', 'price' => 10000, 'cost_price' => 8000,
        'qty' => 1, 'subtotal' => 10000,
    ]);

    $product->delete();
    expect($product->fresh()->trashed())->toBeTrue();

    expect(fn () => $product->forceDelete())->toThrow(BusinessException::class);
    expect(Product::withTrashed()->find($product->id))->not->toBeNull();
});

test('produk yang belum terjual boleh dihapus permanen', function () {
    $product = Product::factory()->create();
    $product->forceDelete();

    expect(Product::withTrashed()->find($product->id))->toBeNull();
});

test('scope stok menipis dan pencarian produk', function () {
    Product::factory()->withStock(2)->create(['name' => 'Kopi Hitam', 'min_stock' => 5]);
    Product::factory()->withStock(50)->create(['name' => 'Teh Manis', 'min_stock' => 5]);

    expect(Product::lowStock()->pluck('name')->all())->toBe(['Kopi Hitam'])
        ->and(Product::search('teh')->count())->toBe(1);
});

test('total belanja pelanggan dihitung dari penjualan valid dikurangi retur', function () {
    $customer = Customer::factory()->create();

    makeSale(['customer_id' => $customer->id, 'total' => 50000, 'returned_amount' => 5000]);
    makeSale(['customer_id' => $customer->id, 'total' => 20000]);
    makeSale(['customer_id' => $customer->id, 'total' => 99000, 'status' => SaleStatus::Voided]);

    expect((float) Customer::withTotalSpent()->find($customer->id)->total_spent)->toBe(65000.0);
});

test('relasi shift aktif kasir', function () {
    $kasir = userWithRole(Role::Kasir);
    CashShift::factory()->for($kasir)->closed()->create();

    expect($kasir->activeShift)->toBeNull();

    $open = CashShift::factory()->for($kasir)->create();
    expect($kasir->fresh()->activeShift->id)->toBe($open->id);
});

test('enum diskon menghitung nominal dan persen tanpa melebihi dasar', function () {
    expect(DiscountType::Nominal->amount(10000, 2500))->toBe(2500.0)
        ->and(DiscountType::Percent->amount(10000, 10))->toBe(1000.0)
        ->and(DiscountType::Nominal->amount(10000, 50000))->toBe(10000.0)
        ->and(DiscountType::Percent->amount(10000, 150))->toBe(10000.0)
        ->and(DiscountType::Percent->amount(10000, -5))->toBe(0.0);
});

test('pengaturan disimpan di database, di-cache, dan di-cast sesuai tipe', function () {
    $settings = app(SettingService::class);

    expect(setting('store_name'))->toBe("Toko D'Anjong")
        ->and(setting('tax_enabled'))->toBeFalse();

    $settings->set(['tax_enabled' => true, 'tax_rate' => '11.5', 'store_name' => 'Toko Baru', 'kunci_asing' => 'x']);

    expect(setting('tax_enabled'))->toBeTrue()
        ->and(setting('tax_rate'))->toBe(11.5)
        ->and(setting('store_name'))->toBe('Toko Baru')
        ->and(Setting::where('key', 'kunci_asing')->exists())->toBeFalse();

    // Perubahan langsung di DB tidak terbaca sampai cache di-flush.
    Setting::where('key', 'store_name')->update(['value' => 'Diubah Langsung']);
    expect(app(SettingService::class)->get('store_name'))->toBe('Toko Baru');

    $settings->flush();
    expect(setting('store_name'))->toBe('Diubah Langsung');
});
