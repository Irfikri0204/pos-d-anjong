<?php

use App\Enums\ReportType;
use App\Enums\StockMovementType;
use App\Models\CashShift;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Services\ReportService;
use App\Support\ProductCode;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ProductionSeeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Activitylog\Models\Activity;

test('seeder demo: master data lengkap dan 30 hari transaksi yang konsisten', function () {
    $this->travelTo(now()->setTime(15, 0));
    $this->seed(DatabaseSeeder::class);

    expect(Category::count())->toBe(8)
        ->and(Unit::count())->toBe(6)
        ->and(Product::count())->toBe(50)
        ->and(Supplier::count())->toBe(5)
        ->and(Customer::count())->toBe(20)
        ->and(User::count())->toBe(3)
        ->and(StockMovement::where('type', StockMovementType::Initial)->count())->toBe(50)
        ->and(Activity::count())->toBe(0)
        ->and(now()->format('H:i'))->toBe('15:00'); // waktu tiruan seeder tidak bocor

    // Ada penjualan di setiap hari dari 30 hari terakhir, tidak ada yang di masa depan.
    $series = app(ReportService::class)->dailySeries(30);
    expect(collect($series)->every(fn ($d) => $d['total'] > 0))->toBeTrue()
        ->and(Sale::where('created_at', '>', now())->exists())->toBeFalse();

    // Stok tiap produk = jumlah kartu stoknya, tidak ada yang minus, dan ada contoh stok menipis.
    $sums = StockMovement::groupBy('product_id')->selectRaw('product_id, SUM(qty) as qty')->pluck('qty', 'product_id');
    Product::all()->each(function (Product $p) use ($sums) {
        expect((float) $sums[$p->id])->toBe((float) $p->stock)
            ->and((float) $p->stock)->toBeGreaterThanOrEqual(0.0)
            ->and(ProductCode::isValidEan13($p->barcode))->toBeTrue();
    });
    expect(Product::lowStock()->count())->toBeGreaterThan(0);

    // Uang: total pembayaran = total transaksi, dan poin pelanggan = jumlah poin transaksinya.
    expect((float) SalePayment::sum('amount'))->toBe((float) Sale::sum('total'));
    Customer::all()->each(fn (Customer $c) => expect($c->points)->toBe((int) $c->sales()->valid()->sum('points_earned')));

    // Hanya shift hari ini yang masih terbuka.
    expect(CashShift::count())->toBe(30)->and(CashShift::open()->count())->toBe(1);

    // Semua laporan terisi.
    foreach (ReportType::cases() as $type) {
        expect(app(ReportService::class)->build($type, now()->subDays(29), now())->rows)->not->toBeEmpty();
    }
});

test('seeder produksi hanya membuat admin dengan password acak, tanpa data contoh', function () {
    $this->seed(ProductionSeeder::class);
    $this->seed(ProductionSeeder::class); // aman dijalankan ulang

    $admin = User::sole();
    expect($admin->hasRole('Admin'))->toBeTrue()
        ->and(Hash::check('password', $admin->password))->toBeFalse()
        ->and(Product::count() + Customer::count() + Sale::count())->toBe(0)
        ->and(Unit::count())->toBe(7)
        ->and(setting('invoice_prefix'))->toBe('INV');
});
