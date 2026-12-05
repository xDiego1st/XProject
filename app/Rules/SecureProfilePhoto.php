<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

class SecureProfilePhoto implements ValidationRule
{
    /**
     * Allowed image extensions (strictly raster images, no SVG).
     *
     * @var array<string>
     */
    protected array $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];

    /**
     * Allowed genuine MIME types.
     *
     * @var array<string>
     */
    protected array $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];

    /**
     * Max file size in bytes (2MB).
     */
    protected int $maxSizeBytes = 2097152; // 2 * 1024 * 1024

    /**
     * Run the validation rule.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_null($value) || $value === '') {
            return;
        }

        if (! $value instanceof UploadedFile) {
            $fail('Berkas yang diunggah tidak valid.');

            return;
        }

        if (! $value->isValid()) {
            $fail('Unggahan berkas foto profil gagal atau koneksi terputus.');

            return;
        }

        // 1. Validasi Ekstensi Berkas (Client Extension & Guessed Extension)
        $clientExtension = strtolower((string) $value->getClientOriginalExtension());
        $originalName = (string) $value->getClientOriginalName();

        // Cek ekstensi terlarang (dokumen, executable, skrip, dan vektor SVG yang rentan XSS)
        $forbiddenExtensions = [
            'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'txt', 'rtf',
            'php', 'phtml', 'php3', 'php4', 'php5', 'phps', 'phar',
            'js', 'jsp', 'asp', 'aspx', 'sh', 'bash', 'exe', 'bat', 'cmd', 'bin',
            'html', 'htm', 'xhtml', 'shtml', 'svg', 'xml', 'json', 'py', 'pl',
        ];

        if (in_array($clientExtension, $forbiddenExtensions, true)) {
            $detail = $clientExtension === 'pdf' ? ' (dokumen PDF)' : '';
            $fail("Format berkas .{$clientExtension}{$detail} tidak diizinkan. Foto profil hanya boleh berupa gambar bertipe JPG, JPEG, PNG, atau WEBP.");

            return;
        }

        // Cek double extension seperti avatar.php.jpg atau dokumen.pdf.png
        if (preg_match('/\.(php[0-9]*|phtml|phar|sh|exe|bat|js|html|htm|svg|pdf)\.[a-z0-9]+$/i', $originalName)) {
            $fail('Nama berkas terdeteksi memiliki ekstensi ganda yang mencurigakan.');

            return;
        }

        if (! in_array($clientExtension, $this->allowedExtensions, true)) {
            $fail('Format ekstensi berkas tidak didukung. Harap pilih gambar dengan ekstensi .jpg, .jpeg, .png, atau .webp.');

            return;
        }

        // 2. Validasi Batas Ukuran Berkas (Maksimal 2MB, Minimal 100 Byte)
        $fileSize = $value->getSize();
        if ($fileSize > $this->maxSizeBytes) {
            $fail('Ukuran berkas foto profil melebihi batas maksimal 2 MB (2.048 KB).');

            return;
        }

        if ($fileSize < 100) {
            $fail('Ukuran berkas foto profil terlalu kecil atau berkas kosong.');

            return;
        }

        $realPath = $value->getRealPath();
        if (! $realPath || ! file_exists($realPath) || ! is_readable($realPath)) {
            $fail('Berkas foto sementara tidak dapat diakses pada penyimpanan server.');

            return;
        }

        // 3. Verifikasi Tipe MIME Asli (via finfo)
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $detectedMime = (string) finfo_file($finfo, $realPath);

        if ($detectedMime === 'application/pdf' || str_contains($detectedMime, 'pdf')) {
            $fail('Dokumen PDF tidak diperbolehkan sebagai foto profil. Harap unggah berkas gambar asli.');

            return;
        }

        if (! in_array($detectedMime, $this->allowedMimes, true)) {
            $fail("Tipe MIME berkas terdeteksi tidak valid ('{$detectedMime}'). Hanya format gambar raster JPG, PNG, atau WEBP yang diperbolehkan.");

            return;
        }

        // 4. Verifikasi Magic Bytes Header Gambar
        $handle = @fopen($realPath, 'rb');
        if (! $handle) {
            $fail('Gagal memeriksa integritas biner berkas foto profil.');

            return;
        }
        $headerBytes = (string) fread($handle, 16);
        fclose($handle);

        $hasValidMagicBytes = false;
        // JPEG: FF D8 FF
        if (str_starts_with($headerBytes, "\xFF\xD8\xFF")) {
            $hasValidMagicBytes = true;
        }
        // PNG: 89 50 4E 47 0D 0A 1A 0A
        elseif (str_starts_with($headerBytes, "\x89PNG\r\n\x1a\n")) {
            $hasValidMagicBytes = true;
        }
        // WEBP: 'RIFF' .... 'WEBP'
        elseif (str_starts_with($headerBytes, 'RIFF') && str_contains(substr($headerBytes, 8, 8), 'WEBP')) {
            $hasValidMagicBytes = true;
        }

        if (! $hasValidMagicBytes) {
            $fail('Struktur header berkas tidak sesuai dengan spesifikasi biner gambar JPG, PNG, atau WEBP yang sah.');

            return;
        }

        // 5. Validasi Struktur Raster & Dimensi Gambar via getimagesize
        $imageInfo = @getimagesize($realPath);
        if ($imageInfo === false) {
            $fail('Berkas yang diunggah bukan citra gambar raster yang valid atau berkas mengalami kerusakan.');

            return;
        }

        if (! in_array($imageInfo['mime'] ?? '', $this->allowedMimes, true)) {
            $fail('Format data gambar internal tidak sesuai dengan standar citra foto profil yang diizinkan.');

            return;
        }

        $width = (int) ($imageInfo[0] ?? 0);
        $height = (int) ($imageInfo[1] ?? 0);

        if ($width < 50 || $height < 50) {
            $fail('Dimensi foto profil terlalu kecil. Ukuran minimal yang diizinkan adalah 50x50 piksel.');

            return;
        }

        if ($width > 4096 || $height > 4096) {
            $fail('Dimensi foto profil terlalu besar. Ukuran maksimal yang diizinkan adalah 4.096x4.096 piksel.');

            return;
        }

        // 6. Pemindaian Anti-Malware / Anti-Script / Polyglot Inspection (100% dari isi berkas)
        $actualSize = (int) filesize($realPath);
        $scanLength = min(max($actualSize, 0), $this->maxSizeBytes);
        $fileContents = $scanLength > 0
            ? (string) file_get_contents($realPath, false, null, 0, $scanLength)
            : '';

        $dangerousPatterns = [
            '/<\?php/i' => 'skrip PHP (<?php)',
            '/<\?=/i' => 'skrip PHP short tag (<?=)',
            '/<\s*script\b/i' => 'skrip JavaScript (<script>)',
            '/<\s*svg\b/i' => 'vektor SVG (<svg>)',
            '/<\s*html\b/i' => 'dokumen HTML (<html>)',
            '/<\s*body\b/i' => 'elemen dokumen (<body>)',
            '/<\s*iframe\b/i' => 'elemen iframe (<iframe>)',
            '/<\s*embed\b/i' => 'elemen embed (<embed>)',
            '/<\s*object\b/i' => 'elemen objek (<object>)',
            '/<!ENTITY/i' => 'deklarasi entitas XML (XXE)',
            '/<!DOCTYPE/i' => 'deklarasi DOCTYPE',
            '/javascript\s*:/i' => 'protokol skrip (javascript:)',
            '/vbscript\s*:/i' => 'protokol skrip (vbscript:)',
            '/data\s*:\s*text\/html/i' => 'skema URI HTML',
            '/__halt_compiler\s*\(/i' => 'perintah compiler PHP',
            '/base64_decode\s*\(/i' => 'pola dekoder payload base64',
            '/eval\s*\(/i' => 'pola eksekusi eval()',
            '/passthru\s*\(/i' => 'pola shell passthru()',
            '/system\s*\(/i' => 'pola shell system()',
            '/shell_exec\s*\(/i' => 'pola shell_exec()',
            '/popen\s*\(/i' => 'pola shell popen()',
            '/proc_open\s*\(/i' => 'pola shell proc_open()',
        ];

        foreach ($dangerousPatterns as $pattern => $description) {
            if (preg_match($pattern, $fileContents)) {
                $fail("Berkas foto profil ditolak karena terdeteksi mengandung konten atau kode berbahaya ({$description}).");

                return;
            }
        }

        // 7. Uji Dekompresi Citra dengan Mesin PHP GD
        $gdResource = match ($detectedMime) {
            'image/jpeg' => @imagecreatefromjpeg($realPath),
            'image/png' => @imagecreatefrompng($realPath),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($realPath) : false,
            default => false,
        };

        if ($gdResource === false) {
            $fail('Berkas gambar gagal diproses oleh sistem decoding citra. Pastikan berkas gambar asli dan tidak rusak.');

            return;
        }
    }
}
