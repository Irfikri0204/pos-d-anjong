<?php

namespace App\Exports;

use App\Exports\Concerns\TextColumns;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Export produk. Format kolom sama dengan template import,
 * sehingga hasil export bisa langsung diedit lalu di-import kembali.
 */
class ProductsExport extends DefaultValueBinder implements FromQuery, ShouldAutoSize, WithColumnFormatting, WithCustomValueBinder, WithHeadings, WithMapping, WithStyles, WithTitle
{
    use TextColumns;

    public const HEADINGS = ['SKU', 'Barcode', 'Nama Produk', 'Kategori', 'Satuan', 'Harga Beli', 'Harga Jual', 'Stok', 'Stok Minimum', 'Aktif'];

    public function __construct(private array $filters = []) {}

    public function query(): Builder
    {
        return Product::query()
            ->with(['category:id,name', 'unit:id,name'])
            ->filter($this->filters)
            ->orderBy('name');
    }

    public function headings(): array
    {
        return self::HEADINGS;
    }

    /** @param  Product  $product */
    public function map(mixed $product): array
    {
        return [
            $product->sku,
            $product->barcode,
            $product->name,
            $product->category->name,
            $product->unit->name,
            (float) $product->cost_price,
            (float) $product->selling_price,
            (float) $product->stock,
            (float) $product->min_stock,
            $product->is_active ? 'Ya' : 'Tidak',
        ];
    }

    public function columnFormats(): array
    {
        return [
            'F' => '#,##0',
            'G' => '#,##0',
            'H' => '#,##0.##',
            'I' => '#,##0.##',
        ];
    }

    public function styles(Worksheet $sheet): ?array
    {
        return [1 => ['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1E40AF']]]];
    }

    public function title(): string
    {
        return 'Produk';
    }

    protected function textColumns(): array
    {
        return ['A', 'B', 'C', 'D', 'E'];
    }
}
