<?php

namespace App\Exports;

use App\Exports\Sheets\ProductGuideSheet;
use App\Exports\Sheets\ProductTemplateSheet;
use App\Exports\Sheets\ReferenceSheet;
use App\Models\Category;
use App\Models\Unit;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Template import produk: sheet isian + panduan + daftar kategori & satuan yang valid.
 */
class ProductTemplateExport implements Export, WithMultipleSheets
{
    public function sheets(): array
    {
        return [
            new ProductTemplateSheet,
            new ProductGuideSheet,
            new ReferenceSheet('Kategori', ['Nama Kategori', 'Kode'],
                Category::orderBy('name')->get()->map(fn (Category $c) => [$c->name, $c->code])->all()),
            new ReferenceSheet('Satuan', ['Nama Satuan', 'Boleh Pecahan'],
                Unit::orderBy('name')->get()->map(fn (Unit $u) => [$u->name, $u->allow_decimal ? 'Ya' : 'Tidak'])->all()),
        ];
    }
}
