<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case Qris = 'qris';
    case Transfer = 'transfer';
    case Debit = 'debit';

    /** Hanya dipakai di kolom sales.payment_method bila pembayaran lebih dari satu metode. */
    case Split = 'split';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Tunai',
            self::Qris => 'QRIS',
            self::Transfer => 'Transfer',
            self::Debit => 'Debit',
            self::Split => 'Split',
        };
    }

    /**
     * Metode yang bisa dipilih untuk satu baris pembayaran.
     *
     * @return list<self>
     */
    public static function payable(): array
    {
        return [self::Cash, self::Qris, self::Transfer, self::Debit];
    }
}
