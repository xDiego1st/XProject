<?php

declare(strict_types=1);

namespace App\Extensions\ImportExport\Export;

use App\Platform\Settings\WebSettings;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;
use Throwable;
use XMLWriter;
use ZipArchive;

/**
 * StreamingXlsxWriter
 *
 * Native OOXML (.xlsx) writer backed by ZipArchive + XMLWriter with O(1) memory streaming.
 * Applies FormulaInjectionSanitizer on every cell write and reads branding dynamically from WebSettings.
 */
class StreamingXlsxWriter
{
    protected string $tempSheetPath;

    protected XMLWriter $sheetWriter;

    protected FormulaInjectionSanitizer $sanitizer;

    protected int $currentRow = 0;

    protected int $colCount = 0;

    protected int $headerRowNumber = 8;

    protected string $sheetTitle = 'Data Export';

    protected bool $sheetOpened = false;

    protected bool $finished = false;

    /** @var array<int, float> */
    protected array $columnWidths = [];

    /** @var array<int, string> */
    protected array $columnAlignments = [];

    /** @var array<int, string> */
    protected array $columnLetters = [];

    /** @var array<int, string> */
    protected array $normalStyles = [];

    /** @var array<int, string> */
    protected array $zebraStyles = [];

    /** @var array<int, string> */
    protected array $merges = [];

    /** @var array{row: int, cells: array<string, array{value: mixed, style: string}>}|null */
    protected ?array $pendingRow = null;

    public function __construct(
        protected string $outputPath,
        string $sheetTitle = 'Data Export',
        ?FormulaInjectionSanitizer $sanitizer = null,
    ) {
        $this->sanitizer = $sanitizer ?? new FormulaInjectionSanitizer;
        $this->sheetTitle = mb_substr(preg_replace('/[\\\\\/\?\*\[\]\:]/', '', $sheetTitle) ?: 'Data', 0, 31);

        $dir = dirname($this->outputPath);
        if (! is_dir($dir) && ! @mkdir($dir, 0755, true) && ! is_dir($dir)) {
            throw new RuntimeException("Gagal membuat direktori ekspor XLSX: {$dir}");
        }

        $this->tempSheetPath = $this->outputPath.'.sheet.xml.tmp';
        $this->sheetWriter = new XMLWriter;
        if (! $this->sheetWriter->openUri($this->tempSheetPath)) {
            throw new RuntimeException("Gagal membuka file sementara XLSX: {$this->tempSheetPath}");
        }
        $this->sheetWriter->startDocument('1.0', 'UTF-8', 'yes');
    }

    /**
     * Create a StreamingXlsxWriter targeting a private/local storage disk (never public).
     *
     * @return array{writer: self, disk: string, relative_path: string, absolute_path: string}
     */
    public static function forPrivateDisk(
        string $relativePath,
        string $sheetTitle = 'Data Export',
        ?string $disk = null,
        ?FormulaInjectionSanitizer $sanitizer = null,
    ): array {
        $resolvedDisk = self::resolvePrivateDisk($disk);
        $cleanRelative = ltrim(str_replace('\\', '/', $relativePath), '/');
        if ($cleanRelative === '' || str_contains($cleanRelative, '..')) {
            throw new InvalidArgumentException('Path ekspor relatif tidak valid.');
        }

        $absolutePath = Storage::disk($resolvedDisk)->path($cleanRelative);
        $writer = new self($absolutePath, $sheetTitle, $sanitizer);

        return [
            'writer' => $writer,
            'disk' => $resolvedDisk,
            'relative_path' => $cleanRelative,
            'absolute_path' => $absolutePath,
        ];
    }

