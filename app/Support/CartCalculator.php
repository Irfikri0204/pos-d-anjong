<?php

namespace App\Support;

use App\Enums\DiscountType;

/**
 * Rumus tunggal perhitungan keranjang. Dipakai layar kasir (tampilan) DAN CheckoutService (final),
 * sehingga angka di layar selalu sama dengan yang tersimpan.
 *
 * Urutan: harga x qty -> diskon item -> subtotal -> diskon transaksi -> PPN -> total.
 * Semua nominal dibulatkan ke rupiah penuh (tanpa sen).
 */
class CartCalculator
{
    /**
     * @param  array<array-key, array{price: float|string, qty: float|string, discount_type?: DiscountType|string|null, discount_value?: float|string|null}>  $lines
     * @return array{
     *     lines: array<array-key, array{gross: float, discount: float, subtotal: float}>,
     *     gross_amount: float, item_discount_total: float, subtotal: float,
     *     discount_amount: float, tax_rate: float, tax_amount: float, total: float
     * }
     */
    public static function calculate(
        array $lines,
        DiscountType|string|null $discountType = null,
        float|string|null $discountValue = 0,
        bool $taxEnabled = false,
        float|string $taxRate = 0,
    ): array {
        $result = [];
        $gross = $itemDiscount = $subtotal = 0.0;

        foreach ($lines as $key => $line) {
            $lineGross = round((float) $line['price'] * (float) $line['qty']);
            $lineDiscount = self::discount($lineGross, $line['discount_type'] ?? null, $line['discount_value'] ?? 0);
            $lineSubtotal = $lineGross - $lineDiscount;

            $result[$key] = ['gross' => $lineGross, 'discount' => $lineDiscount, 'subtotal' => $lineSubtotal];
            $gross += $lineGross;
            $itemDiscount += $lineDiscount;
            $subtotal += $lineSubtotal;
        }

        $discountAmount = self::discount($subtotal, $discountType, $discountValue);
        $taxable = $subtotal - $discountAmount;
        $rate = $taxEnabled ? max(0.0, (float) $taxRate) : 0.0;
        $taxAmount = round($taxable * $rate / 100);

        return [
            'lines' => $result,
            'gross_amount' => $gross,
            'item_discount_total' => $itemDiscount,
            'subtotal' => $subtotal,
            'discount_amount' => $discountAmount,
            'tax_rate' => $rate,
            'tax_amount' => $taxAmount,
            'total' => $taxable + $taxAmount,
        ];
    }

    /**
     * Nominal diskon (dibulatkan ke rupiah, tidak pernah melebihi dasar).
     */
    public static function discount(float $base, DiscountType|string|null $type, float|string|null $value): float
    {
        $type = is_string($type) ? DiscountType::tryFrom($type) : $type;

        if (! $type || (float) $value <= 0 || $base <= 0) {
            return 0.0;
        }

        return min($base, round($type->amount($base, (float) $value)));
    }
}
