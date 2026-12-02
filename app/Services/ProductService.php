<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Support\ProductCode;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductService
{
    /** Kolom produk yang boleh diisi dari form/import. */
    private const ATTRIBUTES = ['sku', 'barcode', 'name', 'category_id', 'unit_id', 'cost_price', 'selling_price', 'min_stock', 'is_active'];

    public function __construct(private StockService $stock) {}

    /**
     * Simpan produk baru. SKU & barcode kosong akan di-generate otomatis,
     * stok awal dicatat ke kartu stok lewat StockService.
     */
    public function create(array $data, ?UploadedFile $image = null, string $stockNote = 'Stok awal'): Product
    {
        $path = $image?->store('products', 'public');

        try {
            return DB::transaction(function () use ($data, $path, $stockNote) {
                $attributes = Arr::only($data, self::ATTRIBUTES);
                $attributes['sku'] = ($attributes['sku'] ?? null) ?: ProductCode::nextSku(Category::findOrFail($attributes['category_id']));
                $attributes['barcode'] = ($attributes['barcode'] ?? null) ?: ProductCode::generateEan13();
                $attributes['image'] = $path;

                $product = Product::create($attributes);

                $this->stock->initial($product, (float) ($data['initial_stock'] ?? 0), $stockNote);

                return $product;
            });
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }
            throw $e;
        }
    }

    /**
     * Perbarui data produk (stok TIDAK diubah di sini).
     */
    public function update(Product $product, array $data, ?UploadedFile $image = null, bool $removeImage = false): Product
    {
        $attributes = Arr::only($data, self::ATTRIBUTES);

        if (array_key_exists('sku', $attributes) && blank($attributes['sku'])) {
            unset($attributes['sku']); // SKU tidak boleh dikosongkan
        }
        if (array_key_exists('barcode', $attributes) && blank($attributes['barcode'])) {
            $attributes['barcode'] = ProductCode::generateEan13();
        }

        $oldImage = $product->image;

        if ($image) {
            $attributes['image'] = $image->store('products', 'public');
        } elseif ($removeImage) {
            $attributes['image'] = null;
        }

        $product->update($attributes);

        if ($oldImage && ($image || $removeImage)) {
            Storage::disk('public')->delete($oldImage);
        }

        return $product;
    }
}
