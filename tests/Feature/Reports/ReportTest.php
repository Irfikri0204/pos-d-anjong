<?php

use App\Enums\PaymentMethod;
use App\Enums\ReportType;
use App\Enums\Role;
use App\Exports\ReportExport;
use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\CheckoutService;
use App\Services\PurchaseService;
use App\Services\ReportService;
use App\Services\ReturnService;
use App\Services\SettingService;
use App\Services\ShiftService;
use App\Services\StockService;
use App\Services\VoidService;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Skenario (PPN 10%):
 * - 10 Nov, Ani : 4 teh @5.000 (HPP 3.000), diskon transaksi 10% => 18.000 + PPN 1.800 = 19.800
 * - 10 Nov, Budi: 2 kopi @10.000 (HPP 6.000)                     => 20.000 + PPN 2.000 = 22.000, lalu retur 1 kopi = 11.000
 * - 12 Nov, Ani : 1 teh + 1 kopi                                 => 15.000 + PPN 1.500 = 16.500
 * - 12 Nov, Ani : 5 teh, di-VOID (tidak boleh dihitung)
 */
beforeEach(function () {
    app(SettingService::class)->set(['tax_enabled' => true, 'tax_rate' => 10]);
    $this->travelTo(now()->setDate(2026, 11, 1)->setTime(9, 0));

    $this->teh = Product::factory()->for(Category::factory()->create(['name' => 'Minuman']))->create(['name' => 'Teh', 'cost_price' => 3000, 'selling_price' => 5000]);
    $this->kopi = Product::factory()->for(Category::factory()->create(['name' => 'Kopi & Susu']))->create(['name' => '=Kopi', 'cost_price' => 6000, 'selling_price' => 10000]);
    app(StockService::class)->initial($this->teh, 100);
    app(StockService::class)->initial($this->kopi, 50);

    $this->ani = userWithRole(Role::Kasir, ['name' => 'Ani']);
    $this->budi = userWithRole(Role::Kasir, ['name' => 'Budi']);
    $this->manajer = userWithRole(Role::Manajer);
    $checkout = app(CheckoutService::class);
    $cash = [['method' => 'cash', 'amount' => 100000]];

    $this->travelTo(now()->setDate(2026, 11, 10)->setTime(10, 0));
    $this->shiftAni = app(ShiftService::class)->open($this->ani, 50000);
    app(ShiftService::class)->open($this->budi, 0);
    $checkout->checkout($this->ani, ['items' => [['product_id' => $this->teh->id, 'qty' => 4]], 'discount_type' => 'percent', 'discount_value' => 10, 'payments' => $cash]);
    $kopiSale = $checkout->checkout($this->budi, ['items' => [['product_id' => $this->kopi->id, 'qty' => 2]], 'payments' => $cash]);

    $this->travelTo(now()->setDate(2026, 11, 12)->setTime(23, 30)); // dekat tengah malam: harus tetap masuk 12 Nov
    $checkout->checkout($this->ani, ['items' => [['product_id' => $this->teh->id, 'qty' => 1], ['product_id' => $this->kopi->id, 'qty' => 1]], 'payments' => $cash]);
    $void = $checkout->checkout($this->ani, ['items' => [['product_id' => $this->teh->id, 'qty' => 5]], 'payments' => $cash]);
    app(VoidService::class)->void($void, $this->manajer, 'Salah input');

    // Retur dilakukan 12 Nov, tetapi dikurangkan dari transaksi asal (10 Nov).
    app(ReturnService::class)->create($kopiSale, [['sale_item_id' => $kopiSale->items()->value('id'), 'qty' => 1]], PaymentMethod::Cash, 'Rusak', $this->manajer);

    $this->travelTo(now()->setDate(2026, 11, 15)->setTime(12, 0));
});

function buildReport(ReportType $type, string $from = '2026-11-01', string $to = '2026-11-30', string $group = 'hari')
{
    return app(ReportService::class)->build($type, Carbon::parse($from), Carbon::parse($to), $group);
}

test('penjualan harian: diskon, PPN, retur, dan void dihitung benar', function () {
    $report = buildReport(ReportType::Sales);

    expect($report->rows)->toHaveCount(2)
        ->and($report->rows[0])->toBe(['period' => '2026-11-10', 'transactions' => 2.0, 'gross' => 40000.0, 'discount' => 2000.0,
            'tax' => 3800.0, 'total' => 41800.0, 'returned' => 11000.0, 'net' => 30800.0])
        ->and($report->rows[1]['period'])->toBe('2026-11-12')
        ->and($report->rows[1]['net'])->toBe(16500.0)
        ->and($report->totals['net'])->toBe(47300.0);

    expect(buildReport(ReportType::Sales, '2026-11-12', '2026-11-12')->totals['net'])->toBe(16500.0);

    $monthly = buildReport(ReportType::Sales, group: 'bulan');
    expect($monthly->rows)->toHaveCount(1)->and($monthly->rows[0]['period'])->toBe('2026-11')->and($monthly->rows[0]['net'])->toBe(47300.0);
});

