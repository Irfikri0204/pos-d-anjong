<?php

namespace App\Enums;

enum AdjustmentReason: string
{
    case StockOpname = 'stock_opname';
    case Damaged = 'rusak';
    case Lost = 'hilang';
    case Expired = 'kedaluwarsa';
    case InputError = 'salah_input';
    case Other = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::StockOpname => 'Stock opname',
            self::Damaged => 'Barang rusak',
            self::Lost => 'Barang hilang',
            self::Expired => 'Kedaluwarsa',
            self::InputError => 'Koreksi salah input',
            self::Other => 'Lainnya',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
