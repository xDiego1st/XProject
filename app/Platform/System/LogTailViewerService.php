<?php

declare(strict_types=1);

namespace App\Platform\System;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;

/**
 * FR-SYS-003: Strictly path-confined, tail-streamed (256 KB max via fseek),
 * credential-masking log viewer service jailed to storage_path('logs').
 */
class LogTailViewerService
{
    public const MAX_TAIL_BYTES = 262144; // 256 KB

    public const MAX_LINES = 1000;

    /**
     * List available .log files inside storage_path('logs') safely.
     *
     * @return array<int, array{filename: string, size: int, size_human: string, modified_at: string}>
     */
    public function listLogFiles(): array
    {
        $baseDir = $this->baseDirectory();
        if (! is_dir($baseDir)) {
            return [];
        }

        $items = [];
        foreach (File::files($baseDir) as $file) {
            if (strtolower($file->getExtension()) !== 'log') {
                continue;
            }

            $items[] = [
                'filename' => basename($file->getFilename()),
                'size' => (int) $file->getSize(),
                'size_human' => $this->formatBytes((int) $file->getSize()),
                'modified_at' => date('Y-m-d H:i:s', (int) $file->getMTime()),
                'mtime' => (int) $file->getMTime(),
            ];
        }

        usort($items, static fn (array $a, array $b): int => $b['mtime'] <=> $a['mtime']);

        return array_map(static function (array $item): array {
            unset($item['mtime']);

            return $item;
        }, $items);
    }

    /**
     * Resolve and strictly confine a log filename to storage_path('logs').
     *
     * @throws AuthorizationException|InvalidArgumentException
     */
    public function resolveSafeLogPath(string $filename): string
    {
        $trimmed = trim($filename);
        if ($trimmed === '') {
            throw new InvalidArgumentException('Nama berkas log tidak boleh kosong.');
        }

        // Reject any path traversal attempt or directory separator immediately
        if (
            str_contains($trimmed, '..')
            || str_contains($trimmed, '/')
            || str_contains($trimmed, '\\')
            || str_contains($trimmed, "\0")
        ) {
            throw new AuthorizationException('Akses ditolak: traversal direktori log tidak diizinkan.');
        }

        $safeName = basename($trimmed);
        if ($safeName !== $trimmed || ! str_ends_with(strtolower($safeName), '.log')) {
            throw new AuthorizationException('Akses ditolak: hanya berkas berekstensi .log di direktori log sistem yang diizinkan.');
        }

        $baseDir = $this->baseDirectory();
        $realBase = realpath($baseDir);
        if ($realBase === false || ! is_dir($realBase)) {
            throw new InvalidArgumentException('Direktori log aplikasi tidak ditemukan.');
        }

        $candidate = $realBase.DIRECTORY_SEPARATOR.$safeName;
        $realTarget = realpath($candidate);

        if ($realTarget === false || ! is_file($realTarget)) {
            throw new InvalidArgumentException('Berkas log tidak ditemukan.');
        }

        $normalizedBase = rtrim($realBase, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
        if (! str_starts_with($realTarget, $normalizedBase)) {
            throw new AuthorizationException('Akses ditolak: berkas berada di luar direktori storage/logs.');
        }

        return $realTarget;
    }

    /**
     * Read up to last 256 KB via fseek(), filter lines, and mask credentials before returning.
     *
     * @return array{
     *     filename: string,
     *     lines: array<int, string>,
     *     content: string,
     *     total_bytes: int,
     *     truncated: bool,
     *     masked: bool
     * }
     */
    public function tail(
        string $filename = 'laravel.log',
        int $lines = 100,
        ?string $levelFilter = null,
        ?string $search = null,
    ): array {
        $lineLimit = max(1, min(self::MAX_LINES, $lines));
        $path = $this->resolveSafeLogPath($filename);
        $fileSize = (int) (@filesize($path) ?: 0);

        if ($fileSize === 0) {
            return [
                'filename' => basename($path),
                'lines' => [],
                'content' => '',
                'total_bytes' => 0,
                'truncated' => false,
                'masked' => true,
            ];
        }

        $bytesToRead = min($fileSize, self::MAX_TAIL_BYTES);
        $truncated = $fileSize > self::MAX_TAIL_BYTES;

        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            return [
                'filename' => basename($path),
                'lines' => [],
                'content' => '',
                'total_bytes' => $fileSize,
                'truncated' => $truncated,
                'masked' => true,
            ];
        }

        try {
            if ($truncated) {
                fseek($handle, -$bytesToRead, SEEK_END);
            }
            $buffer = (string) fread($handle, $bytesToRead);
        } finally {
            fclose($handle);
        }

        // If we seeked into the middle of a line, drop the partial first line
        if ($truncated) {
            $firstNewline = strpos($buffer, "\n");
            if ($firstNewline !== false) {
                $buffer = substr($buffer, $firstNewline + 1);
            }
        }

        $buffer = mb_convert_encoding($buffer, 'UTF-8', 'UTF-8');
        $rawLines = preg_split("/\r\n|\n|\r/", rtrim($buffer, "\r\n")) ?: [];

        // Mask sensitive credentials & tokens BEFORE filtering/returning
        $maskedLines = array_map(
            fn (string $line): string => $this->maskSensitiveContent($line),
            $rawLines
        );

        $level = $levelFilter !== null ? strtoupper(trim($levelFilter)) : '';
        $keyword = $search !== null ? trim($search) : '';

        if ($level !== '' && $level !== 'ALL') {
            $maskedLines = array_values(array_filter(
                $maskedLines,
                static fn (string $line): bool => str_contains(strtoupper($line), '.'.$level)
                    || str_contains(strtoupper($line), '['.$level.']')
                    || str_contains(strtoupper($line), ' '.$level.':')
            ));
        }

        if ($keyword !== '') {
            $maskedLines = array_values(array_filter(
                $maskedLines,
                static fn (string $line): bool => stripos($line, $keyword) !== false
            ));
        }

        $sliced = array_slice($maskedLines, -$lineLimit);

        return [
            'filename' => basename($path),
            'lines' => array_values($sliced),
            'content' => implode("\n", $sliced),
            'total_bytes' => $fileSize,
            'truncated' => $truncated,
            'masked' => true,
        ];
    }

