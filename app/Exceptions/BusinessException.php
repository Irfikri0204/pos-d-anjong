<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Pelanggaran aturan bisnis (stok kurang, shift belum dibuka, dll).
 * Pesannya aman ditampilkan langsung ke pengguna.
 */
class BusinessException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $context  Data tambahan, mis. daftar item bermasalah.
     */
    public function __construct(string $message, public readonly array $context = [])
    {
        parent::__construct($message);
    }
}