test('laba kotor = omzet tanpa PPN - HPP, memakai harga beli saat transaksi', function () {
    $this->teh->update(['cost_price' => 4999]); // perubahan harga beli tidak mengubah laporan lama

    $report = buildReport(ReportType::Profit);

    // 10 Nov: 18.000 + 10.000 (1 kopi tersisa) = 28.000; HPP 4x3.000 + 1x6.000 = 18.000
    expect($report->rows[0]['revenue'])->toBe(28000.0)
        ->and($report->rows[0]['cost'])->toBe(18000.0)
        ->and($report->rows[0]['profit'])->toBe(10000.0)
        // 12 Nov: 15.000 - 9.000
        ->and($report->rows[1]['profit'])->toBe(6000.0)
        ->and($report->totals['revenue'])->toBe(43000.0)
        ->and($report->totals['profit'])->toBe(16000.0)
        ->and(round($report->totals['margin'], 1))->toBe(37.2);
});

test('laporan per produk, per kategori, dan laba kotor menghasilkan total yang sama', function () {
    $products = buildReport(ReportType::Products);
    $rows = collect($products->rows)->keyBy('name');

    expect($rows['Teh']['qty'])->toBe(5.0)
        ->and($rows['Teh']['revenue'])->toBe(23000.0)   // 18.000 + 5.000
        ->and($rows['Teh']['profit'])->toBe(8000.0)
        ->and($rows['=Kopi']['qty'])->toBe(2.0)         // 3 terjual, 1 diretur
        ->and($rows['=Kopi']['revenue'])->toBe(20000.0);

    $categories = buildReport(ReportType::Categories);
    $profit = buildReport(ReportType::Profit);

    foreach (['revenue', 'cost', 'profit'] as $key) {
        expect($products->totals[$key])->toBe($profit->totals[$key])
            ->and($categories->totals[$key])->toBe($profit->totals[$key]);
    }

    $summary = app(ReportService::class)->summary(now()->startOfMonth(), now());
    expect($summary['profit'])->toBe(16000.0)->and($summary['net_sales'])->toBe(47300.0)->and($summary['transactions'])->toBe(3);
});

test('penjualan per kasir', function () {
    $rows = collect(buildReport(ReportType::Cashiers)->rows)->keyBy('name');

    expect($rows['Ani'])->toMatchArray(['transactions' => 2.0, 'net' => 36300.0, 'average' => 18150.0])
        ->and($rows['Budi'])->toMatchArray(['transactions' => 1.0, 'total' => 22000.0, 'returned' => 11000.0, 'net' => 11000.0]);
});

test('laporan stok menampilkan posisi per tanggal yang dipilih', function () {
    $stock = fn (string $date) => collect(buildReport(ReportType::Stock, to: $date)->rows)->keyBy('name');

    expect($stock('2026-11-05')['Teh']['stock'])->toBe(100.0)
        ->and($stock('2026-11-10')['Teh']['stock'])->toBe(96.0)
        ->and($stock('2026-11-10')['=Kopi']['stock'])->toBe(48.0)
        ->and($stock('2026-11-15')['Teh']['stock'])->toBe(95.0)
        ->and($stock('2026-11-15')['Teh']['stock_value'])->toBe(285000.0)
        ->and($stock('2026-11-15')['=Kopi']['stock'])->toBe(48.0); // 50 - 3 + retur 1
});

test('laporan pembelian dan shift', function () {
    app(PurchaseService::class)->create([
        'supplier_id' => Supplier::factory()->create(['name' => 'CV Maju'])->id, 'purchase_date' => '2026-11-14', 'reference_number' => 'F-1',
        'items' => [['product_id' => $this->teh->id, 'qty' => 10, 'cost_price' => 3000]],
    ], $this->manajer);

    expect(buildReport(ReportType::Purchases)->rows[0])->toMatchArray(['supplier' => 'CV Maju', 'items' => 1.0, 'total' => 30000.0])
        ->and(buildReport(ReportType::Purchases, '2026-11-15')->rows)->toBe([]);

    app(ShiftService::class)->close($this->shiftAni, 86000); // 50.000 + 19.800 + 16.500 = 86.300
    $rows = collect(buildReport(ReportType::Shifts)->rows)->keyBy('name');
    expect($rows['Ani'])->toMatchArray(['status' => 'Ditutup', 'transactions' => 2.0, 'total' => 36300.0, 'expected_cash' => 86300.0, 'difference' => -300.0])
        ->and($rows['Budi'])->toMatchArray(['status' => 'Terbuka', 'actual_cash' => null]);
});