    public static function resolvePrivateDisk(?string $disk = null): string
    {
        $candidate = trim((string) ($disk ?: config('platform.storage.private_disk', 'private')));
        if ($candidate === 'public') {
            throw new InvalidArgumentException("Disk ekspor '{$candidate}' dilarang untuk berkas impor/ekspor privat; gunakan 'private' atau 'local'.");
        }

        if ($candidate === '') {
            return 'private';
        }

        if (! in_array($candidate, ['private', 'local'], true)) {
            throw new InvalidArgumentException("Disk ekspor '{$candidate}' tidak diizinkan; gunakan disk privat ('private' atau 'local').");
        }

        return $candidate;
    }

    /**
     * Initialize worksheet structure with dynamic WebSettings header and frozen table header row.
     *
     * @param  array<int, string>  $headers
     * @param  array<int, float>  $widths
     * @param  array<int, string>  $alignments  'left' | 'center' | 'right'
     */
    public function openSheet(
        array $headers,
        array $widths = [],
        array $alignments = [],
        string $referenceLabel = '',
        string $title = '',
        string $subtitle = '',
        string $exportTimeText = ''
    ): void {
        $this->colCount = max(1, count($headers));
        $this->columnWidths = $widths;
        $this->columnAlignments = $alignments;
        $this->columnLetters = [];
        $this->normalStyles = [];
        $this->zebraStyles = [];

        for ($i = 0; $i < $this->colCount; $i++) {
            $this->columnLetters[$i] = self::columnLetter($i + 1);
            $align = $alignments[$i] ?? 'left';
            $this->normalStyles[$i] = match ($align) {
                'center' => '6',
                'right' => '7',
                default => '5',
            };
            $this->zebraStyles[$i] = match ($align) {
                'center' => '9',
                'right' => '10',
                default => '8',
            };
        }

        $lastCol = self::columnLetter($this->colCount);
        $appName = $this->resolveAppTitle();
        $appTagline = $this->resolveAppTagline();
        $exportTime = $exportTimeText !== '' ? $exportTimeText : now()->format('d/m/Y H:i:s');
        $resolvedRef = $referenceLabel !== '' ? $referenceLabel : 'Export';
        $resolvedTitle = $title !== '' ? $title : $this->sheetTitle;
        $resolvedSubtitle = $subtitle !== '' ? $subtitle : ($appTagline !== '' ? $appTagline : 'Generated Data Export');

        $w = $this->sheetWriter;
        $w->startElement('worksheet');
        $w->writeAttribute('xmlns', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $w->writeAttribute('xmlns:r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');

        // SheetViews: Freeze Pane below header row
        $w->startElement('sheetViews');
        $w->startElement('sheetView');
        $w->writeAttribute('workbookViewId', '0');
        $w->writeAttribute('showGridLines', '1');
        $w->startElement('pane');
        $w->writeAttribute('ySplit', (string) $this->headerRowNumber);
        $w->writeAttribute('topLeftCell', 'A'.($this->headerRowNumber + 1));
        $w->writeAttribute('activePane', 'bottomLeft');
        $w->writeAttribute('state', 'frozen');
        $w->endElement(); // pane
        $w->endElement(); // sheetView
        $w->endElement(); // sheetViews

        // Column widths
        $w->startElement('cols');
        for ($i = 1; $i <= $this->colCount; $i++) {
            $w->startElement('col');
            $w->writeAttribute('min', (string) $i);
            $w->writeAttribute('max', (string) $i);
            $w->writeAttribute('width', (string) ($widths[$i - 1] ?? 18));
            $w->writeAttribute('customWidth', '1');
            $w->endElement();
        }
        $w->endElement(); // cols

        $w->startElement('sheetData');

        // Rows 1-7: Dynamic Organization / Application Banner from WebSettings
        $this->writeSingleMergedRow("Dokumen: {$resolvedRef}", 1, 18);
        $this->writeSingleMergedRow("Tanggal Export: {$exportTime}", 1, 18);
        $this->writeSingleMergedRow(mb_strtoupper($appName), 2, 24);
        $this->writeSingleMergedRow($resolvedTitle, 2, 24);
        $this->writeSingleMergedRow($resolvedSubtitle, 3, 20);
        $this->writeSingleMergedRow($appName, 3, 18);
        $this->writeSingleMergedRow('', 0, 10);

        $this->merges = [
            "A1:{$lastCol}1",
            "A2:{$lastCol}2",
            "A3:{$lastCol}3",
            "A4:{$lastCol}4",
            "A5:{$lastCol}5",
            "A6:{$lastCol}6",
        ];

        // Row 8: Column Headers
        $this->currentRow++;
        $w->startElement('row');
        $w->writeAttribute('r', (string) $this->currentRow);
        $w->writeAttribute('ht', '30');
        $w->writeAttribute('customHeight', '1');

        foreach (array_values($headers) as $idx => $label) {
            $colRef = self::columnLetter($idx + 1).$this->currentRow;
            $this->writeInlineStringCell($colRef, (string) $label, 4);
        }
        $w->endElement(); // row

        $this->sheetOpened = true;
    }

    /**
     * Stream a single data row in O(1) memory, applying FormulaInjectionSanitizer on every cell.
     *
     * @param  array<int, mixed>  $values
     */
    public function writeRow(array $values): void
    {
        if (! $this->sheetOpened) {
            $headers = [];
            foreach (array_keys($values) as $i => $key) {
                $headers[] = is_string($key) ? $key : 'Column '.($i + 1);
            }
            $this->openSheet($headers);
        }

        $this->currentRow++;
        $rowNum = $this->currentRow;
        $styles = (($rowNum & 1) === 0) ? $this->zebraStyles : $this->normalStyles;
        $letters = $this->columnLetters;

        $this->flushPendingRow();

        $cells = [];
        foreach (array_values($values) as $idx => $val) {
            $colRef = ($letters[$idx] ?? self::columnLetter($idx + 1)).(string) $rowNum;
            $styleStr = $styles[$idx] ?? '5';
            $cells[$colRef] = ['value' => $val, 'style' => $styleStr];
        }

        $this->pendingRow = [
            'row' => $rowNum,
            'cells' => $cells,
        ];
    }

    /**
     * Write a single cell explicitly (protected by FormulaInjectionSanitizer).
     */
    public function writeCell(string $cellRef, mixed $value, int $styleId = 5): void
    {
        if (! $this->sheetOpened) {
            $this->openSheet(['Data']);
        }

        $styleStr = $styleId > 0 ? (string) $styleId : '';
        $cellRow = preg_match('/^[A-Z]+(\d+)$/i', $cellRef, $m) === 1 ? (int) $m[1] : null;

        if ($this->pendingRow !== null && $cellRow !== null && $cellRow === $this->pendingRow['row']) {
            $this->pendingRow['cells'][$cellRef] = ['value' => $value, 'style' => $styleStr];

            return;
        }

        $this->flushPendingRow();

        if ($cellRow !== null) {
            $this->writeRowElement((string) $cellRow, [$cellRef => ['value' => $value, 'style' => $styleStr]]);
            if ($cellRow > $this->currentRow) {
                $this->currentRow = $cellRow;
            }

            return;
        }

        $this->writeCellElement($cellRef, $value, $styleStr);
    }

    /**
     * Finalize XML stream and package into a valid `.xlsx` archive.
     */
    public function finish(): string
    {
        if ($this->finished) {
            return $this->outputPath;
        }

        if (! $this->sheetOpened) {
            $this->openSheet(['Data']);
        }

        $this->flushPendingRow();

        $lastCol = self::columnLetter(max(1, $this->colCount));
        $w = $this->sheetWriter;
        $w->endElement(); // sheetData

        $w->startElement('autoFilter');
        $w->writeAttribute('ref', "A{$this->headerRowNumber}:{$lastCol}{$this->currentRow}");
        $w->endElement();

        if ($this->merges !== []) {
            $w->startElement('mergeCells');
            $w->writeAttribute('count', (string) count($this->merges));
            foreach ($this->merges as $ref) {
                $w->startElement('mergeCell');
                $w->writeAttribute('ref', $ref);
                $w->endElement();
            }
            $w->endElement();
        }

        $w->startElement('pageSetup');
        $w->writeAttribute('paperSize', '9');
        $w->writeAttribute('orientation', 'landscape');
        $w->writeAttribute('fitToWidth', '1');
        $w->writeAttribute('fitToHeight', '0');
        $w->endElement();

        $w->endElement(); // worksheet
        $w->endDocument();
        $w->flush();

        $zip = new ZipArchive;
        if ($zip->open($this->outputPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("Gagal membuat arsip XLSX di {$this->outputPath}");
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
        $zip->addFromString('_rels/.rels', $this->rootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
        $zip->addFromString('xl/styles.xml', $this->stylesXml());
        $zip->addFile($this->tempSheetPath, 'xl/worksheets/sheet1.xml');
        $zip->close();

        if (file_exists($this->tempSheetPath)) {
            @unlink($this->tempSheetPath);
        }

        $this->finished = true;

        return $this->outputPath;
    }

    public function getOutputPath(): string
    {
        return $this->outputPath;
    }

    public function getCurrentRow(): int
    {
        return $this->currentRow;
    }

    protected function resolveAppTitle(): string
    {
        try {
            $fromSettings = WebSettings::get('app_name');
            if (is_string($fromSettings) && trim($fromSettings) !== '') {
                return trim($fromSettings);
            }
        } catch (Throwable) {
            // Fallback to config when DB/settings table is unavailable
        }

        $fromPlatform = config('platform.name');
        if (is_string($fromPlatform) && trim($fromPlatform) !== '') {
            return trim($fromPlatform);
        }

        return (string) config('app.name', 'ProjectStarter');
    }

    protected function resolveAppTagline(): string
    {
        try {
            $fromSettings = WebSettings::get('app_tagline');
            if (is_string($fromSettings) && trim($fromSettings) !== '') {
                return trim($fromSettings);
            }
        } catch (Throwable) {
            // Fallback to config
        }

        return (string) config('platform.tagline', '');
    }

    protected function flushPendingRow(): void
    {
        if ($this->pendingRow === null) {
            return;
        }

        $rowStr = (string) $this->pendingRow['row'];
        $cells = $this->pendingRow['cells'];
        $this->pendingRow = null;

        $this->writeRowElement($rowStr, $cells);
    }

    /**
     * @param  array<string, array{value: mixed, style: string}>  $cells
     */
    protected function writeRowElement(string $rowStr, array $cells): void
    {
        $w = $this->sheetWriter;
        $w->startElement('row');
        $w->writeAttribute('r', $rowStr);
        $w->writeAttribute('ht', '20');
        $w->writeAttribute('customHeight', '1');

        foreach ($cells as $colRef => $cell) {
            $this->writeCellElement((string) $colRef, $cell['value'], $cell['style']);
        }

        $w->endElement(); // row
    }

    protected function writeSingleMergedRow(string $text, int $styleId, int $height): void
    {
        $this->currentRow++;
        $w = $this->sheetWriter;
        $w->startElement('row');
        $w->writeAttribute('r', (string) $this->currentRow);
        $w->writeAttribute('ht', (string) $height);
        $w->writeAttribute('customHeight', '1');
        if ($text !== '') {
            $this->writeInlineStringCell('A'.$this->currentRow, $text, $styleId);
        }
        $w->endElement();
    }

    protected function writeInlineStringCell(string $cellRef, string $text, int $styleId): void
    {
        $this->writeInlineStringCellStr($cellRef, $text, $styleId > 0 ? (string) $styleId : '');
    }

    protected function writeCellElement(string $cellRef, mixed $value, string $styleStr): void
    {
        if (is_int($value) || is_float($value)) {
            $w = $this->sheetWriter;
            $w->startElement('c');
            $w->writeAttribute('r', $cellRef);
            if ($styleStr !== '') {
                $w->writeAttribute('s', $styleStr);
            }
            $w->writeElement('v', (string) $value);
            $w->endElement();

            return;
        }

        $this->writeInlineStringCellStr($cellRef, (string) ($value ?? ''), $styleStr);
    }

    protected function writeInlineStringCellStr(string $cellRef, string $text, string $styleStr): void
    {
        // Strip illegal XML 1.0 control characters BEFORE formula sanitization so control chars cannot bypass detection
        $cleanText = ($text !== '' && preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $text) === 1)
            ? (preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text) ?? '')
            : $text;

        // Escape potential spreadsheet formulas (=, +, -, @, \t, \r) on EVERY string cell write
        $safeText = $this->sanitizer->escapeForSpreadsheetExport($cleanText);

        $w = $this->sheetWriter;
        $w->startElement('c');
        $w->writeAttribute('r', $cellRef);
        $w->writeAttribute('t', 'inlineStr');
        if ($styleStr !== '') {
            $w->writeAttribute('s', $styleStr);
        }
        $w->startElement('is');
        $w->startElement('t');
        if ($safeText !== '' && ($safeText[0] === ' ' || $safeText[strlen($safeText) - 1] === ' ')) {
            $w->writeAttribute('xml:space', 'preserve');
        }
        $w->text($safeText);
        $w->endElement(); // t
        $w->endElement(); // is
        $w->endElement(); // c
    }

    public static function columnLetter(int $index): string
    {
        $letter = '';
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letter = chr(65 + $mod).$letter;
            $index = (int) (($index - $mod) / 26);
        }

        return $letter;
    }

    protected function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>';
    }

