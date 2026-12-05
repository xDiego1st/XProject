<?php

namespace App\Imports;

use App\Classes\ImportDefinition;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Concerns\WithStartRow;

class GenericExcelImport implements ToArray, WithStartRow
{
    protected ImportDefinition $definition;

    protected array $rows = [];

    public function __construct(ImportDefinition $definition)
    {
        $this->definition = $definition;
    }

    public function startRow(): int
    {
        return $this->definition->startRow();
    }

    public function array(array $array)
    {
        foreach ($array as $row) {
            $item = [];
            $empty = true;

            foreach ($this->definition->columnMap() as $index => $field) {
                $value = trim((string) ($row[$index] ?? ''));
                $item[$field] = $value;
                if ($value !== '') {
                    $empty = false;
                }
            }

            if (! $empty) {
                $this->rows[] = $item;
            }
        }
    }

    public function getRows(): array
    {
        return $this->rows;
    }
}
