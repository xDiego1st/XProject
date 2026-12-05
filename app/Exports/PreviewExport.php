<?php

namespace App\Exports;

use App\Extensions\ImportExport\Export\FormulaInjectionSanitizer;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PreviewExport implements FromArray, ShouldAutoSize, WithHeadings, WithStyles
{
    protected array $rows;

    public function __construct(array $rows)
    {
        $this->rows = $rows;
    }

    public function array(): array
    {
        $sanitizer = new FormulaInjectionSanitizer;

        return array_map(
            static fn (mixed $row): mixed => is_array($row)
                ? array_map(static fn (mixed $cell): mixed => is_string($cell) ? $sanitizer->escapeForSpreadsheetExport($cell) : $cell, $row)
                : $row,
            $this->rows
        );
    }

    public function headings(): array
    {
        if (empty($this->rows)) {
            return [];
        }

        return array_map(function ($key) {
            return ucwords(str_replace('_', ' ', $key));
        }, array_keys(reset($this->rows)));
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('1')->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '4F46E5'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(26);

        $highestRow = $sheet->getHighestRow();
        $highestColumn = $sheet->getHighestColumn();

        if ($highestRow > 1) {
            $sheet->getStyle('A2:'.$highestColumn.$highestRow)->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'E2E8F0'],
                    ],
                ],
            ]);
        }

        return [];
    }
}
