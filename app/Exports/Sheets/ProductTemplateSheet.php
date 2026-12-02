<?php

namespace App\Exports\Sheets;

use App\Exports\Concerns\TextColumns;
use App\Exports\ProductsExport;
use App\Models\Category;
use App\Models\Unit;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ProductTemplateSheet extends DefaultValueBinder implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithHeadings, WithStyles, WithTitle
{
    use TextColumns;

    public function array(): array
    {
        // Contoh baris memakai kategori & satuan yang benar-benar ada.
        $category = Category::orderBy('name')->value('name') ?? 'Minuman';
        $unit = Unit::where('allow_decimal', false)->orderBy('name')->value('name') ?? 'Pcs';
        $decimalUnit = Unit::where('allow_decimal', true)->orderBy('name')->value('name') ?? $unit;

        return [
            ['', '', 'Contoh Produk Baru (hapus baris ini)', $category, $unit, 5000, 6500, 24, 6, 'Ya'],
            ['', '8991234567891', 'Contoh Produk Curah (hapus baris ini)', $category, $decimalUnit, 12000, 14500, 10.5, 2, 'Ya'],
        ];
    }

    public function headings(): array
    {
        return ProductsExport::HEADINGS;
    }

    public function styles(Worksheet $sheet): ?array
    {
        $sheet->freezePane('A2');
        $sheet->getStyle('A:B')->getNumberFormat()->setFormatCode('@');

        return [1 => ['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1E40AF']]]];
    }

    public function title(): string
    {
        return 'Produk';
    }

    protected function textColumns(): array
    {
        return ['A', 'B'];
    }
}
