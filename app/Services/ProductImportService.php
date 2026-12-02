<?php

namespace App\Services;

use App\Http\Requests\ProductRequest;
use App\Imports\ProductsImport;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Import produk dari Excel/CSV dengan prinsip "semua atau tidak sama sekali":
 * seluruh baris divalidasi dulu; bila ada satu error, tidak ada data yang disimpan.
 * - SKU sudah ada  => produk diperbarui (stok tidak diubah).
 * - SKU baru/kosong => produk dibuat + stok awal dicatat di kartu stok.
 */
class ProductImportService
{
    public const MAX_ROWS = 2000;

    private const TEMPLATE_MARKER = '(hapus baris ini)';

    /** @var Collection<string, Category> */
    private Collection $categories;

    /** @var Collection<string, Unit> */
    private Collection $units;

    public function __construct(private ProductService $products) {}

    public function importFile(UploadedFile $file): ProductImportResult
    {
        $reader = new ProductsImport;
        Excel::import($reader, $file);

        return $this->import($reader->rows);
    }

    /**
     * @param  list<array<string, mixed>>  $rows  baris dengan key judul kolom (slug)
     */
    public function import(array $rows): ProductImportResult
    {
        $result = new ProductImportResult;

        $this->categories = Category::all()->flatMap(fn (Category $c) => [
            mb_strtolower($c->name) => $c,
            mb_strtolower($c->code) => $c,
        ]);
        $this->units = Unit::all()->keyBy(fn (Unit $u) => mb_strtolower($u->name));

        $prepared = [];
        $seenSku = [];
        $seenBarcode = [];

        foreach ($rows as $index => $raw) {
            $line = $index + 2; // baris 1 = judul kolom
            $row = $this->normalize($raw);

            if ($this->isBlank($row)) {
                continue;
            }

            if (str_contains(mb_strtolower((string) $row['name']), self::TEMPLATE_MARKER)) {
                $result->skipped++;

                continue;
            }

            if (count($prepared) + count($result->errors) >= self::MAX_ROWS) {
                $result->addError($line, 'Jumlah baris melebihi batas '.angka(self::MAX_ROWS).' baris per import.');
                break;
            }

            $existing = $row['sku'] ? Product::withTrashed()->where('sku', $row['sku'])->first() : null;
            $errors = $this->validate($row, $existing);

            if ($row['sku'] && isset($seenSku[$row['sku']])) {
                $errors[] = "SKU {$row['sku']} muncul lebih dari sekali (baris {$seenSku[$row['sku']]}).";
            }
            if ($row['barcode'] && isset($seenBarcode[$row['barcode']])) {
                $errors[] = "Barcode {$row['barcode']} muncul lebih dari sekali (baris {$seenBarcode[$row['barcode']]}).";
            }

            if ($row['sku']) {
                $seenSku[$row['sku']] ??= $line;
            }
            if ($row['barcode']) {
                $seenBarcode[$row['barcode']] ??= $line;
            }

            if ($errors) {
                foreach ($errors as $message) {
                    $result->addError($line, $message);
                }

                continue;
            }

            $prepared[] = [$row, $existing];
        }

        if ($result->hasErrors()) {
            return $result;
        }

        if ($prepared === []) {
            $result->addError(0, 'File tidak berisi data produk. Isi minimal satu baris di bawah judul kolom.');

            return $result;
        }

        DB::transaction(function () use ($prepared, $result) {
            foreach ($prepared as [$row, $existing]) {
                $data = [
                    'sku' => $row['sku'],
                    'barcode' => $row['barcode'],
                    'name' => $row['name'],
                    'category_id' => $this->categories[mb_strtolower($row['category'])]->id,
                    'unit_id' => $this->units[mb_strtolower($row['unit'])]->id,
                    'cost_price' => $row['cost_price'],
                    'selling_price' => $row['selling_price'],
                    'min_stock' => $row['min_stock'] ?? 0,
                    'is_active' => $row['is_active'],
                ];

                if ($existing) {
                    // Barcode kosong di file = biarkan barcode lama.
                    $data['barcode'] = $data['barcode'] ?: $existing->barcode;
                    $this->products->update($existing, $data);
                    $result->updated++;
                } else {
                    $this->products->create($data + ['initial_stock' => $row['stock'] ?? 0], null, 'Stok awal (import Excel)');
                    $result->created++;
                }

                if ((float) $data['selling_price'] < (float) $data['cost_price']) {
                    $result->belowCost[] = $data['name'];
                }
            }
        });

        return $result;
    }

