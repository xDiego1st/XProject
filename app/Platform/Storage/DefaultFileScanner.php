<?php

declare(strict_types=1);

namespace App\Platform\Storage;

use App\Platform\Contracts\FileScannerContract;
use Symfony\Component\Process\Process;

class DefaultFileScanner implements FileScannerContract
{
    /**
     * @var array<int, string>
     */
    private const BLOCKED_MIME_TYPES = [
        'text/html',
        'application/xhtml+xml',
        'image/svg+xml',
        'image/svg',
        'application/x-php',
        'text/x-php',
        'application/x-httpd-php',
        'application/x-executable',
        'application/x-dosexec',
        'application/x-sharedlib',
        'application/x-sh',
        'text/x-shellscript',
        'application/javascript',
        'text/javascript',
    ];

    /**
     * @var array<int, string>
     */
    private const BLOCKED_EXTENSIONS = [
        'php',
        'phtml',
        'phar',
        'php3',
        'php4',
        'php5',
        'php7',
        'php8',
        'svg',
        'svgz',
        'html',
        'htm',
        'xhtml',
        'js',
        'mjs',
        'exe',
        'dll',
        'bat',
        'cmd',
        'sh',
        'bash',
        'cgi',
        'pl',
        'py',
    ];

    /**
     * @var array<string, array<int, string>>
     */
    private const EXTENSION_MIME_ALLOWLIST = [
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'gif' => ['image/gif'],
        'webp' => ['image/webp'],
        'pdf' => ['application/pdf'],
        'txt' => ['text/plain'],
        'csv' => ['text/plain', 'text/csv', 'application/csv'],
        'json' => ['application/json', 'text/plain'],
        'zip' => ['application/zip', 'application/x-zip-compressed'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
    ];

    public function scan(string $absolutePath): array
    {
        if ($absolutePath === '' || ! is_file($absolutePath) || ! is_readable($absolutePath)) {
            return $this->infected('invalid_file', 'File tidak ditemukan atau tidak dapat dibaca.');
        }

        $size = filesize($absolutePath);
        if ($size === false || $size <= 0) {
            return $this->infected('empty_file', 'File kosong (0 byte).');
        }

        $extension = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));
        if ($extension !== '' && in_array($extension, self::BLOCKED_EXTENSIONS, true)) {
            return $this->infected('blocked_extension', "Ekstensi file [.{$extension}] diblokir demi keamanan.");
        }

        $detectedMime = $this->detectRealMime($absolutePath);
        if (in_array($detectedMime, self::BLOCKED_MIME_TYPES, true)) {
            return $this->infected('blocked_mime', "Tipe MIME [{$detectedMime}] terdeteksi berbahaya.", [
                'detected_mime' => $detectedMime,
                'extension' => $extension,
            ]);
        }

        $header = $this->readFileHead($absolutePath, 8192);
        if ($this->containsExecutableOrScriptSignature($header)) {
            return $this->infected('malicious_signature', 'Payload biner/skrip berbahaya terdeteksi di dalam isi berkas.', [
                'detected_mime' => $detectedMime,
                'extension' => $extension,
            ]);
        }

        if ($extension !== '' && isset(self::EXTENSION_MIME_ALLOWLIST[$extension])) {
            $allowedMimes = self::EXTENSION_MIME_ALLOWLIST[$extension];
            if (! in_array($detectedMime, $allowedMimes, true)) {
                return $this->infected('mime_mismatch', "Ketidakcocokan ekstensi [.{$extension}] dengan MIME nyata [{$detectedMime}].", [
                    'detected_mime' => $detectedMime,
                    'extension' => $extension,
                ]);
            }

            if ($extension === 'pdf' && ! str_starts_with(ltrim($header), '%PDF-')) {
                return $this->infected('invalid_pdf_magic', 'Header magic bytes PDF tidak valid.', [
                    'detected_mime' => $detectedMime,
                ]);
            }
        }

        // Optional ClamAV hook when enabled via config
        if ((bool) config('platform.storage.clamav.enabled', false)) {
            $clamResult = $this->runClamAvScan($absolutePath);
            if (! $clamResult['clean']) {
                return $clamResult;
            }
        }

        return [
            'clean' => true,
            'status' => 'clean',
            'threat' => null,
            'scanner' => 'default_finfo_magic_scanner',
            'metadata' => [
                'detected_mime' => $detectedMime,
                'extension' => $extension,
                'size_bytes' => $size,
            ],
        ];
    }

    private function detectRealMime(string $absolutePath): string
    {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo === false) {
            return 'application/octet-stream';
        }

        $mime = finfo_file($finfo, $absolutePath);
        unset($finfo);

        return is_string($mime) && $mime !== '' ? strtolower($mime) : 'application/octet-stream';
    }

    private function readFileHead(string $absolutePath, int $maxBytes): string
    {
        $handle = fopen($absolutePath, 'rb');
        if (! is_resource($handle)) {
            return '';
        }

        try {
            $bytes = fread($handle, $maxBytes);

            return is_string($bytes) ? $bytes : '';
        } finally {
            fclose($handle);
        }
    }

    private function containsExecutableOrScriptSignature(string $bytes): bool
    {
        if ($bytes === '') {
            return false;
        }

        // ELF executable or PE/MZ Windows executable or shebang script
        if (str_starts_with($bytes, "\x7fELF") || str_starts_with($bytes, 'MZ') || str_starts_with($bytes, '#!')) {
            return true;
        }

        $lower = strtolower($bytes);
        $dangerousTokens = [
            '<?php',
            '<?=',
            '<script',
            '<svg',
            '<html',
            '<!doctype html',
            'javascript:',
            'onload=',
            'onerror=',
        ];

        foreach ($dangerousTokens as $token) {
            if (str_contains($lower, $token)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{clean: bool, status: string, threat: string|null, scanner: string, metadata: array<string, mixed>}
     */
    private function runClamAvScan(string $absolutePath): array
    {
        $binary = (string) config('platform.storage.clamav.binary', 'clamdscan');
        $process = new Process([$binary, '--no-summary', $absolutePath]);
        $process->setTimeout((int) config('platform.storage.clamav.timeout', 30));
        $process->run();

        $exitCode = $process->getExitCode();

        if ($exitCode === 0) {
            return [
                'clean' => true,
                'status' => 'clean',
                'threat' => null,
                'scanner' => 'clamav',
                'metadata' => ['exit_code' => 0],
            ];
        }

        return [
            'clean' => false,
            'status' => $exitCode === 1 ? 'infected' : 'error',
            'threat' => trim($process->getOutput().' '.$process->getErrorOutput()) ?: 'ClamAV scan rejected file',
            'scanner' => 'clamav',
            'metadata' => ['exit_code' => $exitCode],
        ];
    }

    /**
     * @param  array<string, mixed>  $metadata
     * @return array{clean: bool, status: string, threat: string|null, scanner: string, metadata: array<string, mixed>}
     */
    private function infected(string $code, string $message, array $metadata = []): array
    {
        return [
            'clean' => false,
            'status' => 'blocked',
            'threat' => $code,
            'scanner' => 'default_finfo_magic_scanner',
            'metadata' => array_merge($metadata, ['reason' => $message]),
        ];
    }
}
