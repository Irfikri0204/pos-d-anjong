<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Concerns\WithCalculatedFormulas;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Pembaca file import produk: hanya sheet pertama, baris 1 = judul kolom.
 * Validasi & penyimpanan dikerjakan ProductImportService.
 */
class ProductsImport implements SkipsEmptyRows, ToArray, WithCalculatedFormulas, WithHeadingRow, WithMultipleSheets
{
    /** @var list<array<string, mixed>> */
    public array $rows = [];

    public function sheets(): array
    {
        return [0 => $this];
    }

    public function array(array $array): void
    {
        $this->rows = $array;
    }
}
