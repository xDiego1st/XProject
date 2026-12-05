<?php

namespace App\Exports;

use App\Extensions\ImportExport\Export\FormulaInjectionSanitizer;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithDrawings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class UserExport implements FromQuery, ShouldAutoSize, WithDrawings, WithEvents, WithHeadings, WithMapping, WithStyles, WithTitle
{
    use Exportable;

    public array $filters = [];

    protected $rowNumber = 0;

    protected $format = 'excel'; // Default format

    public function __construct(array $filters = [], $format = 'excel')
    {
        $this->filters = $filters;
        $this->format = $format;
    }

    public function query()
    {
        $query = User::query()->with('roles');

        // Jika ada filter role
        if (! empty($this->filters['role'])) {
            $query->whereHas('roles', function ($q) {
                $q->where('name', $this->filters['role']);
            });
        }

        // Jika ada ID yang dipilih secara spesifik
        if (! empty($this->filters['selected'])) {
            $query->whereIn('id', $this->filters['selected']);
        }

        // Urutkan default dari role tertinggi ke terendah
        $roleLevelSubquery = DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_has_roles.model_type', User::class)
            ->whereColumn('model_has_roles.model_id', 'users.id')
            ->selectRaw("COALESCE(MAX(
                CASE
                    WHEN roles.level > 0 THEN roles.level
                    WHEN UPPER(roles.name) = 'SUPER-ADMIN' THEN 100
                    WHEN UPPER(roles.name) = 'ADMIN' THEN 80
                    WHEN UPPER(roles.name) = 'MANAGER' THEN 50
                    WHEN UPPER(roles.name) = 'USER' THEN 10
                    ELSE 0
                END
            ), 0)");

        return $query->select('users.*')
            ->selectSub($roleLevelSubquery, 'user_role_level')
            ->orderByDesc('user_role_level')
            ->orderBy('users.created_at', 'desc');
    }

    public function headings(): array
    {
        return [
            ['Lampiran Export Data User'],
            ['Tanggal Export: '.Carbon::now()->timezone('Asia/Jakarta')->isoFormat('D MMMM Y, H:mm').' WIB'],
            [config('platform.name', 'ProjectStarter')],
            ['Data Pengguna Sistem'],
            ['Sistem: '.config('app.name', 'ProjectStarter')],
            [' '],
            [' '],
            [
                'No.',
                'Nama',
                'Username',
                'Email',
                'Role',
                'Status Aktif',
                'Dibuat Pada',
            ],
        ];
    }

    /**
     * @param  User  $user
     */
    public function map($user): array
    {
        $this->rowNumber++;
        $sanitizer = new FormulaInjectionSanitizer;
        $isActive = (int) ($user->status_account ?? 1) === 1;

        return [
            $this->rowNumber,
            $sanitizer->escapeForSpreadsheetExport($user->name),
            $sanitizer->escapeForSpreadsheetExport($user->username),
            $sanitizer->escapeForSpreadsheetExport($user->email),
            $sanitizer->escapeForSpreadsheetExport($user->role_name ?? '-'),
            $isActive ? 'Aktif' : 'Non-Aktif',
            $user->created_at ? $user->created_at->format('Y-m-d H:i:s') : '',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $lastRow = $sheet->getHighestRow();
        $lastCol = 'G';

        // Lampiran (Row 1-2)
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->mergeCells("A2:{$lastCol}2");

        $sheet->getStyle("A1:{$lastCol}2")->applyFromArray([
            'font' => [
                'size' => $this->format === 'pdf' ? 8 : 10,
                'bold' => true,
                'color' => ['argb' => 'FF333333'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_RIGHT,
                'vertical' => Alignment::VERTICAL_TOP,
            ],
        ]);

        // Merge Kop Surat (Row 3-6)
        $sheet->mergeCells("A3:{$lastCol}3");
        $sheet->mergeCells("A4:{$lastCol}4");
        $sheet->mergeCells("A5:{$lastCol}5");
        $sheet->mergeCells("A6:{$lastCol}6");

        // Style Judul
        $sheet->getStyle("A3:{$lastCol}4")->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 14,
                'color' => ['argb' => 'FF000000'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_NONE,
                ],
            ],
        ]);
        $sheet->getStyle("A5:{$lastCol}6")->applyFromArray([
            'font' => [
                'size' => 11,
                'color' => ['argb' => 'FF333333'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_NONE,
                ],
            ],
        ]);

        // Style Header Row (Row 8)
        $sheet->getStyle("A8:{$lastCol}8")->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['argb' => 'FFFFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'color' => ['argb' => 'FF0066CC'],  // Dark Blue Background
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                ],
            ],
        ]);

        // Style Data Rows
        if ($lastRow >= 9) {
            $sheet->getStyle("A9:{$lastCol}{$lastRow}")->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['argb' => 'FFCCCCCC'],  // Lighter border color
                    ],
                ],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ]);

            // Alternate Row Colors (Zebra Striping)
            for ($row = 9; $row <= $lastRow; $row++) {
                if ($row % 2 == 0) {
                    $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray([
                        'fill' => [
                            'fillType' => Fill::FILL_SOLID,
                            'color' => ['argb' => 'FFF9F9F9'],  // Very light gray
                        ],
                    ]);
                }
            }

            // Align numbers/status to center
            $sheet->getStyle("A9:A{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // No.
            $sheet->getStyle("E9:F{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // Role & Status
            $sheet->getStyle("G9:G{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // Created At
        }

        // Fix PDF scale issues by reducing font size for DomPDF
        if ($this->format === 'pdf') {
            $sheet->getStyle("A1:{$lastCol}{$lastRow}")->getFont()->setSize(8);
            // Re-apply relative sizes for title and headers
            $sheet->getStyle("A3:{$lastCol}4")->getFont()->setSize(12);
            $sheet->getStyle("A5:{$lastCol}6")->getFont()->setSize(9);
            $sheet->getStyle("A8:{$lastCol}8")->getFont()->setSize(9);
        }

        return [];
    }

    public function title(): string
    {
        return 'Data User';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                // Set document to Landscape
                $event->sheet->getDelegate()->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);

                // Fit to 1 page wide
                $event->sheet->getDelegate()->getPageSetup()->setFitToWidth(1);
                $event->sheet->getDelegate()->getPageSetup()->setFitToHeight(0);

                // Set paper size to A4
                $event->sheet->getDelegate()->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4);

                // Make sure rows 1 to 8 (Headers) are repeated on every page in PDF
                $event->sheet->getDelegate()->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd(1, 8);

                // Hide default gridlines in PDF
                $event->sheet->getDelegate()->setShowGridlines(false);

                // Add Page Number Header at Top Right
                if ($this->format === 'pdf') {
                    $event->sheet->getDelegate()->getHeaderFooter()->setOddHeader('&R Lampiran Export Data User, Hal: &P dari &N');
                }
            },
        ];
    }

    public function drawings()
    {
        $drawing = new Drawing;
        $drawing->setName('Logo');
        $drawing->setDescription('Logo');

        // Coba menggunakan logo-kota.png jika ada, atau fallback ke logo.png
        $logoPath = public_path('images/logo-kota.png');
        if (! file_exists($logoPath)) {
            $logoPath = public_path('images/logo.png');
        }

        if (file_exists($logoPath)) {
            $drawing->setPath($logoPath);
            $drawing->setHeight(60);  // Buat kecil
            $drawing->setCoordinates('A1');
            $drawing->setOffsetX(0);
            $drawing->setOffsetY(0);

            return $drawing;
        }

        return [];
    }
}
