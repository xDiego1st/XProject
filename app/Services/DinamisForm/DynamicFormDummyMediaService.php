<?php

namespace App\Services\DinamisForm;

use App\Models\DinamisForm\FormField;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class DynamicFormDummyMediaService
{
    /**
     * Direktori penyimpanan file dummy pada sistem.
     */
    public static function getDataPath(?string $filename = null): string
    {
        $dir = config('dinamis-form.autofill.media.storage_directory', database_path('data'));
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        return $filename ? $dir.DIRECTORY_SEPARATOR.$filename : $dir;
    }

    /**
     * Berkas dummy tersimpan di root project: database/data.
     */
    public static function ensurePublicSymlink(): void
    {
        // Berkas dummy disimpan di root project database/data tanpa symlink public
    }

    /**
     * Deteksi ekstensi file (.jpg, .png, .pdf) secara dinamis dari aturan validasi dan tipe field.
     */
    public static function detectExtension(string $fieldName, string $type, array|string $rules = []): string
    {
        $type = strtolower($type);
        $rulesStr = is_array($rules) ? implode('|', $rules) : (string) $rules;
        $rulesLower = strtolower($rulesStr);
        $keyLower = strtolower($fieldName);

        // 1. Tipe camera/photo/image/signature selalu gambar
        if (in_array($type, ['camera', 'photo', 'image', 'signature'], true)) {
            if ($type === 'signature') {
                return 'png';
            }

            return Str::contains($rulesLower, 'png') && ! Str::contains($rulesLower, ['jpg', 'jpeg']) ? 'png' : 'jpg';
        }

        // 2. Jika rules murni PDF (tidak menerima gambar)
        if (Str::contains($rulesLower, 'pdf') && ! Str::contains($rulesLower, ['jpg', 'jpeg', 'png', 'image'])) {
            return 'pdf';
        }

        // 3. Jika rules murni gambar (tidak menerima PDF)
        if (Str::contains($rulesLower, ['image', 'jpeg', 'jpg']) && ! Str::contains($rulesLower, 'pdf')) {
            return 'jpg';
        }
        if (Str::contains($rulesLower, 'png') && ! Str::contains($rulesLower, ['jpg', 'jpeg', 'pdf'])) {
            return 'png';
        }

        // 4. Jika rules mengizinkan keduanya atau tidak spesifik, gunakan semantik nama field
        if (Str::contains($keyLower, ['foto', 'photo', 'gambar', 'camera', 'kamera', 'image', 'ktp', 'selfie'])) {
            return 'jpg';
        }

        // 5. Default dokumen untuk tipe file
        return 'pdf';
    }

    /**
     * Resolusi atau generate berkas dummy secara instan berdasarkan skema field.
     * Murni dinamis berdasarkan nama field, tipe, rules, dan label tanpa hardcoding domain.
     */
    public static function getOrGenerateDummyForField(
        string $fieldName,
        string $type = 'file',
        array|string $rules = [],
        array $fieldDetail = []
    ): array {
        self::ensurePublicSymlink();

        $cleanKey = Str::slug($fieldName, '_');
        if (empty($cleanKey)) {
            $cleanKey = 'attachment';
        }

        // Cek jika field mendeklarasikan dummy_file spesifik di layout_config.autofill
        if (! empty($fieldDetail['layout_config']['autofill']['dummy_file'])) {
            $customFilename = $fieldDetail['layout_config']['autofill']['dummy_file'];
            $customPath = self::getDataPath($customFilename);
            if (file_exists($customPath)) {
                return self::formatResult($customFilename);
            }
        }

        $ext = self::detectExtension($cleanKey, $type, $rules);
        $filename = "dummy_{$cleanKey}.{$ext}";
        $fullPath = self::getDataPath($filename);

        // Ambil label dan deskripsi langsung dari skema field
        $title = $fieldDetail['label']
            ?? $fieldDetail['input_name']
            ?? Str::headline($cleanKey);

        $subtitle = $fieldDetail['input_desc']
            ?? $fieldDetail['description']
            ?? $fieldDetail['placeholder']
            ?? 'Berkas dummy pengujian otomatis untuk field '.Str::headline($cleanKey);

        // Generate file fisik jika belum ada
        if (! file_exists($fullPath) || filesize($fullPath) < 50) {
            if ($ext === 'pdf') {
                self::generatePdf($fullPath, $title, $subtitle, $cleanKey);
            } else {
                self::generateImage($fullPath, $title, $subtitle, $cleanKey, $ext);
            }
        }

        return self::formatResult($filename);
    }

    /**
     * Generate file JPEG/PNG dummy dinamis menggunakan PHP GD.
     * Warna dipilih secara deterministik berdasarkan hash nama field sehingga tiap field memiliki visual unik.
     */
    protected static function generateImage(string $path, string $title, string $subtitle, string $fieldKey, string $ext = 'jpg'): void
    {
        $w = 800;
        $h = 600;
        $im = imagecreatetruecolor($w, $h);

        // Palet warna modern bervariasi
        $palettes = [
            ['bg' => [15, 23, 42], 'accent' => [6, 182, 212]],  // Slate & Cyan
            ['bg' => [19, 78, 74], 'accent' => [20, 184, 166]],  // Teal & Mint
            ['bg' => [30, 58, 138], 'accent' => [59, 130, 246]],  // Indigo & Blue
            ['bg' => [88, 28, 135], 'accent' => [168, 85, 247]],  // Purple & Violet
            ['bg' => [120, 53, 15], 'accent' => [245, 158, 11]],  // Amber & Orange
            ['bg' => [159, 18, 57], 'accent' => [244, 63, 94]],  // Rose & Pink
            ['bg' => [31, 41, 55], 'accent' => [52, 211, 153]],  // Dark & Emerald
        ];

        $palette = $palettes[abs(crc32($fieldKey)) % count($palettes)];
        $bgColor = $palette['bg'];
        $accentColor = $palette['accent'];

        // Background Canvas
        $bg = imagecolorallocate($im, $bgColor[0], $bgColor[1], $bgColor[2]);
        imagefilledrectangle($im, 0, 0, $w, $h, $bg);

        // Pola garis dekoratif background
        $gridColor = imagecolorallocatealpha($im, 255, 255, 255, 120);
        for ($x = 0; $x < $w; $x += 40) {
            imageline($im, $x, 0, $x, $h, $gridColor);
        }
        for ($y = 0; $y < $h; $y += 40) {
            imageline($im, 0, $y, $w, $y, $gridColor);
        }

        // Kontainer kartu putih
        $cardBg = imagecolorallocate($im, 255, 255, 255);
        $cardShadow = imagecolorallocatealpha($im, 0, 0, 0, 90);
        imagefilledrectangle($im, 38, 38, $w - 38, 558, $cardShadow);
        imagefilledrectangle($im, 40, 40, $w - 40, 560, $cardBg);

        // Header Accent Bar
        $accent = imagecolorallocate($im, $accentColor[0], $accentColor[1], $accentColor[2]);
        imagefilledrectangle($im, 40, 40, $w - 40, 56, $accent);

        // Panel foto simulasi kamera
        $panelBg = imagecolorallocate($im, 241, 245, 249);
        imagefilledrectangle($im, 60, 75, $w - 60, 440, $panelBg);

        // Bidik fokus kamera (Crosshair)
        $crossColor = imagecolorallocate($im, 148, 163, 184);
        $cx = (int) ($w / 2);
        $cy = 255;
        imageline($im, $cx - 60, $cy, $cx + 60, $cy, $crossColor);
        imageline($im, $cx, $cy - 60, $cx, $cy + 60, $crossColor);
        imagearc($im, $cx, $cy, 80, 80, 0, 360, $crossColor);
        imagearc($im, $cx, $cy, 120, 120, 0, 360, $crossColor);

        // Pewarnaan teks
        $darkText = imagecolorallocate($im, 15, 23, 42);
        $grayText = imagecolorallocate($im, 100, 116, 139);
        $whiteText = imagecolorallocate($im, 255, 255, 255);

        // Badge Field Key
        $tagText = strtoupper(str_replace('_', ' ', $fieldKey));
        if (strlen($tagText) > 28) {
            $tagText = substr($tagText, 0, 25).'...';
        }
        imagefilledrectangle($im, 75, 95, 75 + (strlen($tagText) * 9) + 20, 125, $accent);
        imagestring($im, 4, 85, 102, $tagText, $whiteText);

        imagestring($im, 4, $w - 230, 102, '[ DYNAMIC SCHEMA ]', $accent);

        // Judul & Subtitle dinamis dari skema
        $cleanTitle = Str::limit($title, 55);
        $cleanSubtitle = Str::limit($subtitle, 70);
        imagestring($im, 5, 75, 460, $cleanTitle, $darkText);
        imagestring($im, 4, 75, 485, $cleanSubtitle, $grayText);

        // Metadata footer
        $metaY = 515;
        $timestamp = date('d-m-Y H:i:s').' WIB';
        imagestring($im, 3, 75, $metaY, "Field: {$fieldKey}  |  Format: ".strtoupper($ext).'  |  Waktu: '.$timestamp, $grayText);
        imagestring($im, 3, 75, $metaY + 18, 'Status: DATA DUMMY DINAMIS TERVERIFIKASI  |  Resolusi: 800x600 px', $accent);

        if ($ext === 'png') {
            imagepng($im, $path, 8);
        } else {
            imagejpeg($im, $path, 90);
        }
    }

    /**
     * Generate file PDF 1.4 murni yang valid tanpa dependensi library eksternal.
     */
    protected static function generatePdf(string $path, string $title, string $subtitle, string $fieldKey): void
    {
        $dateStr = date('d F Y, H:i').' WIB';
        $docNo = 'DUMMY/'.strtoupper($fieldKey).'/'.date('Y/m');

        $stream = "BT\n";
        $stream .= "/F1 16 Tf\n50 780 Td\n(".addcslashes(Str::limit($title, 50), '()\\').") Tj\n";
        $stream .= "/F1 11 Tf\n0 -25 Td\n(".addcslashes(Str::limit($subtitle, 65), '()\\').") Tj\n";
        $stream .= "0 -20 Td\n(Nomor Dokumen : ".addcslashes($docNo, '()\\').") Tj\n";
        $stream .= "0 -18 Td\n(Field Skema    : ".addcslashes($fieldKey, '()\\').") Tj\n";
        $stream .= "0 -18 Td\n(Tanggal Terbit : ".addcslashes($dateStr, '()\\').") Tj\n";
        $stream .= "0 -25 Td\n(------------------------------------------------------------------------------------------------------) Tj\n";
        $stream .= "/F1 12 Tf\n0 -30 Td\n(BERKAS DOKUMEN PENGUJIAN DINAMIS BERDASARKAN SKEMA) Tj\n";
        $stream .= "/F1 10 Tf\n0 -25 Td\n(Menerangkan bahwa dokumen ini dihasilkan secara dinamis berdasarkan definisi form.) Tj\n";
        $stream .= "0 -18 Td\n(Dokumen ini memiliki integritas berkas valid untuk pengujian fungsional formulir.) Tj\n";
        $stream .= "0 -18 Td\n(Format Berkas  : Adobe Portable Document Format (PDF 1.4)) Tj\n";
        $stream .= "0 -18 Td\n(Status Validasi: DITERIMA / MEMENUHI PERSYARATAN ADMINISTRASI) Tj\n";
        $stream .= "0 -35 Td\n(------------------------------------------------------------------------------------------------------) Tj\n";
        $stream .= "/F1 9 Tf\n0 -25 Td\n(Catatan: Berkas ini aman digunakan untuk keperluan verifikasi teknis dan audit trial.) Tj\n";
        $stream .= "0 -15 Td\n(Hak Cipta Sistem Form Dinamis Universal - STARTER KIT READY) Tj\n";
        $stream .= 'ET';

        $streamLen = strlen($stream);

        $o1 = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj";
        $o2 = "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj";
        $o3 = "3 0 obj\n<< /Type /Page /Parent 2 0 R /Resources << /Font << /F1 4 0 R >> >> /MediaBox [0 0 595 842] /Contents 5 0 R >>\nendobj";
        $o4 = "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj";
        $o5 = "5 0 obj\n<< /Length {$streamLen} >>\nstream\n{$stream}\nendstream\nendobj";

        $objects = [$o1, $o2, $o3, $o4, $o5];

        $output = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $obj) {
            $offsets[] = strlen($output);
            $output .= $obj."\n";
        }

        $startXref = strlen($output);
        $output .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $output .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $output .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$startXref}\n%%EOF";

        file_put_contents($path, $output);
    }

    /**
     * Memindai seluruh skema formulir di database dan men-generate berkas dummy untuk setiap field media.
     */
    public static function generateForAllDatabaseSchemas(): array
    {
        self::ensurePublicSymlink();

        $generated = [];

        // 1. Ambil seluruh FormField yang bertipe media atau memiliki rules file/image
        try {
            $fields = FormField::query()
                ->whereIn('input_type', ['file', 'photo', 'camera', 'image', 'dokumen', 'signature'])
                ->orWhere('rules', 'like', '%file%')
                ->orWhere('rules', 'like', '%image%')
                ->get();

            foreach ($fields as $field) {
                $key = $field->field_key ?? $field->name;
                if (! $key) {
                    continue;
                }

                $res = self::getOrGenerateDummyForField(
                    $key,
                    $field->input_type ?? 'file',
                    $field->rules ?? [],
                    [
                        'label' => $field->input_name,
                        'input_desc' => $field->input_desc,
                        'placeholder' => $field->placeholder,
                        'layout_config' => $field->layout_config,
                    ]
                );
                $generated[$res['filename']] = $res['full_path'];
            }
        } catch (\Throwable $e) {
            // Silently skip if table does not exist yet (during early migrations)
        }

        // 2. Pastikan juga file standar schema core selalu tersedia
        $defaults = [
            'sample_image' => ['type' => 'image', 'rules' => ['image', 'mimes:jpg,jpeg,png']],
            'sample_document' => ['type' => 'file', 'rules' => ['mimes:pdf']],
        ];

        foreach ($defaults as $defKey => $defConfig) {
            $res = self::getOrGenerateDummyForField($defKey, $defConfig['type'], $defConfig['rules']);
            $generated[$res['filename']] = $res['full_path'];
        }

        $exampleResult = self::getDataPath('ExampleResult.pdf');
        if (! file_exists($exampleResult)) {
            self::generatePdf($exampleResult, 'LAPORAN HASIL PEMERIKSAAN TEKNIS', 'Dokumen Hasil Verifikasi Lapangan', 'ExampleResult');
            $generated['ExampleResult.pdf'] = $exampleResult;
        }

        return $generated;
    }

    /**
     * Format array hasil data dummy.
     */
    protected static function formatResult(string $filename): array
    {
        $fullPath = self::getDataPath($filename);
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'webp']);
        $base64 = $isImage ? self::getBase64DataUrl($filename) : null;

        return [
            'filename' => $filename,
            'full_path' => $fullPath,
            'relative_path' => 'database/data/'.$filename,
            'url' => $base64 ?: $filename,
            'is_image' => $isImage,
            'mime' => $ext === 'pdf' ? 'application/pdf' : ($ext === 'png' ? 'image/png' : 'image/jpeg'),
            'base64' => $base64,
        ];
    }

    /**
     * Mengambil Base64 Data URL untuk rendering instan di elemen HTML img / Alpine.js.
     */
    public static function getBase64DataUrl(string $filename): string
    {
        $path = self::getDataPath($filename);
        if (! file_exists($path)) {
            return '';
        }

        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $mime = $ext === 'png' ? 'image/png' : ($ext === 'pdf' ? 'application/pdf' : 'image/jpeg');

        return 'data:'.$mime.';base64,'.base64_encode(file_get_contents($path));
    }

    /**
     * Mengambil instance UploadedFile Laravel asli dari file dummy.
     */
    public static function getUploadedFile(string $filename, ?string $originalName = null): UploadedFile
    {
        $fullPath = self::getDataPath($filename);
        $name = $originalName ?: $filename;
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $mime = $ext === 'pdf' ? 'application/pdf' : ($ext === 'png' ? 'image/png' : 'image/jpeg');

        return new UploadedFile($fullPath, $name, $mime, null, true);
    }
}
