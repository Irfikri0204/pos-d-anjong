<?php

namespace App\Services;

class ProductImportResult
{
    public int $created = 0;

    public int $updated = 0;

    /** Baris contoh template yang dilewati. */
    public int $skipped = 0;

    /** @var array<int, list<string>> nomor baris => pesan error (0 = error umum) */
    public array $errors = [];

    /** @var list<string> nama produk dengan harga jual < harga beli */
    public array $belowCost = [];

    public function addError(int $line, string $message): void
    {
        $this->errors[$line][] = $message;
    }

    public function hasErrors(): bool
    {
        return $this->errors !== [];
    }

    public function summary(): string
    {
        $parts = [];
        if ($this->created) {
            $parts[] = angka($this->created).' produk baru';
        }
        if ($this->updated) {
            $parts[] = angka($this->updated).' produk diperbarui';
        }

        return 'Import selesai: '.implode(', ', $parts).'.';
    }
}
