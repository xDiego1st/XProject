<?php

declare(strict_types=1);

namespace App\Livewire\Platform\System;

use App\Platform\System\LogTailViewerService;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Traits\WithSweetAlert;
use Illuminate\Auth\Access\AuthorizationException;
use InvalidArgumentException;
use Livewire\Component;

class LogViewer extends Component
{
    use WithProgressiveDeferredLoad, WithSweetAlert;

    public string $selectedFile = 'laravel.log';

    public int $tailLines = 100;

    public string $levelFilter = 'ALL';

    public string $keyword = '';

    /**
     * @var array<int, array{filename: string, size: int, size_human: string, modified_at: string}>
     */
    public array $logFiles = [];

    public string $logContent = '';

    public int $totalBytes = 0;

    public bool $isTruncated = false;

    public string $errorMessage = '';

    public function mount(?string $file = null): void
    {
        $this->authorizeLogsAccess();

        $requested = $file ?? (string) request()->query('file', '');
        if ($requested !== '') {
            // Validate strictly on mount so path traversal fails immediately with 403
            app(LogTailViewerService::class)->resolveSafeLogPath($requested);
            $this->selectedFile = basename($requested);
        }

        $this->mountWithProgressiveDeferredLoad();

        if ($this->readyToLoad) {
            $this->loadDataInit();
        }
    }

    public function loadDataInit(): void
    {
        $this->authorizeLogsAccess();

        $service = app(LogTailViewerService::class);
        $this->logFiles = $service->listLogFiles();

        if ($this->selectedFile === '' && $this->logFiles !== []) {
            $this->selectedFile = $this->logFiles[0]['filename'];
        }

        $this->refreshTail();
        $this->readyToLoad = true;
    }

    public function updatedSelectedFile(): void
    {
        $this->refreshTail();
    }

    public function updatedTailLines(): void
    {
        $this->refreshTail();
    }

    public function updatedLevelFilter(): void
    {
        $this->refreshTail();
    }

    public function updatedKeyword(): void
    {
        $this->refreshTail();
    }

    public function refreshTail(): void
    {
        $this->authorizeLogsAccess();
        $this->errorMessage = '';

        $service = app(LogTailViewerService::class);
        $this->logFiles = $service->listLogFiles();

        try {
            $result = $service->tail(
                filename: $this->selectedFile,
                lines: $this->tailLines,
                levelFilter: $this->levelFilter,
                search: $this->keyword
            );

            $this->selectedFile = $result['filename'];
            $this->logContent = $result['content'];
            $this->totalBytes = $result['total_bytes'];
            $this->isTruncated = $result['truncated'];
        } catch (AuthorizationException $e) {
            throw $e;
        } catch (InvalidArgumentException $e) {
            $this->logContent = '';
            $this->totalBytes = 0;
            $this->isTruncated = false;
            $this->errorMessage = $e->getMessage();
        }
    }

    protected function authorizeLogsAccess(): void
    {
        $user = auth()->user();
        if (! $user || (! $user->hasRole('SUPER-ADMIN') && ! $user->can('system.logs.view'))) {
            throw new AuthorizationException('Anda tidak memiliki izin system.logs.view untuk membuka Log Viewer.');
        }
    }

    public function render()
    {
        $fileOptions = array_map(
            static fn (array $f): array => [
                'value' => $f['filename'],
                'label' => "{$f['filename']} ({$f['size_human']})",
            ],
            $this->logFiles
        );

        return view('livewire.system.log-viewer', [
            'fileOptions' => $fileOptions,
        ])
            ->layout('layouts.base')
            ->layoutData(['title' => 'Application Log Viewer']);
    }
}
