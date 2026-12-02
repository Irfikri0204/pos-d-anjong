<?php

namespace App\Exports;

use App\Support\Report;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Export Excel untuk semua jenis laporan. Angka ditulis sebagai angka (bisa dijumlahkan di Excel).
 */
class ReportExport extends DefaultValueBinder implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithStrictNullComparison, WithStyles, WithTitle
{
    /** Baris judul kolom (3 baris pertama: judul, toko, periode; baris 4 kosong). */
    public const HEADER_ROW = 5;

    public function __construct(private Report $report) {}

    public function array(): array
    {
        $columns = $this->report->columns;

        $rows = [
            ['Laporan '.$this->report->type->label()],
            [(string) setting('store_name')],
            ['Periode: '.$this->report->period()],
            [''],
            array_column($columns, 'label'),
        ];

        foreach ($this->report->rows as $row) {
            $rows[] = array_map(fn (array $c) => $this->value($row[$c['key']], $c['type']), $columns);
        }

        if ($this->report->rows !== [] && $this->report->totals !== []) {
            $rows[] = array_map(
                fn (array $c, int $i) => $i === 0 ? 'TOTAL' : ($this->report->totals[$c['key']] ?? null),
                $columns,
                array_keys($columns),
            );
        }

        return $rows;
    }

    private function value(mixed $value, string $type): mixed
    {
        if ($value === null) {
            return null;
        }

        return match ($type) {
            'date' => Carbon::parse($value)->format('d/m/Y'),
            'datetime' => Carbon::parse($value)->format('d/m/Y H:i'),
            'month' => Report::format($value, 'month'),
            default => $value,
        };
    }

    /**
     * Semua teks ditulis sebagai teks murni: nama berawalan "=" tidak boleh dijalankan sebagai rumus.
     */
    public function bindValue(Cell $cell, mixed $value): bool
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function styles(Worksheet $sheet): ?array
    {
        $first = self::HEADER_ROW + 1;
        $last = max($first, $sheet->getHighestRow());

        foreach ($this->report->columns as $i => $column) {
            $format = match ($column['type']) {
                'money', 'int' => '#,##0',
                'qty' => '#,##0.##',
                'percent' => '0.0"%"',
                default => null,
            };

            if ($format) {
                $letter = Coordinate::stringFromColumnIndex($i + 1);
                $sheet->getStyle("{$letter}{$first}:{$letter}{$last}")->getNumberFormat()->setFormatCode($format);
            }
        }

        $sheet->freezePane('A'.$first);

        $styles = [
            1 => ['font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '1E40AF']]],
            self::HEADER_ROW => ['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1E40AF']]],
        ];

        if ($this->report->rows !== [] && $this->report->totals !== []) {
            $styles[$last] = ['font' => ['bold' => true], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'DBEAFE']]];
        }

        return $styles;
    }

    public function title(): string
    {
        return 'Laporan';
    }
}
