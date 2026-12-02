<?php

namespace App\Enums;

enum StockMovementType: string
{
    case Initial = 'initial';
    case Purchase = 'purchase';
    case Sale = 'sale';
    case SaleReturn = 'sale_return';
    case Void = 'void';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::Initial => 'Stok Awal',
            self::Purchase => 'Pembelian',
            self::Sale => 'Penjualan',
            self::SaleReturn => 'Retur Penjualan',
            self::Void => 'Void Penjualan',
            self::Adjustment => 'Penyesuaian',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Initial, self::Purchase => 'badge-info',
            self::Sale => 'badge-danger',
            self::SaleReturn, self::Void => 'badge-success',
            self::Adjustment => 'badge-warning',
        };
    }
}