    protected function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    protected function workbookXml(): string
    {
        $escapedTitle = htmlspecialchars($this->sheetTitle, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="'.$escapedTitle.'" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>';
    }

    protected function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }

    protected function stylesXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
    <fonts count="5">
        <font><sz val="10"/><color rgb="FF1E293B"/><name val="Calibri"/></font>
        <font><b/><sz val="10"/><color rgb="FF334155"/><name val="Calibri"/></font>
        <font><b/><sz val="14"/><color rgb="FF0F172A"/><name val="Calibri"/></font>
        <font><sz val="11"/><color rgb="FF475569"/><name val="Calibri"/></font>
        <font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>
    </fonts>
    <fills count="4">
        <fill><patternFill patternType="none"/></fill>
        <fill><patternFill patternType="gray125"/></fill>
        <fill><patternFill patternType="solid"><fgColor rgb="FF0052A3"/><bgColor indexed="64"/></patternFill></fill>
        <fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/><bgColor indexed="64"/></patternFill></fill>
    </fills>
    <borders count="3">
        <border><left/><right/><top/><bottom/><diagonal/></border>
        <border>
            <left style="thin"><color rgb="FF003D7A"/></left>
            <right style="thin"><color rgb="FF003D7A"/></right>
            <top style="thin"><color rgb="FF003D7A"/></top>
            <bottom style="thin"><color rgb="FF003D7A"/></bottom>
        </border>
        <border>
            <left style="thin"><color rgb="FFCBD5E1"/></left>
            <right style="thin"><color rgb="FFCBD5E1"/></right>
            <top style="thin"><color rgb="FFCBD5E1"/></top>
            <bottom style="thin"><color rgb="FFCBD5E1"/></bottom>
        </border>
    </borders>
    <cellStyleXfs count="1">
        <xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>
    </cellStyleXfs>
    <cellXfs count="11">
        <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
        <xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
        <xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
        <xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
        <xf numFmtId="0" fontId="4" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
        <xf numFmtId="0" fontId="0" fillId="0" borderId="2" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>
        <xf numFmtId="0" fontId="0" fillId="0" borderId="2" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
        <xf numFmtId="0" fontId="0" fillId="0" borderId="2" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
        <xf numFmtId="0" fontId="0" fillId="3" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>
        <xf numFmtId="0" fontId="0" fillId="3" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
        <xf numFmtId="0" fontId="0" fillId="3" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
    </cellXfs>
</styleSheet>
XML;
    }
}
