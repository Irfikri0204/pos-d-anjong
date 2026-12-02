<?php

use App\Enums\Role;
use App\Enums\StockMovementType;
use App\Exports\ProductsExport;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Services\ProductImportService;
use App\Support\ProductCode;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Buat file .xlsx sungguhan berisi judul kolom template + baris data.
 */
function excelUpload(array $rows, array $headings = ProductsExport::HEADINGS): UploadedFile
{
    $export = new class(array_merge([$headings], $rows)) implements FromArray
    {
        public function __construct(private array $rows) {}

        public function array(): array
        {
            return $this->rows;
        }
    };

    $path = tempnam(sys_get_temp_dir(), 'imp').'.xlsx';
    file_put_contents($path, Excel::raw($export, Maatwebsite\Excel\Excel::XLSX));

    return new UploadedFile($path, 'produk.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
}

beforeEach(function () {
    $this->minuman = Category::factory()->create(['name' => 'Minuman', 'code' => 'MNM']);
    $this->botol = Unit::factory()->create(['name' => 'Botol', 'allow_decimal' => false]);
    $this->kg = Unit::factory()->create(['name' => 'Kg', 'allow_decimal' => true]);
});

test('download template import berisi sheet produk, panduan, kategori, satuan', function () {
    loginAs(Role::Manajer);

    $response = $this->get(route('products.import.template'))->assertOk();
    $response->assertDownload('template-import-produk.xlsx');

    $sheets = Excel::toArray(new class implements ToArray
    {
        public function array(array $array): void {}
    }, $response->getFile()->getPathname());

    expect($sheets)->toHaveCount(4)
        ->and($sheets[0][0])->toBe(ProductsExport::HEADINGS)
        ->and(collect($sheets[2])->pluck(0))->toContain('Minuman');
});

test('import membuat produk baru dengan SKU/barcode otomatis dan stok awal tercatat', function () {
    $user = loginAs(Role::Manajer);

    $file = excelUpload([
        ['', '', 'Air Mineral 600ml', 'Minuman', 'Botol', 2800, 'Rp 3.500', 24, 6, 'Ya'],
        ['', '4006381333931', 'Gula Curah', 'mnm', 'kg', 13500, 15500, '10,5', 2, 'tidak'],
        ['', '', 'Contoh Produk Baru (hapus baris ini)', 'Minuman', 'Botol', 1, 2, 3, 0, 'Ya'],
    ]);

    $this->post(route('products.import.store'), ['file' => $file])
        ->assertRedirect(route('products.index'))
        ->assertSessionHas('success', 'Import selesai: 2 produk baru.');

    $air = Product::firstWhere('name', 'Air Mineral 600ml');
    expect($air->sku)->toBe('MNM-0001')
        ->and(ProductCode::isValidEan13($air->barcode))->toBeTrue()
        ->and((float) $air->cost_price)->toBe(2800.0)
        ->and((float) $air->selling_price)->toBe(3500.0)
        ->and((float) $air->stock)->toBe(24.0)
        ->and($air->is_active)->toBeTrue();

    $gula = Product::firstWhere('name', 'Gula Curah');
    expect($gula->sku)->toBe('MNM-0002')
        ->and($gula->barcode)->toBe('4006381333931')
        ->and($gula->unit_id)->toBe($this->kg->id)
        ->and((float) $gula->stock)->toBe(10.5)
        ->and($gula->is_active)->toBeFalse();

    $movement = $air->stockMovements()->sole();
    expect($movement->type)->toBe(StockMovementType::Initial)
        ->and($movement->notes)->toBe('Stok awal (import Excel)')
        ->and($movement->user_id)->toBe($user->id);

    expect(Product::where('name', 'like', '%hapus baris ini%')->exists())->toBeFalse();
});

test('import dengan SKU yang sudah ada memperbarui produk tanpa mengubah stok', function () {
    loginAs(Role::Admin);
    $product = Product::factory()->for($this->minuman)->for($this->botol)->withStock(30)
        ->create(['sku' => 'MNM-0001', 'barcode' => '4006381333931', 'name' => 'Nama Lama', 'selling_price' => 1000]);

    $file = excelUpload([['MNM-0001', '', 'Nama Baru', 'Minuman', 'Botol', 4000, 3500, 999, 5, 'Ya']]);

    $this->post(route('products.import.store'), ['file' => $file])
        ->assertSessionHas('success', 'Import selesai: 1 produk diperbarui.')
        ->assertSessionHas('warning');

    $product->refresh();
    expect($product->name)->toBe('Nama Baru')
        ->and((float) $product->selling_price)->toBe(3500.0)
        ->and($product->barcode)->toBe('4006381333931') // barcode kosong = tetap
        ->and((float) $product->stock)->toBe(30.0)
        ->and($product->stockMovements()->count())->toBe(0);
});

test('import dibatalkan seluruhnya bila ada baris yang salah, dengan nomor baris', function () {
    loginAs(Role::Admin);

    $file = excelUpload([
        ['', '', 'Produk Valid', 'Minuman', 'Botol', 1000, 1500, 5, 1, 'Ya'],
        ['', '', '', 'Tidak Ada', 'Botol', 'abc', 1500, 1.5, 1, 'Ya'],
        ['', '4006381333932', 'Barcode Salah', 'Minuman', 'Lusin', 1000, 1500, 1, 0, 'Ya'],
        ['X-1', '', 'Dobel A', 'Minuman', 'Botol', 1000, 1500, 1, 0, 'Ya'],
        ['X-1', '', 'Dobel B', 'Minuman', 'Botol', 1000, 1500, 1, 0, 'Ya'],
    ]);

    $this->post(route('products.import.store'), ['file' => $file])
        ->assertSessionHas('error')
        ->assertSessionHas('importErrors', function (array $errors) {
            expect(array_keys($errors))->toBe([3, 4, 6])
                ->and(implode(' ', $errors[3]))->toContain('Nama Produk wajib diisi')
                ->toContain('Kategori "Tidak Ada" tidak ditemukan')
                ->toContain('Harga Beli harus berupa angka')
                ->toContain('tidak mendukung angka pecahan')
                ->and(implode(' ', $errors[4]))->toContain('Satuan "Lusin" tidak ditemukan')->toContain('EAN-13 tidak valid')
                ->and($errors[6][0])->toContain('muncul lebih dari sekali (baris 5)');

            return true;
        });

    expect(Product::count())->toBe(0);
});

test('format angka teks Indonesia dari CSV dibaca benar', function () {
    loginAs(Role::Admin);

    $result = app(ProductImportService::class)->import([[
        'sku' => '', 'barcode' => 2000000000015.0, 'nama_produk' => 'Minyak Curah', 'kategori' => 'Minuman', 'satuan' => 'Kg',
        'harga_beli' => '2.800', 'harga_jual' => 'Rp 1.250,75', 'stok' => '2,5', 'stok_minimum' => '', 'aktif' => '',
    ]]);

    expect($result->hasErrors())->toBeFalse();

    $product = Product::firstWhere('name', 'Minyak Curah');
    expect($product->barcode)->toBe('2000000000015')
        ->and((float) $product->cost_price)->toBe(2800.0)
        ->and((float) $product->selling_price)->toBe(1250.75)
        ->and((float) $product->stock)->toBe(2.5)
        ->and((float) $product->min_stock)->toBe(0.0)
        ->and($product->is_active)->toBeTrue();
});

test('file kosong atau bukan excel ditolak', function () {
    loginAs(Role::Admin);

    $this->post(route('products.import.store'), ['file' => excelUpload([])])
        ->assertSessionHas('importErrors', fn ($e) => str_contains($e[0][0], 'tidak berisi data'));

    $this->post(route('products.import.store'), ['file' => UploadedFile::fake()->create('foto.jpg', 10, 'image/jpeg')])
        ->assertSessionHasErrors('file');
});

test('export Excel mengikuti filter dan bisa di-import kembali', function () {
    loginAs(Role::Manajer);
    Product::factory()->for($this->minuman)->for($this->botol)->withStock(12)->create(['name' => 'Air Mineral', 'sku' => 'MNM-0001', 'barcode' => '2000000000015']);
    Product::factory()->for($this->minuman)->for($this->botol)->inactive()->create(['name' => 'Soda Lama']);

    $response = $this->get(route('products.export', ['status' => 'aktif']))->assertOk();

    $rows = Excel::toArray(new class implements ToArray
    {
        public function array(array $array): void {}
    }, $response->getFile()->getPathname())[0];

    expect($rows)->toHaveCount(2)
        ->and($rows[0])->toBe(ProductsExport::HEADINGS)
        ->and($rows[1][0])->toBe('MNM-0001')
        ->and($rows[1][1])->toBe('2000000000015') // tetap teks, bukan 2E+12
        ->and($rows[1][2])->toBe('Air Mineral');

    // Round-trip: file export langsung di-import => produk diperbarui, tidak ada duplikat.
    $file = new UploadedFile($response->getFile()->getPathname(), 'export.xlsx', null, null, true);
    $this->post(route('products.import.store'), ['file' => $file])->assertSessionHas('success', 'Import selesai: 1 produk diperbarui.');
    expect(Product::count())->toBe(2);
});