    /**
     * Ubah satu baris mentah dari Excel ke bentuk standar.
     */
    private function normalize(array $raw): array
    {
        $get = fn (string ...$keys) => collect($keys)->map(fn ($k) => $raw[$k] ?? null)->first(fn ($v) => $v !== null && $v !== '');

        return [
            'sku' => ($sku = $this->text($get('sku'))) !== null ? strtoupper($sku) : null,
            'barcode' => $this->text($get('barcode')),
            'name' => $this->text($get('nama_produk', 'nama')),
            'category' => $this->text($get('kategori')),
            'unit' => $this->text($get('satuan')),
            'cost_price' => $this->number($get('harga_beli')),
            'selling_price' => $this->number($get('harga_jual')),
            'stock' => $this->number($get('stok', 'stok_awal')),
            'min_stock' => $this->number($get('stok_minimum', 'stok_min')),
            'is_active' => $this->boolean($get('aktif', 'status')),
        ];
    }

    private function validate(array $row, ?Product $existing): array
    {
        if ($existing?->trashed()) {
            return ["SKU {$row['sku']} milik produk yang sudah dihapus. Pulihkan produk tersebut atau gunakan SKU lain."];
        }

        $unit = $row['unit'] ? $this->units[mb_strtolower($row['unit'])] ?? null : null;
        $wholeNumber = function (string $attribute, mixed $value, \Closure $fail) use ($unit) {
            if (is_numeric($value) && $unit && ! $unit->allow_decimal && floor((float) $value) != (float) $value) {
                $fail("Satuan {$unit->name} tidak mendukung angka pecahan pada kolom :attribute.");
            }
        };

        $validator = Validator::make($row, [
            'sku' => ['nullable', 'string', 'max:50', 'regex:/^[A-Z0-9\-_.]+$/'],
            'barcode' => ['nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9\-]+$/',
                Rule::unique('products', 'barcode')->ignore($existing?->id), ProductRequest::ean13Rule()],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', function ($attribute, $value, $fail) {
                if (! isset($this->categories[mb_strtolower((string) $value)])) {
                    $fail("Kategori \"{$value}\" tidak ditemukan.");
                }
            }],
            'unit' => ['required', function ($attribute, $value, $fail) use ($unit) {
                if (! $unit) {
                    $fail("Satuan \"{$value}\" tidak ditemukan.");
                }
            }],
            'cost_price' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'selling_price' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'stock' => ['nullable', 'numeric', 'min:0', 'max:9999999999', $wholeNumber],
            'min_stock' => ['nullable', 'numeric', 'min:0', 'max:9999999999', $wholeNumber],
        ], [
            'barcode.unique' => 'Barcode :input sudah dipakai produk lain.',
            'sku.regex' => 'SKU hanya boleh berisi huruf, angka, tanda minus, titik, dan garis bawah.',
            'barcode.regex' => 'Barcode hanya boleh berisi huruf, angka, dan tanda minus.',
        ], [
            'sku' => 'SKU', 'barcode' => 'Barcode', 'name' => 'Nama Produk', 'category' => 'Kategori', 'unit' => 'Satuan',
            'cost_price' => 'Harga Beli', 'selling_price' => 'Harga Jual', 'stock' => 'Stok', 'min_stock' => 'Stok Minimum',
        ]);

        return $validator->errors()->all();
    }

    private function isBlank(array $row): bool
    {
        return collect($row)->except('is_active')->every(fn ($v) => $v === null || $v === '');
    }

    private function text(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        // Angka besar (barcode) yang terbaca sebagai float: tulis ulang tanpa notasi ilmiah.
        if (is_float($value) && floor($value) == $value) {
            $value = number_format($value, 0, '', '');
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /**
     * Terima 15000, "15000", "15.000", "Rp 15.000", "12,5", "1.250,75".
     */
    private function number(mixed $value): mixed
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_int($value) || is_float($value)) {
            return $value;
        }

        $clean = preg_replace('/^rp\.?\s*/i', '', trim((string) $value));
        $clean = str_replace(' ', '', $clean);

        if (preg_match('/^-?\d{1,3}(\.\d{3})+(,\d+)?$/', $clean)) {
            $clean = str_replace(['.', ','], ['', '.'], $clean); // format Indonesia 1.250,75
        } else {
            $clean = str_replace(',', '.', $clean); // 12,5
        }

        return is_numeric($clean) ? (float) $clean : $value; // biarkan apa adanya agar gagal validasi numeric
    }

    private function boolean(mixed $value): bool
    {
        if ($value === null || $value === '') {
            return true;
        }

        return in_array(mb_strtolower(trim((string) $value)), ['ya', 'y', 'yes', '1', 'true', 'aktif'], true)
            || $value === true || $value === 1;
    }
}
