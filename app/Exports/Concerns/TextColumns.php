<?php

namespace App\Exports\Concerns;

use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

/**
 * Paksa kolom tertentu (SKU, barcode, telepon) ditulis sebagai teks
 * agar Excel tidak mengubah "2012345678901" menjadi 2,01235E+12 atau membuang angka 0 di depan.
 * Class pemakai wajib extends DefaultValueBinder dan mendefinisikan textColumns().
 */
trait TextColumns
{
    /** @return list<string> huruf kolom, mis. ['A', 'B'] */
    abstract protected function textColumns(): array;

    public function bindValue(Cell $cell, mixed $value): bool
    {
        if ($cell->getRow() > 1 && in_array($cell->getColumn(), $this->textColumns(), true) && $value !== null && $value !== '') {
            $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
