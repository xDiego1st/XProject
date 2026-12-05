<?php

declare(strict_types=1);

namespace App\Extensions\ImportExport\Services;

use App\Extensions\ImportExport\Export\FormulaInjectionSanitizer;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use SplFileObject;
use Throwable;
use XMLReader;
use ZipArchive;

class StreamingSpreadsheetReader
{
    /**
     * @var array<int, string>
     */
    private const REFERENCE_SHEET_KEYWORDS = [
        'referensi',
        'petunjuk',
        'panduan',
        'readme',
        'master',
        'kode',
        'daftar kode',
        'lookup',
        'template info',
        'ringkasan',
        'rekap',
        'rekapitulasi',
        'summary',
        'backup',
        'data asli',
    ];

    public function __construct(
        private readonly FormulaInjectionSanitizer $sanitizer,
    ) {}

    /**
     * @return array<int, array{name: string, highest_row: int, highest_col: string, total_rows: int, selected: bool, is_hidden: bool, detected_header_row: int, header_confidence: int}>
     */
    public function inspectWorkbook(string $absolutePath, string $extension): array
    {
        $ext = strtolower($extension);

        if ($ext === 'csv') {
            $lineCount = $this->countCsvLines($absolutePath);

            return [[
                'name' => 'CSV',
                'highest_row' => $lineCount,
                'highest_col' => $this->detectCsvHighestColumn($absolutePath),
                'total_rows' => max(0, $lineCount - 1),
                'selected' => true,
                'is_hidden' => false,
                'detected_header_row' => 1,
                'header_confidence' => 0,
            ]];
        }

        $reader = IOFactory::createReaderForFile($absolutePath);
        $reader->setReadDataOnly(true);
        $infos = method_exists($reader, 'listWorksheetInfo')
            ? $reader->listWorksheetInfo($absolutePath)
            : [];

        $hiddenSheets = $this->detectHiddenXlsxSheets($absolutePath, $ext);
        $sheets = [];

        foreach ($infos as $info) {
            $name = (string) ($info['worksheetName'] ?? 'Sheet1');
            $highestRow = max(0, (int) ($info['totalRows'] ?? 0));
            $highestCol = (string) ($info['lastColumnLetter'] ?? 'A');
            $isHidden = in_array($name, $hiddenSheets, true);
            $isRef = $this->isLikelyReferenceSheet($name);

            $sheets[] = [
                'name' => $name,
                'highest_row' => $highestRow,
                'highest_col' => $highestCol,
                'total_rows' => $highestRow,
                'selected' => ! $isHidden && ! $isRef && $highestRow > 0,
                'is_hidden' => $isHidden,
                'detected_header_row' => 1,
                'header_confidence' => 0,
            ];
        }

        if ($sheets === []) {
            $sheets[] = [
                'name' => 'Sheet1',
                'highest_row' => 0,
                'highest_col' => 'A',
                'total_rows' => 0,
                'selected' => true,
                'is_hidden' => false,
                'detected_header_row' => 1,
                'header_confidence' => 0,
            ];
        }

        $anySelected = false;
        foreach ($sheets as $s) {
            if ($s['selected']) {
                $anySelected = true;
                break;
            }
        }
        if (! $anySelected) {
            $sheets[0]['selected'] = true;
        }

        return $sheets;
    }

