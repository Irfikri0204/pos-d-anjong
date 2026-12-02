<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Penomoran dokumen harian: PREFIX-YYYYMMDD-0001 (reset setiap hari).
 * WAJIB dipanggil di dalam DB::transaction(): baris nomor terakhir dikunci (lockForUpdate)
 * sehingga dua transaksi bersamaan tidak mendapat nomor yang sama.
 */
class DocumentNumber
{
    public static function next(string $prefix, string $table, string $column, ?\DateTimeInterface $date = null): string
    {
        $base = strtoupper($prefix).'-'.($date ?? now())->format('Ymd').'-';

        $last = DB::table($table)
            ->where($column, 'like', $base.'%')
            ->orderByDesc($column)
            ->lockForUpdate()
            ->value($column);

        $sequence = $last ? ((int) substr($last, strlen($base))) + 1 : 1;

        return $base.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }
}
