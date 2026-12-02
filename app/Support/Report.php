<?php

namespace App\Support;

use App\Enums\ReportType;
use Illuminate\Support\Carbon;

/**
 * Hasil laporan dalam bentuk netral: dipakai tampilan layar, Excel, dan PDF
 * sehingga ketiganya selalu menampilkan angka yang sama.
 *
 * Kolom: ['key' => ..., 'label' => ..., 'type' => text|int|qty|money|percent|date|datetime|month]
 */
class Report
{
    /**
     * @param  list<array{key: string, label: string, type: string}>  $columns
     * @param  list<array<string, mixed>>  $rows
     * @param  array<string, float|int|null>  $totals  key kolom => total (kolom lain dikosongkan)
     */
    public function __construct(
        public readonly ReportType $type,
        public readonly Carbon $from,
        public readonly Carbon $to,
        public readonly array $columns,
        public readonly array $rows,
        public readonly array $totals,
    ) {}

    public function period(): string
    {
        if ($this->type->isSnapshot()) {
            return 'Per '.tanggal($this->to, false);
        }

        return $this->from->isSameDay($this->to)
            ? tanggal($this->from, false)
            : tanggal($this->from, false).' – '.tanggal($this->to, false);
    }

    public static function isNumeric(string $type): bool
    {
        return in_array($type, ['int', 'qty', 'money', 'percent'], true);
    }

    /**
     * Format nilai untuk layar & PDF.
     */
    public static function format(mixed $value, string $type): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        return match ($type) {
            'money' => rupiah($value),
            'int' => angka($value),
            'qty' => qty($value),
            'percent' => angka($value, 1).'%',
            'date' => tanggal($value, false),
            'datetime' => tanggal($value),
            'month' => Carbon::parse($value.'-01')->translatedFormat('F Y'),
            default => (string) $value,
        };
    }

    public function filename(string $extension): string
    {
        $range = $this->type->isSnapshot() ? $this->to->format('Ymd') : $this->from->format('Ymd').'-'.$this->to->format('Ymd');

        return "laporan-{$this->type->value}-{$range}.{$extension}";
    }
}
