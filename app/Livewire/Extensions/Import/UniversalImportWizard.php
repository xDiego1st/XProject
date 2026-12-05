<?php

declare(strict_types=1);

namespace App\Livewire\Extensions\Import;

use App\Extensions\ImportExport\Adapters\AbstractImportAdapter;
use App\Extensions\ImportExport\Enums\ImportJobStatus;
use App\Extensions\ImportExport\Enums\ImportStrategy;
use App\Extensions\ImportExport\Enums\StagingRowStatus;
use App\Extensions\ImportExport\ImportExportExtension;
use App\Extensions\ImportExport\Models\ImportFile;
use App\Extensions\ImportExport\Models\ImportJob;
use App\Extensions\ImportExport\Models\ImportMappingProfileVersion;
use App\Extensions\ImportExport\Models\ImportStagingRow;
use App\Extensions\ImportExport\Services\DataProfilingService;
use App\Extensions\ImportExport\Services\HeaderDetectionEngine;
use App\Extensions\ImportExport\Services\ImportAdapterRegistry;
use App\Extensions\ImportExport\Services\ImportFileService;
use App\Extensions\ImportExport\Services\ImportReportExportService;
use App\Extensions\ImportExport\Services\IntelligentMappingEngine;
use App\Extensions\ImportExport\Services\MappingProfileService;
use App\Extensions\ImportExport\Services\StreamingSpreadsheetReader;
use App\Extensions\ImportExport\Services\ValidationAndDeduplicationEngine;
use App\Jobs\Tracked\ExecuteGenericImportJob;
use App\Jobs\Tracked\PrepareImportStagingJob;
use App\Models\User;
use App\Platform\Iam\FeatureFlagService;
use App\Platform\TaskQueue\WithJobProgress;
use App\Platform\UI\Traits\WithCustomPagination;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class UniversalImportWizard extends Component
{
    use WithCustomPagination;
    use WithFileUploads;
    use WithJobProgress;

    #[Locked]
    public string $adapter = 'users';

    #[Locked]
    public ?int $importJobId = null;

    #[Locked]
    public ?int $activeFileId = null;

    #[Locked]
    public ?int $editingStagingRowId = null;

    public bool $isOpen = false;

    public int $currentStep = 1;

    public int $maxStepReached = 1;

    public string $strategy = 'upsert';

    public bool $strictAtomic = false;

    public bool $skipHiddenRows = true;

    public bool $isStagingRunning = false;

    public string $previewFilter = 'all';

    /** @var array<int, TemporaryUploadedFile> */
    public array $uploadedFiles = [];

    /** @var array<int, array<string, mixed>> */
    public array $sheetList = [];

    public int $headerRowNumber = 1;

    public int $headerConfidence = 0;

    public bool $headerRequiresConfirmation = false;

    /** @var array<int, array<string, mixed>> */
    public array $headerCandidates = [];

    /** @var array<int, string> */
    public array $duplicateHeaders = [];

    /** @var array<int, string> */
    public array $rawPreviewColumns = [];

    /** @var array<int, array<string, mixed>> */
    public array $rawPreviewRows = [];

    /** @var array<string, array<string, mixed>> */
    public array $mappings = [];

    public ?int $selectedProfileId = null;

    public ?string $autoDetectedProfileName = null;

    public int $autoDetectedProfileOverlap = 0;

    public string $newProfileName = '';

    public string $newProfileDescription = '';

    public string $newProfileVisibility = 'private';

    /** @var array<string, string> */
    public array $lookupInputSelections = [];

    /** @var array<string, mixed> */
    public array $editRowValues = [];

    /** @var array<string, mixed> */
    public array $dryRunSummary = [];

    /** @var array<string, mixed> */
    public array $executionSummary = [];

    public function boot(): void
    {
        if (! $this->isImportExportEnabled()) {
            return;
        }

        if (! app()->bound(ImportAdapterRegistry::class)) {
            app(ImportExportExtension::class)->boot();
        }
    }

    protected function selectionPageName(): string
    {
        return 'importPreviewPage';
    }

    public function mount(string $adapter = 'users'): void
    {
        $this->mountWithJobProgress();

        if (! $this->isImportExportEnabled()) {
            $this->adapter = $adapter !== '' ? $adapter : 'users';
            $this->isOpen = false;

            return;
        }

        $registry = app(ImportAdapterRegistry::class);
        $this->adapter = $registry->has($adapter) ? $adapter : ($registry->registeredKeys()[0] ?? 'users');
        $resolvedAdapter = $registry->resolve($this->adapter);
        $this->strategy = $resolvedAdapter->defaultStrategy()->value;
    }

    #[On('show-import-ui')]
    #[On('open-universal-import-wizard')]
    public function openWizard(?string $adapter = null): void
    {
        $actor = $this->actor();
        $this->ensureImportExportEnabled($actor);
        $registry = app(ImportAdapterRegistry::class);

        if (is_string($adapter) && $adapter !== '' && $registry->has($adapter)) {
            $this->adapter = $adapter;
        }

        $adapterInstance = $registry->resolve($this->adapter);
        $authResp = $adapterInstance->authorizeAccess($actor);
        if ($authResp->denied()) {
            $this->alertMessage('error', 'Akses Ditolak', $authResp->message() ?: 'Anda tidak memiliki izin melakukan impor data.');

            return;
        }

        $this->resetWizardState($adapterInstance);
        $this->isOpen = true;
    }

    public function closeWizard(): void
    {
        $this->isOpen = false;
        $this->resetSelect();
        $this->dispatch('reloadTable');
    }

    #[On('load-import-job-into-wizard')]
    public function loadExistingJob(int $jobId): void
    {
        $actor = $this->actor();
        $this->ensureImportExportEnabled($actor);
        $job = ImportJob::with('files')->findOrFail($jobId);
        Gate::forUser($actor)->authorize('update', $job);

        $adapterInstance = app(ImportAdapterRegistry::class)->resolve($job->adapter_key);
        $this->resetWizardState($adapterInstance);

        $this->adapter = $job->adapter_key;
        $this->importJobId = $job->id;
        $this->strategy = $job->strategy;
        $this->strictAtomic = $job->strict_atomic;
        $this->skipHiddenRows = (bool) ($job->options['ignore_hidden_rows'] ?? $job->getMeta('skip_hidden_rows', true));
        $this->selectedProfileId = $job->profile_id;
        $this->executionSummary = $job->summary_stats;
        $this->isOpen = true;

        $firstFile = $job->files()->orderBy('id')->first();
        if ($firstFile !== null) {
            $this->activeFileId = $firstFile->id;
            $this->loadActiveFileInspection($firstFile);
        }

        $savedMappings = $job->getMeta('mappings_snapshot', []);
        if (is_array($savedMappings) && $savedMappings !== []) {
            $this->mappings = $savedMappings;
        }

        $status = $job->statusEnum();
        $step = match ($status) {
            ImportJobStatus::Draft, ImportJobStatus::Uploaded, ImportJobStatus::Configured => $firstFile ? 2 : 1,
            ImportJobStatus::Mapped => 3,
            ImportJobStatus::Reconciling => $adapterInstance->usesLookupReconciliation() ? 4 : 5,
            ImportJobStatus::Ready => 5,
            ImportJobStatus::Validating => 3,
            ImportJobStatus::Queued, ImportJobStatus::Executing, ImportJobStatus::PausedSlice => 7,
            ImportJobStatus::Completed, ImportJobStatus::CompletedWithErrors, ImportJobStatus::Failed, ImportJobStatus::Cancelled => 8,
        };

        $this->currentStep = $step;
        $this->maxStepReached = max($step, 1);

        if (is_string($job->queue_token) && $job->queue_token !== '' && in_array($status, [ImportJobStatus::Executing, ImportJobStatus::Validating], true)) {
            $this->jobToken = $job->queue_token;
        }
    }

    public function goToStep(int $step): void
    {
        $this->ensureImportExportEnabled();

        if (! $this->isOpen) {
            return;
        }

        if ($step < 1 || $step > 8 || $step > $this->maxStepReached) {
            return;
        }

        if ($step > 1 && $this->importJobId === null) {
            return;
        }

        if ($this->importJobId !== null) {
            $this->currentJob();
        }

        $this->currentStep = $step;
    }

    public function downloadDynamicTemplate(): ?BinaryFileResponse
    {
        $actor = $this->actor();
        $this->ensureImportExportEnabled($actor);

        try {
            $adapter = $this->resolveAdapter();
            $authResp = $adapter->authorizeAccess($actor);
            if ($authResp->denied()) {
                $this->alertMessage('error', 'Akses Ditolak', $authResp->message() ?: 'Anda tidak berwenang mengunduh template ini.');

                return null;
            }

            $path = app(ImportReportExportService::class)->generateDynamicTemplate($this->adapter);

            return response()->download($path, "template-import-{$this->adapter}.xlsx")->deleteFileAfterSend(true);
        } catch (Throwable $e) {
            $this->alertMessage('error', 'Gagal Membuat Template', $e->getMessage());

            return null;
        }
    }

    public function updatedUploadedFiles(): void
    {
        $this->processUploadedFiles();
    }

    public function processUploadedFiles(): void
    {
        if ($this->uploadedFiles === []) {
            return;
        }

        $actor = $this->actor();
        $this->ensureImportExportEnabled($actor);
        $adapter = $this->resolveAdapter();
        $authResp = $adapter->authorizeAccess($actor);
        if ($authResp->denied()) {
            $this->alertMessage('error', 'Akses Ditolak', $authResp->message() ?: 'Anda tidak diizinkan mengunggah file.');

            return;
        }

        $this->validate([
            'uploadedFiles' => ['required', 'array', 'min:1', 'max:5'],
            'uploadedFiles.*' => ['file', 'max:51200'],
        ]);

        try {
            $job = $this->importJobId !== null
                ? $this->currentJob()
                : $this->createDraftJob($actor, $adapter);

            $fileService = app(ImportFileService::class);
            $nextOrder = ((int) $job->files()->count()) + 1;
            $lastFile = null;

            foreach ($this->uploadedFiles as $uploaded) {
                $lastFile = $fileService->storeUploadedFile($job, $uploaded, $nextOrder);
                $nextOrder++;
            }

            $this->uploadedFiles = [];

            if ($lastFile !== null) {
                $job->status = ImportJobStatus::Uploaded->value;
                $job->save();

                $this->activeFileId = $lastFile->id;
                $this->loadActiveFileInspection($lastFile);

                $this->maxStepReached = max($this->maxStepReached, 2);
                $this->currentStep = 2;
            }
        } catch (Throwable $e) {
            $this->uploadedFiles = [];
            $this->alertMessage('error', 'Gagal Memproses Berkas', $e->getMessage());
        }
    }

    public function removeUploadedFile(int $fileId): void
    {
        $job = $this->currentJob();
        $file = $job->files()->where('id', $fileId)->firstOrFail();

        if (is_string($file->file_path) && $file->file_path !== '') {
            Storage::disk($file->disk ?: 'private')->delete($file->file_path);
        }

        $file->delete();

        $remaining = $job->files()->orderBy('id')->first();
        if ($remaining === null) {
            $this->activeFileId = null;
            $this->sheetList = [];
            $this->rawPreviewColumns = [];
            $this->rawPreviewRows = [];
            $this->currentStep = 1;
            $this->maxStepReached = 1;
        } else {
            $this->activeFileId = $remaining->id;
            $this->loadActiveFileInspection($remaining);
        }
    }

    public function selectFileForPreview(int $fileId): void
    {
        $job = $this->currentJob();
        $file = $job->files()->where('id', $fileId)->firstOrFail();
        $this->activeFileId = $file->id;
        $this->loadActiveFileInspection($file);
    }

    public function toggleSheetSelection(int $sheetIndex): void
    {
        $job = $this->currentJob();
        $file = $this->activeFile($job);
        if ($file === null || ! isset($this->sheetList[$sheetIndex])) {
            return;
        }

        $this->sheetList[$sheetIndex]['selected'] = ! (bool) ($this->sheetList[$sheetIndex]['selected'] ?? false);
        $selectedNames = [];
        foreach ($this->sheetList as $sheet) {
            if (! empty($sheet['selected'])) {
                $selectedNames[] = (string) $sheet['name'];
            }
        }

        if ($selectedNames !== []) {
            $file->sheet_name = $selectedNames[0];
        }

        $file->mergeMeta(['sheets_metadata' => $this->sheetList]);
        $file->save();
    }

    public function selectCandidateHeaderRow(int $rowNumber): void
    {
        $this->headerRowNumber = max(1, $rowNumber);
        $this->refreshHeaderDetectionForActiveFile();
    }

    public function updatedHeaderRowNumber(): void
    {
        $this->headerRowNumber = max(1, (int) $this->headerRowNumber);
        $this->refreshHeaderDetectionForActiveFile();
    }

    public function confirmStructureAndProceed(): void
    {
        $job = $this->currentJob();
        $file = $this->activeFile($job);
        if ($file === null) {
            $this->alertMessage('warning', 'Belum Ada Berkas', 'Silakan unggah minimal satu berkas spreadsheet terlebih dahulu.');

            return;
        }

        $selectedCount = 0;
        foreach ($this->sheetList as $sheet) {
            if (! empty($sheet['selected'])) {
                $selectedCount++;
            }
        }
        if ($selectedCount === 0 && $this->sheetList !== []) {
            $this->sheetList[0]['selected'] = true;
            $file->sheet_name = (string) ($this->sheetList[0]['name'] ?? 'Sheet1');
            $file->mergeMeta(['sheets_metadata' => $this->sheetList]);
            $file->save();
        }

        $this->refreshHeaderDetectionForActiveFile($this->headerRowNumber);
        $this->buildSmartColumnMappings($job, $file);

        $existingOptions = $job->options;
        $existingOptions['ignore_hidden_rows'] = (bool) $this->skipHiddenRows;
        $job->mergeMeta([
            'options' => $existingOptions,
            'skip_hidden_rows' => (bool) $this->skipHiddenRows,
        ]);
        $job->status = ImportJobStatus::Mapped->value;
        $job->save();

        $this->maxStepReached = max($this->maxStepReached, 3);
        $this->currentStep = 3;
    }

    public function updateMappingTarget(string $colLetter, string $targetFieldKey): void
    {
        $this->currentJob();
        if (! isset($this->mappings[$colLetter])) {
            return;
        }

        $targetFieldKey = trim($targetFieldKey);

        if ($targetFieldKey === '' || $targetFieldKey === '__SKIP__') {
            $this->mappings[$colLetter]['action'] = 'SKIP';
            $this->mappings[$colLetter]['target_field_key'] = null;
            $this->mappings[$colLetter]['is_manual_override'] = true;

            return;
        }

        // Prevent duplicate target assignment on another column
        foreach ($this->mappings as $otherCol => $m) {
            if ($otherCol !== $colLetter && ($m['target_field_key'] ?? null) === $targetFieldKey) {
                $this->mappings[$otherCol]['action'] = 'SKIP';
                $this->mappings[$otherCol]['target_field_key'] = null;
            }
        }

        $this->mappings[$colLetter]['action'] = 'MAP';
        $this->mappings[$colLetter]['target_field_key'] = $targetFieldKey;
        $this->mappings[$colLetter]['is_manual_override'] = true;
    }

    public function toggleMappingAction(string $colLetter): void
    {
        $this->currentJob();
        if (! isset($this->mappings[$colLetter])) {
            return;
        }

        $current = (string) ($this->mappings[$colLetter]['action'] ?? 'SKIP');
        if ($current === 'MAP') {
            $this->mappings[$colLetter]['action'] = 'SKIP';
            $this->mappings[$colLetter]['target_field_key'] = null;
        } else {
            $suggested = $this->mappings[$colLetter]['suggested_field_key'] ?? null;
            if ($suggested) {
                $this->updateMappingTarget($colLetter, (string) $suggested);
            }
        }
    }

    public function updateTransformOption(string $colLetter, string $optionKey, mixed $value): void
    {
        $this->currentJob();
        if (! isset($this->mappings[$colLetter])) {
            return;
        }

        $opts = (array) ($this->mappings[$colLetter]['transform_options'] ?? []);
        $opts[$optionKey] = $value;
        $this->mappings[$colLetter]['transform_options'] = $opts;
    }

    public function applyMappingProfile(?int $profileId = null): void
    {
        $job = $this->currentJob();
        $file = $this->activeFile($job);
        if ($file === null) {
            return;
        }

        $pid = $profileId ?? $this->selectedProfileId;
        if (! $pid) {
            return;
        }

        $profiles = app(MappingProfileService::class)->listProfilesForActor(
            $this->adapter,
            $this->actor(),
            $job->scope_key,
            $this->resolveAdapter()->fieldSchema()->fingerprint()
        );

        $chosen = $profiles->firstWhere('id', $pid);
        if ($chosen === null) {
            $this->alertMessage('error', 'Profil Tidak Tersedia', 'Profil mapping tidak ditemukan atau tidak sesuai cakupan akses Anda.');

            return;
        }

        $this->selectedProfileId = (int) $chosen['id'];
        $job->profile_id = $this->selectedProfileId;
        $job->save();

        $version = ! empty($chosen['active_version_id'])
            ? ImportMappingProfileVersion::find((int) $chosen['active_version_id'])
            : null;

        $this->buildSmartColumnMappings($job, $file, $version);
        $this->alertMessage('success', 'Profil Diterapkan', "Mapping dari profil '{$chosen['name']}' berhasil diterapkan.");
    }

    public function saveCurrentMappingProfile(): void
    {
        $job = $this->currentJob();
        $actor = $this->actor();

        $this->validate([
            'newProfileName' => ['required', 'string', 'min:2', 'max:120'],
            'newProfileDescription' => ['nullable', 'string', 'max:300'],
            'newProfileVisibility' => ['required', 'in:private,scope,global'],
        ]);

        $profile = app(MappingProfileService::class)->saveProfile(
            adapterKey: $this->adapter,
            name: $this->newProfileName,
            description: $this->newProfileDescription ?: null,
            visibilityScope: $this->newProfileVisibility,
            actor: $actor,
            scopeKey: $job->scope_key,
            schema: $this->resolveAdapter()->fieldSchema(),
            headerRow: $this->headerRowNumber,
            columnMappings: array_values($this->mappings),
        );

        $this->selectedProfileId = $profile->id;
        $job->profile_id = $profile->id;
        $job->save();

        $this->newProfileName = '';
        $this->newProfileDescription = '';
        $this->alertMessage('success', 'Profil Tersimpan', "Profil mapping '{$profile->name}' berhasil disimpan.");
    }

    public function validateAndBuildStaging(): void
    {
        $job = $this->currentJob();
        $actor = $this->actor();
        $adapter = $this->resolveAdapter();
        $schema = $adapter->fieldSchema();

        $mappedTargets = [];
        foreach ($this->mappings as $m) {
            if (($m['action'] ?? 'SKIP') === 'MAP' && ! empty($m['target_field_key'])) {
                $mappedTargets[] = (string) $m['target_field_key'];
            }
        }

        $missingRequired = [];
        foreach ($schema->requiredKeys() as $reqKey) {
            if (! in_array($reqKey, $mappedTargets, true)) {
                $missingRequired[] = $schema->get($reqKey)?->label ?? $reqKey;
            }
        }

        if ($missingRequired !== []) {
            $this->alertMessage(
                'warning',
                'Kolom Wajib Belum Dipetakan',
                'Silakan petakan kolom wajib berikut: '.implode(', ', $missingRequired)
            );

            return;
        }

        $existingOptions = $job->options;
        $existingOptions['ignore_hidden_rows'] = (bool) $this->skipHiddenRows;

        $job->mergeMeta([
            'options' => $existingOptions,
            'skip_hidden_rows' => (bool) $this->skipHiddenRows,
            'mappings_snapshot' => $this->mappings,
        ]);
        $job->save();

        $totalEstimated = max(1, (int) $job->files()->sum('row_count'));

        if ($totalEstimated > 500) {
            $this->isStagingRunning = true;
            $token = $this->startJob(
                PrepareImportStagingJob::class,
                [$job->id, $actor->id, $this->mappings],
                [
                    'title' => 'Validasi & Persiapan Staging '.$adapter->entityLabel(),
                    'message' => 'Menyiapkan baris staging...',
                    'total' => $totalEstimated,
                    'user_id' => $actor->id,
                ]
            );
            $job->mergeMeta(['queue_token' => $token]);
            $job->save();
            $this->pollStagingProgress();

            return;
        }

        app(ValidationAndDeduplicationEngine::class)->buildStagingForJob($job, $actor, $this->mappings);
        $this->advanceAfterStaging($job->fresh());
    }

    public function pollStagingProgress(): void
    {
        if (! $this->isStagingRunning || $this->importJobId === null) {
            return;
        }

        $this->pollJobProgress(true);
        $job = $this->currentJob();

        if ($job->statusEnum() !== ImportJobStatus::Validating) {
            $this->isStagingRunning = false;
            if ($job->statusEnum() === ImportJobStatus::Failed) {
                $this->alertMessage('error', 'Validasi Gagal', $job->error_message ?: 'Terjadi kesalahan saat memvalidasi data.');

                return;
            }

            $this->advanceAfterStaging($job);
        }
    }

    public function resolveLookupPair(string $pairKey, mixed $resolvedValue): void
    {
        $job = $this->currentJob();
        $actor = $this->actor();

        $affected = app(ValidationAndDeduplicationEngine::class)->applyBulkLookupOverride(
            $job,
            $pairKey,
            $resolvedValue,
            $actor
        );

        $this->lookupInputSelections[$pairKey] = (string) (is_scalar($resolvedValue) ? $resolvedValue : json_encode($resolvedValue));
        $this->alertMessage('success', 'Lookup Diperbarui', "{$affected} baris diperbarui menggunakan resolusi ini.");
    }

    public function proceedFromLookupToPreview(): void
    {
        $job = $this->currentJob();
        $this->maxStepReached = max($this->maxStepReached, 5);
        $this->currentStep = 5;
        $this->previewFilter = 'all';
        $this->resetSelect();
        $this->resetPage($this->selectionPageName());
    }

    public function updatedPreviewFilter(): void
    {
        $this->resetSelect();
        $this->resetPage($this->selectionPageName());
    }

    public function openEditRowModal(int $stagingRowId): void
    {
        $job = $this->currentJob();
        $row = ImportStagingRow::query()
            ->where('import_job_id', $job->id)
            ->findOrFail($stagingRowId);

        $this->editingStagingRowId = $row->id;
        $adapter = $this->resolveAdapter();
        $normalized = $row->getNormalizedFields();
        $editable = [];

        foreach ($adapter->fieldSchema()->all() as $field) {
            if (! $field->isEditableInPreview || $field->sensitivity === 'secret') {
                continue;
            }
            $editable[$field->key] = $normalized[$field->key] ?? '';
        }

        $this->editRowValues = $editable;
        $this->dispatch('open-import-edit-row-modal');
    }

    public function saveEditedRow(): void
    {
        $job = $this->currentJob();
        if ($this->editingStagingRowId === null) {
            return;
        }

        $row = ImportStagingRow::query()
            ->where('import_job_id', $job->id)
            ->findOrFail($this->editingStagingRowId);

        app(ValidationAndDeduplicationEngine::class)->updateSingleStagingRow(
            $row,
            $this->editRowValues,
            $this->actor()
        );

        $this->editingStagingRowId = null;
        $this->editRowValues = [];
        $this->dispatch('close-import-edit-row-modal');
        $this->alertMessage('success', 'Baris Diperbarui', 'Nilai baris berhasil dikoreksi dan divalidasi ulang.');
    }

    public function toggleSkipRow(int $stagingRowId): void
    {
        $job = $this->currentJob();
        $row = ImportStagingRow::query()
            ->where('import_job_id', $job->id)
            ->findOrFail($stagingRowId);

        $nextSkip = ! $row->is_skipped;
        $row->mergeMeta([
            'is_skipped' => $nextSkip,
            'row_action' => $nextSkip ? 'skip' : ($row->existing_record_id ? 'update' : 'insert'),
        ]);
        $row->save();

        $engine = app(ValidationAndDeduplicationEngine::class);
        $stats = $engine->recalculateJobSummary($job);
        $job->mergeMeta(['summary_stats' => $stats]);
        $job->total_rows = $stats['total_rows'];
        $job->valid_rows = $stats['valid'];
        $job->error_rows = $stats['error'] + $stats['conflict'];
        $job->save();
    }

    public function recheckValidation(): void
    {
        $job = $this->currentJob();
        app(ValidationAndDeduplicationEngine::class)->revalidateForStrategy($job, $this->actor());
        $this->alertMessage('success', 'Validasi Selesai', 'Seluruh baris staging telah divalidasi ulang.');
    }

    public function runDryRunSimulation(): void
    {
        $job = $this->currentJob();
        $this->dryRunSummary = app(ValidationAndDeduplicationEngine::class)->runDryRunSimulation($job, $this->actor());
        $this->alertMessage('info', 'Simulasi Dry-Run Selesai', 'Ringkasan dampak data siap ditinjau sebelum eksekusi.');
    }

    public function proceedToStrategyStep(): void
    {
        $this->currentJob();
        $this->maxStepReached = max($this->maxStepReached, 6);
        $this->currentStep = 6;
    }

    public function updatedStrategy(string $value): void
    {
        $job = $this->currentJob();
        $strategy = ImportStrategy::tryFrom($value) ?? $this->resolveAdapter()->defaultStrategy();
        $this->strategy = $strategy->value;

        $job->mergeMeta(['strategy' => $strategy->value]);
        $job->save();

        app(ValidationAndDeduplicationEngine::class)->revalidateForStrategy($job, $this->actor());
    }

    public function updatedStrictAtomic(bool $value): void
    {
        $job = $this->currentJob();
        $job->mergeMeta(['strict_atomic' => $value]);
        $job->save();
    }

    public function startExecution(): void
    {
        $job = $this->currentJob();
        $actor = $this->actor();
        $adapter = $this->resolveAdapter();

        $strategy = ImportStrategy::tryFrom($this->strategy) ?? $adapter->defaultStrategy();
        $job->mergeMeta([
            'strategy' => $strategy->value,
            'strict_atomic' => $this->strictAtomic,
        ]);
        $job->save();

        $this->maxStepReached = max($this->maxStepReached, 7);
        $this->currentStep = 7;

        $total = max(1, (int) ($job->summary_stats['total_rows'] ?? $job->total_rows));

        $token = $this->startJob(
            ExecuteGenericImportJob::class,
            [$job->id, $actor->id],
            [
                'title' => 'Eksekusi Impor '.$adapter->entityLabel(),
                'message' => 'Menyimpan data tervalidasi ke database...',
                'total' => $total,
                'user_id' => $actor->id,
            ]
        );

        $job->mergeMeta(['queue_token' => $token]);
        $job->save();

        $this->pollExecutionProgress();
    }

    public function pollExecutionProgress(): void
    {
        if ($this->importJobId === null) {
            return;
        }

        $this->pollJobProgress(true);
        $job = $this->currentJob();
        $status = $job->statusEnum();

        if ($status->isTerminal()) {
            $this->executionSummary = $job->summary_stats;
            $this->maxStepReached = max($this->maxStepReached, 8);
            $this->currentStep = 8;
            $this->dispatch('reloadTable');
        }
    }

    public function reprocessFailedRows(): void
    {
        $job = $this->currentJob();
        $actor = $this->actor();

        $newJob = app(ImportReportExportService::class)->createReprocessJobFromFailedRows($job, $actor);
        $this->loadExistingJob($newJob->id);
        $this->currentStep = 5;
        $this->maxStepReached = 6;
        $this->alertMessage('info', 'Siap Diproses Ulang', 'Sesi baru telah dibuat berisi baris gagal yang dapat Anda perbaiki.');
    }

    public function downloadErrorReportFromWizard(): ?BinaryFileResponse
    {
        $job = $this->currentJob();
        $relPath = $job->error_report_path;

        if (! is_string($relPath) || $relPath === '' || ! Storage::disk('private')->exists($relPath)) {
            $relPath = app(ImportReportExportService::class)->generateErrorReport($job);
        }

        $abs = Storage::disk('private')->path($relPath);

        return response()->download($abs, "laporan-impor-{$job->adapter_key}-{$job->id}.xlsx");
    }

    public function search(): Builder
    {
        if ($this->importJobId === null || ! $this->isImportExportEnabled()) {
            return ImportStagingRow::query()->whereRaw('1 = 0');
        }

        $job = ImportJob::find($this->importJobId);
        if ($job === null) {
            return ImportStagingRow::query()->whereRaw('1 = 0');
        }

        $actor = Auth::user();
        if (! $actor instanceof User || Gate::forUser($actor)->denies('view', $job)) {
            return ImportStagingRow::query()->whereRaw('1 = 0');
        }

        $engine = app(ValidationAndDeduplicationEngine::class);

        $query = ImportStagingRow::query()
            ->where('import_job_id', $job->id)
            ->orderBy('row_number');

        if ($this->previewFilter !== 'all') {
            match ($this->previewFilter) {
                'valid' => $query->where('validation_status', StagingRowStatus::Valid->value)
                    ->tap(fn (Builder $q) => $engine->applyMetaFilter($q, 'is_skipped', false)),
                'warning' => $query->where('validation_status', StagingRowStatus::Warning->value),
                'error' => $query->whereIn('validation_status', [StagingRowStatus::Error->value, StagingRowStatus::Conflict->value]),
                'duplicate' => $query->whereIn('validation_status', [StagingRowStatus::DuplicateFile->value, StagingRowStatus::DuplicateDb->value]),
                'lookup_issue' => $query->where('has_lookup_issue', true),
                'skipped' => $engine->applyMetaFilter($query, 'is_skipped', true),
                'insert' => $engine->applyMetaFilter($query, 'row_action', 'insert'),
                'update' => $engine->applyMetaFilter($query, 'row_action', 'update'),
                default => null,
            };
        }

        $term = trim((string) ($this->textSearch ?? ''));
        if ($term !== '') {
            $driver = DB::connection()->getDriverName();
            $op = $driver === 'pgsql' ? 'ILIKE' : 'LIKE';
            $like = '%'.$term.'%';
            $query->where(function (Builder $sub) use ($driver, $op, $like): void {
                if ($driver === 'pgsql') {
                    $sub->whereRaw("CAST(raw_data AS TEXT) {$op} ?", [$like])
                        ->orWhereRaw("CAST(normalized_data AS TEXT) {$op} ?", [$like])
                        ->orWhereRaw("CAST(errors AS TEXT) {$op} ?", [$like]);
                } else {
                    $sub->where('raw_data', $op, $like)
                        ->orWhere('normalized_data', $op, $like)
                        ->orWhere('errors', $op, $like);
                }
            });
        }

        return $query;
    }

    public function render(): View
    {
        $emptyPaginator = new LengthAwarePaginator([], 0, (int) $this->perPage, 1);

        if (! $this->isImportExportEnabled()) {
            $this->isOpen = false;

            return view('livewire.extensions.import.universal-import-wizard', [
                'adapterMeta' => [
                    'key' => $this->adapter,
                    'label' => 'Data',
                    'description' => '',
                    'icon' => 'ni-upload-cloud',
                    'accent' => 'primary',
                    'uses_lookup' => false,
                ],
                'job' => null,
                'files' => collect(),
                'targetFields' => [],
                'savedProfiles' => collect(),
                'lookupIssues' => [],
                'lookupOptions' => [],
                'previewRows' => $emptyPaginator,
                'summaryStats' => [],
                'supportedStrategies' => [],
            ]);
        }

        $adapter = $this->resolveAdapter();

        if (! $this->isOpen) {
            return view('livewire.extensions.import.universal-import-wizard', [
                'adapterMeta' => $this->adapterMeta($adapter),
                'job' => null,
                'files' => collect(),
                'targetFields' => $adapter->fieldSchema()->all(),
                'savedProfiles' => collect(),
                'lookupIssues' => [],
                'lookupOptions' => [],
                'previewRows' => $emptyPaginator,
                'summaryStats' => [],
                'supportedStrategies' => $adapter->supportedStrategies(),
            ]);
        }

        $job = $this->importJobId !== null ? $this->currentJob() : null;
        $files = $job !== null ? $job->files()->orderBy('id')->get() : collect();
        $savedProfiles = $job !== null
            ? app(MappingProfileService::class)->listProfilesForActor(
                $this->adapter,
                $this->actor(),
                $job->scope_key,
                $adapter->fieldSchema()->fingerprint()
            )
            : collect();

        $lookupIssues = $job !== null && $this->currentStep === 4 ? $this->collectUnresolvedLookups($job) : [];
        $lookupOptions = $job !== null && $this->currentStep === 4 && $adapter->usesLookupReconciliation()
            ? $adapter->lookupReconciler()->lookupOptions($job->scope_key)
            : [];

        $previewRows = $job !== null && $this->currentStep === 5
            ? $this->search()->paginate((int) $this->perPage, ['*'], $this->selectionPageName())
            : $emptyPaginator;

        $summaryStats = $job !== null ? $job->summary_stats : [];

        return view('livewire.extensions.import.universal-import-wizard', [
            'adapterMeta' => $this->adapterMeta($adapter),
            'job' => $job,
            'files' => $files,
            'targetFields' => $adapter->fieldSchema()->all(),
            'savedProfiles' => $savedProfiles,
            'lookupIssues' => $lookupIssues,
            'lookupOptions' => $lookupOptions,
            'previewRows' => $previewRows,
            'summaryStats' => $summaryStats,
            'supportedStrategies' => $adapter->supportedStrategies(),
        ]);
    }

    private function actor(): User
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            abort(403, 'Autentikasi diperlukan.');
        }

        return $user;
    }

    private function isImportExportEnabled(?User $user = null): bool
    {
        if (! (bool) config('platform.extensions.import_export.enabled', true)) {
            return false;
        }

        if (! app(ImportExportExtension::class)->isEnabled()) {
            return false;
        }

        $resolvedUser = $user ?? Auth::user();

        return app(FeatureFlagService::class)->isEnabled(
            'module.import_export',
            $resolvedUser instanceof User ? $resolvedUser : null
        );
    }

    private function ensureImportExportEnabled(?User $user = null): void
    {
        if (! $this->isImportExportEnabled($user)) {
            $this->isOpen = false;
            abort(403, 'Modul Import & Export sedang dinonaktifkan.');
        }
    }

    private function resolveAdapter(): AbstractImportAdapter
    {
        $this->ensureImportExportEnabled();

        return app(ImportAdapterRegistry::class)->resolve($this->adapter);
    }

    private function currentJob(): ImportJob
    {
        $this->ensureImportExportEnabled();

        if ($this->importJobId === null) {
            abort(404, 'Sesi import belum dimulai.');
        }

        $job = ImportJob::with('files')->findOrFail($this->importJobId);
        Gate::forUser($this->actor())->authorize('update', $job);

        return $job;
    }

    private function activeFile(ImportJob $job): ?ImportFile
    {
        if ($this->activeFileId !== null) {
            $found = $job->files()->where('id', $this->activeFileId)->first();
            if ($found !== null) {
                return $found;
            }
        }

        $first = $job->files()->orderBy('id')->first();
        $this->activeFileId = $first?->id;

        return $first;
    }

    private function createDraftJob(User $actor, AbstractImportAdapter $adapter): ImportJob
    {
        $job = ImportJob::create([
            'job_uuid' => (string) Str::uuid(),
            'adapter_key' => $this->adapter,
            'status' => ImportJobStatus::Draft->value,
            'lookup_overrides' => [
                '_meta' => [
                    'strategy' => $adapter->defaultStrategy()->value,
                    'strict_atomic' => false,
                    'is_dry_run' => false,
                    'schema_fingerprint' => $adapter->fieldSchema()->fingerprint(),
                    'scope_key' => $adapter->resolveScopeKey($actor),
                    'summary_stats' => [],
                    'options' => [
                        'ignore_hidden_rows' => (bool) $this->skipHiddenRows,
                    ],
                ],
            ],
            'total_rows' => 0,
            'valid_rows' => 0,
            'error_rows' => 0,
            'processed_rows' => 0,
            'created_by' => $actor->id,
        ]);

        $this->importJobId = $job->id;

        return $job;
    }

    private function loadActiveFileInspection(ImportFile $file): void
    {
        $this->sheetList = $file->sheets_metadata;
        $this->headerRowNumber = max(1, (int) $file->header_row);
        $this->refreshHeaderDetectionForActiveFile($this->headerRowNumber);
    }

    private function refreshHeaderDetectionForActiveFile(?int $forcedHeaderRow = null): void
    {
        $job = $this->currentJob();
        $file = $this->activeFile($job);
        if ($file === null) {
            return;
        }

        $adapter = $this->resolveAdapter();
        $reader = app(StreamingSpreadsheetReader::class);
        $top = $reader->readTopRows($file->absolutePath(), $file->extension, $file->sheet_name, 35);

        $rows = $top['rows'];
        $this->rawPreviewColumns = $top['columns'];

        $preview = [];
        foreach (array_slice($rows, 0, 12, true) as $rowNum => $cells) {
            $preview[] = [
                'row_number' => $rowNum,
                'cells' => $cells,
            ];
        }
        $this->rawPreviewRows = $preview;

        $headerEngine = app(HeaderDetectionEngine::class);
        $detection = $headerEngine->detect($rows, $adapter->fieldSchema());

        $chosenRow = $forcedHeaderRow ?? (int) $detection['header_row'];
        $this->headerRowNumber = max(1, $chosenRow);
        $this->headerConfidence = (int) $detection['confidence'];
        $this->headerRequiresConfirmation = (bool) $detection['requires_confirmation'];
        $this->headerCandidates = $detection['candidates'];
        $this->duplicateHeaders = $detection['duplicate_headers'];

        $extractedHeaders = $headerEngine->extractHeadersForRow($rows[$this->headerRowNumber] ?? []);
        $resolvedHeaders = $extractedHeaders['headers'];
        $this->duplicateHeaders = $extractedHeaders['duplicates'];

        $file->header_row = $this->headerRowNumber;
        $file->mergeMeta([
            'header_confidence' => $this->headerConfidence,
            'headers_map' => $resolvedHeaders,
            'hidden_columns' => $top['hidden_columns'],
            'formula_columns' => $top['formula_columns'],
            'formula_error_columns' => $top['formula_error_columns'],
        ]);
        $file->save();
    }

    private function buildSmartColumnMappings(
        ImportJob $job,
        ImportFile $file,
        ?ImportMappingProfileVersion $profileVersion = null
    ): void {
        $adapter = $this->resolveAdapter();
        $schema = $adapter->fieldSchema();
        $reader = app(StreamingSpreadsheetReader::class);
        $top = $reader->readTopRows($file->absolutePath(), $file->extension, $file->sheet_name, 220);

        $extractedHeaders = app(HeaderDetectionEngine::class)->extractHeadersForRow($top['rows'][$this->headerRowNumber] ?? []);
        $headers = $extractedHeaders['headers'];
        $profiles = app(DataProfilingService::class)->profileColumns(
            headers: $headers,
            rows: $top['rows'],
            headerRow: $this->headerRowNumber,
            hiddenColumns: $top['hidden_columns'],
            formulaColumns: $top['formula_columns'],
            formulaErrorColumns: $top['formula_error_columns']
        );

        $normalizedHeaders = array_values(array_map(static fn ($p): string => $p->normalizedHeader, $profiles));

        $this->autoDetectedProfileName = null;
        $this->autoDetectedProfileOverlap = 0;

        if ($profileVersion === null) {
            $best = app(MappingProfileService::class)->findBestMatchingProfile(
                $this->adapter,
                $normalizedHeaders,
                $this->actor(),
                $job->scope_key,
                $schema->fingerprint()
            );

            if ($best !== null) {
                $profileVersion = $best['version'];
                $this->selectedProfileId = $best['profile_id'];
                $this->autoDetectedProfileName = $best['name'];
                $this->autoDetectedProfileOverlap = $best['overlap_pct'];
            }
        }

        $suggestions = app(IntelligentMappingEngine::class)->suggestMappings($profiles, $schema, $profileVersion);

        $mapped = [];
        foreach ($suggestions as $colLetter => $suggestion) {
            $arr = $suggestion->toArray();
            $arr['transform_options'] = $arr['transform_options'] ?? [];
            $mapped[$colLetter] = $arr;
        }

        $this->mappings = $mapped;

        $profileSerial = [];
        foreach ($profiles as $colLetter => $p) {
            $profileSerial[$colLetter] = $p->toArray();
        }
        $file->mergeMeta(['column_profiles' => $profileSerial]);
        $file->save();
    }

    private function advanceAfterStaging(ImportJob $job): void
    {
        $adapter = $this->resolveAdapter();
        $stats = $job->summary_stats;
        $hasLookupIssues = ((int) ($stats['lookup_issues'] ?? 0)) > 0;

        if ($adapter->usesLookupReconciliation() && $hasLookupIssues) {
            $this->maxStepReached = max($this->maxStepReached, 4);
            $this->currentStep = 4;

            return;
        }

        $this->maxStepReached = max($this->maxStepReached, 5);
        $this->currentStep = 5;
        $this->previewFilter = 'all';
        $this->resetSelect();
        $this->resetPage($this->selectionPageName());
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function collectUnresolvedLookups(ImportJob $job): array
    {
        $groups = [];
        ImportStagingRow::query()
            ->where('import_job_id', $job->id)
            ->where('has_lookup_issue', true)
            ->orderBy('row_number')
            ->limit(200)
            ->get()
            ->each(function (ImportStagingRow $row) use (&$groups): void {
                $pairKey = (string) ($row->lookup_pair_key ?? 'lookup_'.$row->id);
                if (! isset($groups[$pairKey])) {
                    $groups[$pairKey] = [
                        'pair_key' => $pairKey,
                        'count' => 0,
                        'sample_raw' => $row->raw_data,
                        'errors' => $row->errors,
                    ];
                }
                $groups[$pairKey]['count']++;
            });

        return array_values($groups);
    }

    private function resetWizardState(AbstractImportAdapter $adapter): void
    {
        $this->importJobId = null;
        $this->activeFileId = null;
        $this->editingStagingRowId = null;
        $this->currentStep = 1;
        $this->maxStepReached = 1;
        $this->strategy = $adapter->defaultStrategy()->value;
        $this->strictAtomic = false;
        $this->skipHiddenRows = true;
        $this->isStagingRunning = false;
        $this->previewFilter = 'all';
        $this->uploadedFiles = [];
        $this->sheetList = [];
        $this->headerRowNumber = 1;
        $this->headerConfidence = 0;
        $this->headerRequiresConfirmation = false;
        $this->headerCandidates = [];
        $this->duplicateHeaders = [];
        $this->rawPreviewColumns = [];
        $this->rawPreviewRows = [];
        $this->mappings = [];
        $this->selectedProfileId = null;
        $this->autoDetectedProfileName = null;
        $this->autoDetectedProfileOverlap = 0;
        $this->lookupInputSelections = [];
        $this->editRowValues = [];
        $this->dryRunSummary = [];
        $this->executionSummary = [];
        $this->jobToken = null;
        $this->jobProgress = null;
        $this->resetSelect();
    }

    /**
     * @return array<string, mixed>
     */
    private function adapterMeta(AbstractImportAdapter $adapter): array
    {
        return [
            'key' => $adapter->entityKey(),
            'label' => $adapter->entityLabel(),
            'description' => $adapter->entityDescription(),
            'icon' => $adapter->icon(),
            'accent' => $adapter->accent(),
            'uses_lookup' => $adapter->usesLookupReconciliation(),
        ];
    }
}
