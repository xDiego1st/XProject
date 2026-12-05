<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Platform\TaskQueue\JobProgress;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SchedulerTaskDownloadController extends Controller
{
    /**
     * Serve a private Scheduler Task V.1.0 output file behind strict realpath jail & ownership/permission checks.
     */
    public function download(string $token): BinaryFileResponse
    {
        $task = JobProgress::get($token);
        abort_if(! is_array($task), 404, 'Tugas ekspor sudah kedaluwarsa atau tidak ditemukan.');

        $user = auth()->user();
        abort_unless($user !== null, 403, 'Autentikasi diperlukan untuk mengunduh berkas.');

        $ownerId = (int) ($task['user_id'] ?? 0);
        $isOwner = $ownerId > 0 && $ownerId === (int) $user->id;
        $isPrivileged = $user->hasRole('SUPER-ADMIN') || $user->can('system.queue.manage');

        abort_unless(
            $isOwner || $isPrivileged,
            403,
            'Anda tidak memiliki akses ke berkas ekspor ini.'
        );

        $downloadPath = trim((string) ($task['download_path'] ?? ''));
        if ($downloadPath === '' && isset($task['message']) && str_starts_with((string) $task['message'], 'DOWNLOAD:')) {
            $downloadPath = trim(substr((string) $task['message'], strlen('DOWNLOAD:')));
        }

        abort_if(
            $downloadPath === '' || str_contains($downloadPath, "\0") || str_contains($downloadPath, '..'),
            404,
            'Berkas ekspor tidak ditemukan.'
        );

        $diskName = is_string($task['download_disk'] ?? null) && $task['download_disk'] !== ''
            ? $task['download_disk']
            : (string) config('platform.storage.private_disk', 'local');

        $candidatePath = $downloadPath;
        if (! str_starts_with($downloadPath, DIRECTORY_SEPARATOR)) {
            try {
                $candidatePath = Storage::disk($diskName)->path($downloadPath);
            } catch (\Throwable) {
                $candidatePath = storage_path('app/'.ltrim($downloadPath, '/'));
            }
        }

        $realFile = realpath($candidatePath);
        $allowedRoots = $this->resolveAllowedPrivateRoots($diskName);
        $publicRoot = realpath(storage_path('app/public'));

        $insideAllowedRoot = false;
        if ($realFile !== false && is_file($realFile)) {
            foreach ($allowedRoots as $root) {
                if (str_starts_with($realFile, $root.DIRECTORY_SEPARATOR)) {
                    $insideAllowedRoot = true;
                    break;
                }
            }

            if ($publicRoot !== false && str_starts_with($realFile, $publicRoot.DIRECTORY_SEPARATOR)) {
                $insideAllowedRoot = false;
            }
        }

        abort_unless(
            $insideAllowedRoot,
            404,
            'Berkas ekspor tidak ditemukan atau berada di luar direktori privat.'
        );

        return response()->download($realFile, basename($realFile), [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * @return array<int, string>
     */
    protected function resolveAllowedPrivateRoots(string $diskName): array
    {
        $candidates = [
            storage_path('app/private'),
            storage_path('app'),
        ];

        try {
            $diskRoot = Storage::disk($diskName)->path('');
            if (is_string($diskRoot) && $diskRoot !== '') {
                array_unshift($candidates, $diskRoot);
            }
        } catch (\Throwable) {
            // Fallback to storage/app roots
        }

        $roots = [];
        foreach ($candidates as $dir) {
            $real = realpath($dir);
            if ($real !== false && is_dir($real)) {
                $roots[] = $real;
            }
        }

        return array_values(array_unique($roots));
    }
}