    /**
     * @return array{
     *     rows: array<int, array<string, mixed>>,
     *     columns: array<int, string>,
     *     hidden_columns: array<int, string>,
     *     formula_columns: array<string, bool>,
     *     formula_error_columns: array<string, bool>,
     *     merged_ranges: array<int, string>
     * }
     */
    public function readTopRows(string $absolutePath, string $extension, ?string $sheetName = null, int $maxRows = 35): array
    {
        $ext = strtolower($extension);

        if ($ext === 'csv') {
            return $this->readTopCsvRows($absolutePath, $maxRows);
        }

        $reader = IOFactory::createReaderForFile($absolutePath);
        $reader->setReadDataOnly(false);
        $reader->setReadFilter(new RowRangeReadFilter(1, $maxRows));
        if ($sheetName !== null && $sheetName !== '' && method_exists($reader, 'setLoadSheetsOnly')) {
            $reader->setLoadSheetsOnly([$sheetName]);
        }

        $spreadsheet = $reader->load($absolutePath);
        try {
            $sheet = ($sheetName !== null && $sheetName !== '' && $spreadsheet->sheetNameExists($sheetName))
                ? $spreadsheet->getSheetByName($sheetName)
                : $spreadsheet->getActiveSheet();

            $highestRow = min($maxRows, max(1, (int) $sheet->getHighestDataRow()));
            $highestColLetter = (string) $sheet->getHighestDataColumn();
            $highestColIdx = min(100, max(1, Coordinate::columnIndexFromString($highestColLetter)));

            $columns = [];
            $hiddenColumns = [];
            for ($c = 1; $c <= $highestColIdx; $c++) {
                $letter = Coordinate::stringFromColumnIndex($c);
                $columns[] = $letter;
                if (! $sheet->getColumnDimension($letter)->getVisible()) {
                    $hiddenColumns[] = $letter;
                }
            }

            $mergedRanges = array_values($sheet->getMergeCells());
            $mergeMasterByCoord = $this->expandMergeMap($mergedRanges, $highestRow);

            $rows = [];
            $formulaColumns = [];
            $formulaErrorColumns = [];

            for ($r = 1; $r <= $highestRow; $r++) {
                $rowAssoc = [];
                $hasAny = false;

                for ($c = 1; $c <= $highestColIdx; $c++) {
                    $letter = Coordinate::stringFromColumnIndex($c);
                    $coord = $letter.$r;
                    $targetCoord = $mergeMasterByCoord[$coord] ?? $coord;
                    $cell = $sheet->getCell($targetCoord);
                    $rawCellVal = $cell->getValue();

                    if (is_string($rawCellVal) && str_starts_with(trim($rawCellVal), '=')) {
                        $formulaColumns[$letter] = true;
                        $val = $this->extractSafeFormulaValue($cell);
                        if ($this->sanitizer->isFormulaError($val)) {
                            $formulaErrorColumns[$letter] = true;
                        }
                    } else {
                        $val = $this->extractFormattedCellValue($cell);
                    }

                    if ($val !== null && $val !== '') {
                        $hasAny = true;
                    }

                    $rowAssoc[$letter] = $val;
                }

                if ($hasAny) {
                    $rows[$r] = $rowAssoc;
                }
            }

            return [
                'rows' => $rows,
                'columns' => $columns,
                'hidden_columns' => $hiddenColumns,
                'formula_columns' => $formulaColumns,
                'formula_error_columns' => $formulaErrorColumns,
                'merged_ranges' => $mergedRanges,
            ];
        } finally {
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);
        }
    }

    /**
     * Streams data rows starting at $startDataRow in constant-memory chunks.
     */
    public function streamDataRows(
        string $absolutePath,
        string $extension,
        string $sheetName,
        int $startDataRow,
        callable $onChunk,
        int $chunkSize = 500,
        bool $skipHiddenRows = true
    ): int {
        $ext = strtolower($extension);

        if ($ext === 'csv') {
            return $this->streamCsvRows($absolutePath, $startDataRow, $onChunk, $chunkSize);
        }

        if (in_array($ext, ['xlsx', 'xlsm'], true)) {
            $streamed = $this->tryStreamXlsxXml($absolutePath, $sheetName, $startDataRow, $onChunk, $chunkSize, $skipHiddenRows);
            if ($streamed !== null) {
                return $streamed;
            }
        }

        return $this->streamSpreadsheetChunkedFallback($absolutePath, $sheetName, $startDataRow, $onChunk, $chunkSize, $skipHiddenRows);
    }

    private function streamCsvRows(string $absolutePath, int $startDataRow, callable $onChunk, int $chunkSize): int
    {
        $delimiter = $this->detectCsvDelimiter($absolutePath);
        $file = new SplFileObject($absolutePath, 'r');
        $file->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY | SplFileObject::DROP_NEW_LINE);
        $file->setCsvControl($delimiter, '"', '\\');

        $lineNumber = 0;
        $chunk = [];
        $emitted = 0;

        foreach ($file as $rawRow) {
            $lineNumber++;
            if (! is_array($rawRow) || $lineNumber < $startDataRow) {
                continue;
            }

            $cells = [];
            $nonEmpty = false;
            foreach (array_values($rawRow) as $idx => $val) {
                $letter = Coordinate::stringFromColumnIndex($idx + 1);
                $strVal = is_string($val) ? $val : (string) $val;
                if ($lineNumber === 1 && $idx === 0) {
                    $strVal = preg_replace('/^\xEF\xBB\xBF/', '', $strVal) ?? $strVal;
                }
                if (trim($strVal) !== '') {
                    $nonEmpty = true;
                }
                $cells[$letter] = $strVal;
            }

            if (! $nonEmpty) {
                continue;
            }

            $chunk[] = [
                'source_row_number' => $lineNumber,
                'cells' => $cells,
            ];
            $emitted++;

            if (count($chunk) >= $chunkSize) {
                $onChunk($chunk);
                $chunk = [];
            }
        }

        if ($chunk !== []) {
            $onChunk($chunk);
        }

        return $emitted;
    }

    private function tryStreamXlsxXml(
        string $absolutePath,
        string $sheetName,
        int $startDataRow,
        callable $onChunk,
        int $chunkSize,
        bool $skipHiddenRows
    ): ?int {
        $zip = new ZipArchive;
        if ($zip->open($absolutePath) !== true) {
            return null;
        }

        try {
            $sheetXmlPath = $this->resolveXlsxSheetXmlPath($zip, $sheetName);
            if ($sheetXmlPath === null) {
                return null;
            }

            $sharedStrings = $this->loadXlsxSharedStrings($zip);
            $dateStyleIndexes = $this->loadXlsxDateStyleIndexes($zip);

            $sheetStreamUri = 'zip://'.$absolutePath.'#'.$sheetXmlPath;
            $reader = new XMLReader;
            if (! @$reader->open($sheetStreamUri)) {
                return null;
            }

            $emitted = 0;
            $chunk = [];

            try {
                while ($reader->read()) {
                    if ($reader->nodeType !== XMLReader::ELEMENT || $reader->localName !== 'row') {
                        continue;
                    }

                    $rowNum = (int) $reader->getAttribute('r');
                    if ($rowNum < $startDataRow) {
                        continue;
                    }

                    if ($skipHiddenRows && $reader->getAttribute('hidden') === '1') {
                        continue;
                    }

                    $rowXml = $reader->readOuterXML();
                    if ($rowXml === '') {
                        continue;
                    }

                    $cells = $this->parseXlsxRowXml($rowXml, $sharedStrings, $dateStyleIndexes);
                    $nonEmpty = false;
                    foreach ($cells as $v) {
                        if ($v !== null && trim((string) $v) !== '') {
                            $nonEmpty = true;
                            break;
                        }
                    }

                    if (! $nonEmpty) {
                        continue;
                    }

                    $chunk[] = [
                        'source_row_number' => $rowNum,
                        'cells' => $cells,
                    ];
                    $emitted++;

                    if (count($chunk) >= $chunkSize) {
                        $onChunk($chunk);
                        $chunk = [];
                    }
                }
            } finally {
                $reader->close();
            }

            if ($chunk !== []) {
                $onChunk($chunk);
            }

            return $emitted;
        } catch (Throwable) {
            return null;
        } finally {
            $zip->close();
        }
    }

    private function streamSpreadsheetChunkedFallback(
        string $absolutePath,
        string $sheetName,
        int $startDataRow,
        callable $onChunk,
        int $chunkSize,
        bool $skipHiddenRows
    ): int {
        $infos = $this->inspectWorkbook($absolutePath, pathinfo($absolutePath, PATHINFO_EXTENSION));
        $highestRow = 0;
        foreach ($infos as $info) {
            if ($info['name'] === $sheetName) {
                $highestRow = (int) $info['highest_row'];
                break;
            }
        }
        if ($highestRow === 0 && isset($infos[0])) {
            $highestRow = (int) $infos[0]['highest_row'];
        }

        if ($highestRow < $startDataRow) {
            return 0;
        }

        $emitted = 0;
        for ($windowStart = $startDataRow; $windowStart <= $highestRow; $windowStart += $chunkSize) {
            $windowEnd = min($highestRow, $windowStart + $chunkSize - 1);
            $reader = IOFactory::createReaderForFile($absolutePath);
            $reader->setReadDataOnly(false);
            $reader->setReadFilter(new RowRangeReadFilter($windowStart, $windowEnd));
            if ($sheetName !== '' && method_exists($reader, 'setLoadSheetsOnly')) {
                $reader->setLoadSheetsOnly([$sheetName]);
            }

            $spreadsheet = $reader->load($absolutePath);
            try {
                $sheet = ($sheetName !== '' && $spreadsheet->sheetNameExists($sheetName))
                    ? $spreadsheet->getSheetByName($sheetName)
                    : $spreadsheet->getActiveSheet();

                $highestColIdx = min(100, max(1, Coordinate::columnIndexFromString((string) $sheet->getHighestDataColumn())));
                $chunk = [];

                for ($r = $windowStart; $r <= $windowEnd; $r++) {
                    if ($skipHiddenRows && ! $sheet->getRowDimension($r)->getVisible()) {
                        continue;
                    }

                    $cells = [];
                    $nonEmpty = false;
                    for ($c = 1; $c <= $highestColIdx; $c++) {
                        $letter = Coordinate::stringFromColumnIndex($c);
                        $cell = $sheet->getCell($letter.$r);
                        $raw = $cell->getValue();
                        $val = (is_string($raw) && str_starts_with(trim($raw), '='))
                            ? $this->extractSafeFormulaValue($cell)
                            : $this->extractFormattedCellValue($cell);

                        if ($val !== null && trim((string) $val) !== '') {
                            $nonEmpty = true;
                        }
                        $cells[$letter] = $val;
                    }

                    if (! $nonEmpty) {
                        continue;
                    }

                    $chunk[] = [
                        'source_row_number' => $r,
                        'cells' => $cells,
                    ];
                    $emitted++;
                }

                if ($chunk !== []) {
                    $onChunk($chunk);
                }
            } finally {
                $spreadsheet->disconnectWorksheets();
                unset($spreadsheet);
            }
        }

        return $emitted;
    }

    /**
     * @return array{
     *     rows: array<int, array<string, mixed>>,
     *     columns: array<int, string>,
     *     hidden_columns: array<int, string>,
     *     formula_columns: array<string, bool>,
     *     formula_error_columns: array<string, bool>,
     *     merged_ranges: array<int, string>
     * }
     */
    private function readTopCsvRows(string $absolutePath, int $maxRows): array
    {
        $delimiter = $this->detectCsvDelimiter($absolutePath);
        $file = new SplFileObject($absolutePath, 'r');
        $file->setFlags(SplFileObject::READ_CSV | SplFileObject::DROP_NEW_LINE);
        $file->setCsvControl($delimiter, '"', '\\');

        $rows = [];
        $maxCols = 0;
        $lineNumber = 0;

        foreach ($file as $rawRow) {
            $lineNumber++;
            if ($lineNumber > $maxRows) {
                break;
            }
            if (! is_array($rawRow)) {
                continue;
            }

            $cells = [];
            $nonEmpty = false;
            $values = array_values($rawRow);
            $maxCols = max($maxCols, count($values));

            foreach ($values as $idx => $val) {
                $letter = Coordinate::stringFromColumnIndex($idx + 1);
                $strVal = is_string($val) ? $val : (string) $val;
                if ($lineNumber === 1 && $idx === 0) {
                    $strVal = preg_replace('/^\xEF\xBB\xBF/', '', $strVal) ?? $strVal;
                }
                if (trim($strVal) !== '') {
                    $nonEmpty = true;
                }
                $cells[$letter] = $strVal;
            }

            if ($nonEmpty) {
                $rows[$lineNumber] = $cells;
            }
        }

        $columns = [];
        for ($c = 1; $c <= max(1, $maxCols); $c++) {
            $columns[] = Coordinate::stringFromColumnIndex($c);
        }

        return [
            'rows' => $rows,
            'columns' => $columns,
            'hidden_columns' => [],
            'formula_columns' => [],
            'formula_error_columns' => [],
            'merged_ranges' => [],
        ];
    }

    private function extractSafeFormulaValue(Cell $cell): mixed
    {
        $cached = $cell->getOldCalculatedValue();
        if ($cached !== null && $cached !== '') {
            return is_scalar($cached) ? (string) $cached : '';
        }

        try {
            $calc = $cell->getCalculatedValue();
            if ($calc !== null && is_scalar($calc)) {
                return (string) $calc;
            }
        } catch (Throwable) {
            return '';
        }

        return '';
    }

    private function extractFormattedCellValue(Cell $cell): mixed
    {
        $raw = $cell->getValue();
        if ($raw === null || $raw === '') {
            return '';
        }

        if (is_numeric($raw)) {
            try {
                if (ExcelDate::isDateTime($cell)) {
                    return ExcelDate::excelToDateTimeObject((float) $raw)->format('Y-m-d');
                }
            } catch (Throwable) {
                // Keep numeric string below
            }

            $formatted = $cell->getFormattedValue();
            if (is_string($formatted) && str_contains($formatted, 'E+')) {
                return $formatted;
            }

            return is_string($raw) ? $raw : (string) $raw;
        }

        return is_scalar($raw) ? (string) $raw : (string) $cell->getFormattedValue();
    }

    /**
     * @param  array<int, string>  $mergedRanges
     * @return array<string, string>
     */
    private function expandMergeMap(array $mergedRanges, int $maxRow): array
    {
        $map = [];
        foreach ($mergedRanges as $range) {
            if (! str_contains($range, ':')) {
                continue;
            }
            [$start, $end] = explode(':', $range, 2);
            [$startCol, $startRow] = Coordinate::coordinateFromString($start);
            [$endCol, $endRow] = Coordinate::coordinateFromString($end);

            $startRowInt = (int) $startRow;
            $endRowInt = min($maxRow, (int) $endRow);
            if ($startRowInt > $maxRow) {
                continue;
            }

            $startColIdx = Coordinate::columnIndexFromString($startCol);
            $endColIdx = min($startColIdx + 30, Coordinate::columnIndexFromString($endCol));

            for ($r = $startRowInt; $r <= $endRowInt; $r++) {
                for ($c = $startColIdx; $c <= $endColIdx; $c++) {
                    $coord = Coordinate::stringFromColumnIndex($c).$r;
                    $map[$coord] = $start;
                }
            }
        }

        return $map;
    }

    public function detectCsvDelimiter(string $absolutePath): string
    {
        $sample = '';
        $handle = @fopen($absolutePath, 'r');
        if ($handle !== false) {
            for ($i = 0; $i < 5 && ! feof($handle); $i++) {
                $sample .= (string) fgets($handle);
            }
            fclose($handle);
        }

        $candidates = [',', ';', "\t", '|'];
        $best = ',';
        $bestCount = -1;
        foreach ($candidates as $delim) {
            $count = substr_count($sample, $delim);
            if ($count > $bestCount) {
                $bestCount = $count;
                $best = $delim;
            }
        }

        return $best;
    }

    private function countCsvLines(string $absolutePath): int
    {
        $count = 0;
        $handle = @fopen($absolutePath, 'r');
        if ($handle === false) {
            return 0;
        }
        while (! feof($handle)) {
            $line = fgets($handle);
            if ($line !== false && trim($line) !== '') {
                $count++;
            }
        }
        fclose($handle);

        return $count;
    }

    private function detectCsvHighestColumn(string $absolutePath): string
    {
        $top = $this->readTopCsvRows($absolutePath, 10);
        $cols = $top['columns'];

        return $cols !== [] ? (string) end($cols) : 'A';
    }

    private function isLikelyReferenceSheet(string $sheetName): bool
    {
        $lower = strtolower(trim($sheetName));
        foreach (self::REFERENCE_SHEET_KEYWORDS as $kw) {
            if ($lower === $kw || str_contains($lower, $kw)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, string>
     */
    private function detectHiddenXlsxSheets(string $absolutePath, string $extension): array
    {
        if (! in_array($extension, ['xlsx', 'xlsm'], true)) {
            return [];
        }

        $zip = new ZipArchive;
        if ($zip->open($absolutePath) !== true) {
            return [];
        }

        $hidden = [];
        try {
            $wbXml = $zip->getFromName('xl/workbook.xml');
            if (! is_string($wbXml) || $wbXml === '') {
                return [];
            }

            $xml = @simplexml_load_string($wbXml);
            if ($xml === false || ! isset($xml->sheets->sheet)) {
                return [];
            }

            foreach ($xml->sheets->sheet as $sheetNode) {
                $state = strtolower((string) ($sheetNode['state'] ?? ''));
                if ($state === 'hidden' || $state === 'veryhidden') {
                    $hidden[] = (string) ($sheetNode['name'] ?? '');
                }
            }
        } finally {
            $zip->close();
        }

        return $hidden;
    }

    private function resolveXlsxSheetXmlPath(ZipArchive $zip, string $sheetName): ?string
    {
        $wbXml = $zip->getFromName('xl/workbook.xml');
        $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if (! is_string($wbXml) || ! is_string($relsXml)) {
            return null;
        }

        $wb = @simplexml_load_string($wbXml);
        $rels = @simplexml_load_string($relsXml);
        if ($wb === false || $rels === false || ! isset($wb->sheets->sheet)) {
            return null;
        }

        $relMap = [];
        foreach ($rels->Relationship as $rel) {
            $relMap[(string) $rel['Id']] = (string) $rel['Target'];
        }

        $fallbackRid = null;
        $targetRid = null;
        foreach ($wb->sheets->sheet as $sheetNode) {
            $attrs = $sheetNode->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
            $rid = (string) ($attrs['id'] ?? '');
            if ($fallbackRid === null) {
                $fallbackRid = $rid;
            }
            if ((string) ($sheetNode['name'] ?? '') === $sheetName) {
                $targetRid = $rid;
                break;
            }
        }

        $resolvedRid = $targetRid ?: $fallbackRid;
        if ($resolvedRid === null || ! isset($relMap[$resolvedRid])) {
            return null;
        }

        $target = ltrim($relMap[$resolvedRid], '/');

        return str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
    }

    /**
     * @return array<int, string>
     */
    private function loadXlsxSharedStrings(ZipArchive $zip): array
    {
        $ssXml = $zip->getFromName('xl/sharedStrings.xml');
        if (! is_string($ssXml) || $ssXml === '') {
            return [];
        }

        $strings = [];
        $reader = new XMLReader;
        if (! @$reader->XML($ssXml)) {
            return [];
        }

        try {
            while ($reader->read()) {
                if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'si') {
                    $siXml = $reader->readOuterXML();
                    $node = @simplexml_load_string($siXml);
                    if ($node === false) {
                        $strings[] = '';

                        continue;
                    }

                    if (isset($node->t)) {
                        $strings[] = (string) $node->t;
                    } elseif (isset($node->r)) {
                        $buf = '';
                        foreach ($node->r as $run) {
                            $buf .= (string) ($run->t ?? '');
                        }
                        $strings[] = $buf;
                    } else {
                        $strings[] = '';
                    }
                }
            }
        } finally {
            $reader->close();
        }

        return $strings;
    }

    /**
     * @return array<int, bool>
     */
    private function loadXlsxDateStyleIndexes(ZipArchive $zip): array
    {
        $stylesXml = $zip->getFromName('xl/styles.xml');
        if (! is_string($stylesXml) || $stylesXml === '') {
            return [];
        }

        $xml = @simplexml_load_string($stylesXml);
        if ($xml === false) {
            return [];
        }

        $customDateFmtIds = [];
        if (isset($xml->numFmts->numFmt)) {
            foreach ($xml->numFmts->numFmt as $fmt) {
                $fmtId = (int) ($fmt['numFmtId'] ?? 0);
                $code = strtolower((string) ($fmt['formatCode'] ?? ''));
                if (preg_match('/[ymd]/', $code) && ! str_contains($code, '#') && ! str_contains($code, '0.00')) {
                    $customDateFmtIds[$fmtId] = true;
                }
            }
        }

        $builtInDateIds = [14, 15, 16, 17, 18, 19, 20, 21, 22, 45, 46, 47];
        $dateStyles = [];
        if (isset($xml->cellXfs->xf)) {
            $idx = 0;
            foreach ($xml->cellXfs->xf as $xf) {
                $numFmtId = (int) ($xf['numFmtId'] ?? 0);
                if (in_array($numFmtId, $builtInDateIds, true) || isset($customDateFmtIds[$numFmtId])) {
                    $dateStyles[$idx] = true;
                }
                $idx++;
            }
        }

        return $dateStyles;
    }

    /**
     * @param  array<int, string>  $sharedStrings
     * @param  array<int, bool>  $dateStyleIndexes
     * @return array<string, mixed>
     */
    private function parseXlsxRowXml(string $rowXml, array $sharedStrings, array $dateStyleIndexes): array
    {
        $rowNode = @simplexml_load_string($rowXml);
        if ($rowNode === false) {
            return [];
        }

        $cells = [];
        foreach ($rowNode->c as $cellNode) {
            $ref = (string) ($cellNode['r'] ?? '');
            $letter = preg_replace('/\d+/', '', $ref) ?? '';
            if ($letter === '') {
                continue;
            }

            $type = (string) ($cellNode['t'] ?? '');
            $styleIdx = (int) ($cellNode['s'] ?? -1);
            $val = '';

            if ($type === 's') {
                $ssIdx = (int) ($cellNode->v ?? -1);
                $val = $sharedStrings[$ssIdx] ?? '';
            } elseif ($type === 'inlineStr') {
                if (isset($cellNode->is->t)) {
                    $val = (string) $cellNode->is->t;
                } elseif (isset($cellNode->is->r)) {
                    $buf = '';
                    foreach ($cellNode->is->r as $run) {
                        $buf .= (string) ($run->t ?? '');
                    }
                    $val = $buf;
                }
            } elseif ($type === 'str' || $type === 'e') {
                $val = (string) ($cellNode->v ?? '');
            } elseif ($type === 'b') {
                $val = ((string) ($cellNode->v ?? '0')) === '1' ? 'TRUE' : 'FALSE';
            } else {
                $rawNum = (string) ($cellNode->v ?? '');
                if ($rawNum !== '' && is_numeric($rawNum) && isset($dateStyleIndexes[$styleIdx]) && (float) $rawNum > 20000 && (float) $rawNum < 80000) {
                    try {
                        $val = ExcelDate::excelToDateTimeObject((float) $rawNum)->format('Y-m-d');
                    } catch (Throwable) {
                        $val = $rawNum;
                    }
                } else {
                    $val = $rawNum;
                }
            }

            $cells[$letter] = $val;
        }

        return $cells;
    }
}
