<?php

namespace App\Exceptions;

/**
 * Checkout ditolak karena stok satu atau lebih produk tidak cukup.
 * $problems: list<array{product_id: int, name: string, unit: string, requested: float, available: float}>
 */
class InsufficientStockException extends BusinessException
{
    public function __construct(public readonly array $problems)
    {
        $names = implode(', ', array_column($problems, 'name'));

        parent::__construct("Stok tidak cukup untuk: {$names}.", ['problems' => $problems]);
    }
}