test('semua laporan bisa dibuka serta di-export Excel dan PDF', function (ReportType $type) {
    $this->actingAs($this->manajer);
    $query = ['dari' => '2026-11-01', 'sampai' => '2026-11-30'];

    $this->get(route('reports.show', [$type, ...$query]))->assertOk()->assertSee($type->label());
    $this->get(route('reports.excel', [$type, ...$query]))->assertOk()->assertDownload();

    $pdf = $this->get(route('reports.pdf', [$type, ...$query]))->assertOk()->assertHeader('content-type', 'application/pdf');
    expect($pdf->getContent())->toStartWith('%PDF');
})->with(ReportType::cases());

test('isi Excel sama dengan laporan, angka tetap angka, dan nama berawalan = bukan rumus', function () {
    $this->actingAs($this->manajer);
    $file = $this->get(route('reports.excel', [ReportType::Products, 'dari' => '2026-11-01', 'sampai' => '2026-11-30']))->getFile()->getPathname();

    $rows = Excel::toArray(new class implements ToArray
    {
        public function array(array $array): void {}
    }, $file)[0];

    $header = ReportExport::HEADER_ROW - 1;
    expect($rows[$header][1])->toBe('Produk')
        ->and($rows[$header + 1][1])->toBe('Teh')
        ->and($rows[$header + 1][5])->toEqual(23000)
        ->and($rows[$header + 2][1])->toBe('=Kopi')
        ->and($rows[$header + 3][0])->toBe('TOTAL')
        ->and($rows[$header + 3][7])->toEqual(16000);
});

test('filter tanggal tidak valid kembali ke laporan dengan pesan error', function () {
    $this->actingAs($this->manajer);

    $this->get(route('reports.show', [ReportType::Sales, 'dari' => '2026-11-30', 'sampai' => '2026-11-01']))
        ->assertRedirect(route('reports.show', ReportType::Sales))
        ->assertSessionHasErrors(['sampai' => 'Tanggal akhir tidak boleh sebelum tanggal awal.']);

    $this->get(route('reports.show', [ReportType::Stock, 'sampai' => '2026-10-01']))->assertOk(); // posisi stok: "dari" diabaikan
    $this->get('/reports/ngawur')->assertNotFound();
});

test('kasir tidak bisa membuka laporan', function () {
    $this->actingAs($this->ani);

    $this->get(route('reports.index'))->assertForbidden();
    $this->get(route('reports.show', ReportType::Profit))->assertForbidden();
    $this->get(route('reports.excel', ReportType::Profit))->assertForbidden();
    $this->get(route('reports.pdf', ReportType::Profit))->assertForbidden();
});

test('dashboard toko: ringkasan hari ini, grafik, produk terlaris, transaksi terakhir', function () {
    $this->travelTo(now()->setDate(2026, 11, 12)->setTime(23, 45));

    $this->actingAs($this->manajer)->get(route('dashboard'))
        ->assertOk()
        ->assertViewIs('dashboard.store')
        ->assertViewHas('today', fn ($t) => $t['net_sales'] === 16500.0 && $t['transactions'] === 1 && $t['profit'] === 6000.0)
        ->assertViewHas('series', fn ($s) => count($s) === 30 && end($s)['total'] === 16500.0 && $s[28]['total'] === 0.0 && $s[27]['total'] === 30800.0)
        ->assertViewHas('topProducts', fn ($p) => $p->pluck('name')->all() === ['Teh', '=Kopi'] && $p[0]->qty === 5.0)
        ->assertViewHas('latestSales', fn ($s) => $s->count() === 4);
});

test('dashboard kasir hanya berisi data shift miliknya', function () {
    $this->actingAs($this->ani)->get(route('dashboard'))
        ->assertOk()
        ->assertViewIs('dashboard.cashier')
        ->assertViewHas('summary', fn ($s) => $s['gross_sales'] === 36300.0)
        ->assertViewHas('latestSales', fn ($s) => $s->count() === 3 && $s->every(fn ($sale) => $sale->user_id === $this->ani->id))
        ->assertDontSee('Laba kotor');

    app(ShiftService::class)->close($this->shiftAni, 0);
    $this->get(route('dashboard'))->assertOk()->assertSee('Anda belum membuka shift');
});