    /**
     * Convenience helper returning masked tail text or friendly fallback message.
     */
    public function readTailContent(string $filename = 'laravel.log', int $lines = 100): string
    {
        try {
            $result = $this->tail($filename, $lines);

            return $result['content'] !== '' ? $result['content'] : 'Log file is empty.';
        } catch (InvalidArgumentException) {
            return 'Log file not found.';
        }
    }

    /**
     * Mask credentials, bearer tokens, API keys, DSN passwords, and env secrets.
     */
    public function maskSensitiveContent(string $text): string
    {
        if ($text === '') {
            return '';
        }

        $sensitiveKeyPattern = '(?:APP_KEY|OTP|RECOVERY_CODES|PASSPHRASE|SECRET_KEY|CLIENT_SECRET|API_KEY|X-API-KEY|PRIVATE_KEY|ACCESS_TOKEN|REFRESH_TOKEN|PASSWORD_CONFIRMATION|CURRENT_PASSWORD|NEW_PASSWORD|PASSWORD|SECRET|TOKEN|[A-Z0-9_]+_(?:API_KEY|SECRET_KEY|ACCESS_KEY|PRIVATE_KEY|SECRET|TOKEN|PASSWORD|PASSWD|PASSPHRASE)|[A-Z0-9_]*SECRET_[A-Z0-9_]*)';

        $patterns = [
            // Bearer / Basic tokens
            '/(Authorization["\']?\s*[:=]\s*["\']?(?:Bearer|Basic)\s+)[^\s"\',;}\]]+/i' => '$1[REDACTED]',
            '/\b(Bearer|Basic)\s+[A-Za-z0-9\-._~+\/]+=*/i' => '$1 [REDACTED]',

            // Quoted env / JSON / PHP array secret values (handles spaces and escaped quotes inside "..." or '...')
            '/(["\']?\b'.$sensitiveKeyPattern.'\b["\']?\s*(?:=>|[:=])\s*)"(?:[^"\\\\]|\\\\.)+"/i' => '$1"[REDACTED]"',
            '/(["\']?\b'.$sensitiveKeyPattern.'\b["\']?\s*(?:=>|[:=])\s*)\'(?:[^\'\\\\]|\\\\.)+\'/i' => '$1\'[REDACTED]\'',

            // Unquoted env / key-value secret values
            '/(["\']?\b'.$sensitiveKeyPattern.'\b["\']?\s*(?:=>|[:=])\s*)([^\s"\',;}\]]+)/i' => '$1[REDACTED]',

            // URL / DSN embedded credentials: scheme://user:pass@host
            '/([a-z][a-z0-9+.-]*:\/\/[^:\s\/@]+:)([^@\s\/]+)(@)/i' => '$1[REDACTED]$3',
        ];

        $masked = $text;
        foreach ($patterns as $pattern => $replacement) {
            $masked = (string) preg_replace($pattern, $replacement, $masked);
        }

        return $masked;
    }

    private function baseDirectory(): string
    {
        return storage_path('logs');
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $pow = (int) floor(log($bytes, 1024));
        $pow = min($pow, count($units) - 1);

        return round($bytes / (1024 ** $pow), 2).' '.$units[$pow];
    }
}
