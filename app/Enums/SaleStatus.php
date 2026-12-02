<?php

namespace App\Enums;

enum SaleStatus: string
{
    case Completed = 'completed';
    case PartiallyReturned = 'partially_returned';
    case Returned = 'returned';
    case Voided = 'voided';

    public function label(): string
    {
        return match ($this) {
            self::Completed => 'Selesai',
            self::PartiallyReturned => 'Retur Sebagian',
            self::Returned => 'Diretur',
            self::Voided => 'Dibatalkan (Void)',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Completed => 'badge-success',
            self::PartiallyReturned => 'badge-warning',
            self::Returned => 'badge-muted',
            self::Voided => 'badge-danger',
        };
    }
}
