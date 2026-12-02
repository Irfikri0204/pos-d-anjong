<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Product;

class ProductCode
{
    /**
     * SKU berikutnya untuk kategori, format "<KODE>-0001".
     */
    public static function nextSku(Category $category): string
    {
        $prefix = strtoupper($category->code).'-';

        $last = Product::withTrashed()
            ->where('sku', 'like', $prefix.'%')
            ->pluck('sku')
            ->map(fn (string $sku) => (int) substr($sku, strlen($prefix)))
            ->max() ?? 0;

        do {
            $sku = $prefix.str_pad((string) ++$last, 4, '0', STR_PAD_LEFT);
        } while (Product::withTrashed()->where('sku', $sku)->exists());

        return $sku;
    }

    /**
     * Barcode EAN-13 unik dengan prefix 20 (rentang "in-store" GS1,
     * khusus pemakaian internal toko sehingga tidak bentrok dengan barcode pabrik).
     */
    public static function generateEan13(): string
    {
        do {
            $base = '20'.str_pad((string) random_int(0, 9_999_999_999), 10, '0', STR_PAD_LEFT);
            $barcode = $base.self::ean13Checksum($base);
        } while (Product::withTrashed()->where('barcode', $barcode)->exists());

        return $barcode;
    }

    /**
     * Digit checksum EAN-13 dari 12 digit pertama.
     */
    public static function ean13Checksum(string $twelveDigits): int
    {
        $sum = 0;
        foreach (str_split($twelveDigits) as $i => $digit) {
            $sum += (int) $digit * ($i % 2 === 0 ? 1 : 3);
        }

        return (10 - ($sum % 10)) % 10;
    }

    public static function isValidEan13(string $barcode): bool
    {
        return (bool) preg_match('/^\d{13}$/', $barcode)
            && self::ean13Checksum(substr($barcode, 0, 12)) === (int) $barcode[12];
    }
}
