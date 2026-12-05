<?php

declare(strict_types=1);

namespace App\Extensions\ImportExport\Services;

use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;

/**
 * Lightweight row-range filter for PhpSpreadsheet to keep memory O(chunk) on large spreadsheets.
 */
class RowRangeReadFilter implements IReadFilter
{
    public function __construct(
        protected int $startRow,
        protected int $endRow
    ) {}

    public function readCell($columnAddress, $row, $worksheetName = ''): bool
    {
        return $row >= $this->startRow && $row <= $this->endRow;
    }
}
