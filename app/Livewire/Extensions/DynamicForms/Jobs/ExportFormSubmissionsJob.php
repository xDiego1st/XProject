<?php

declare(strict_types=1);

namespace App\Livewire\Extensions\DynamicForms\Jobs;

use App\Extensions\DynamicForms\FieldTypes\CoreFieldCatalog;
use App\Extensions\DynamicForms\Models\FormSubmission;
use App\Extensions\DynamicForms\Models\FormVersion;
use App\Models\DinamisForm\Form;
use App\Platform\Security\EncryptedFieldService;
use App\Platform\TaskQueue\TrackedJob;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExportFormSubmissionsJob extends TrackedJob
{
    /**
     * @param  array<string, mixed>  $filters
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public int $formId,
        public array $filters,
        public string $format,
        public bool $canExportSensitive,
        string $token,
        array $meta = []
    ) {
        parent::__construct($token, $meta);
    }

    public function handle(): void
    {
        $form = Form::with([
            'sections' => fn ($q) => $q->orderBy('ordering'),
            'sections.fields' => fn ($q) => $q->whereNull('parent_field_id')->orderBy('ordering')->with('childrenRecursive'),
        ])->find($this->formId);

        if (! $form) {
            $this->progressFail($this->token, 'Formulir tidak ditemukan untuk ekspor.');

            return;
        }

        $query = $this->buildQuery();
        $total = (clone $query)->count();

        $this->progressInit($this->token, max(1, $total), [
            'title' => $this->meta['title'] ?? "Ekspor Submission: {$form->name}",
            'message' => 'Menyiapkan berkas ekspor submission...',
        ]);

        if ($total === 0) {
            $this->progressDone($this->token, 'Tidak ada data submission yang sesuai dengan filter.');

            return;
        }

        $columns = $this->collectFormColumns($form);
        $ext = strtolower($this->format) === 'xlsx' ? 'xlsx' : 'csv';
        $safeSlug = Str::slug($form->slug ?: 'form', '-');
        $filename = "submissions-{$safeSlug}-".now()->format('Ymd-His').".{$ext}";
        $relativePath = "exports/forms/{$filename}";

        $diskName = config('filesystems.disks.private') !== null
            ? 'private'
            : (string) config('platform.storage.private_disk', 'local');
        $disk = Storage::disk($diskName);
        $disk->makeDirectory('exports/forms');
        $absolutePath = $disk->path($relativePath);

        $headers = array_merge(
            ['No. Referensi', 'Versi', 'Status', 'Pengisi', 'Email Pengisi', 'Tanggal'],
            array_map(static fn (array $col): string => $col['label'], $columns)
        );

        $crypto = app(EncryptedFieldService::class);
        $tickEvery = max(1, (int) ($this->meta['tick_every'] ?? 25));

        if ($ext === 'xlsx') {
            $this->writeXlsx($query, $form, $columns, $headers, $absolutePath, $crypto, $tickEvery);
        } else {
            $this->writeCsv($query, $form, $columns, $headers, $absolutePath, $crypto, $tickEvery);
        }

        $this->progressDone($this->token, "DOWNLOAD:{$absolutePath}");
    }

    /**
     * @param  array<int, array{key: string, label: string, is_sensitive: bool}>  $columns
     * @param  array<int, string>  $headers
     */
    private function writeCsv(
        Builder $query,
        Form $form,
        array $columns,
        array $headers,
        string $absolutePath,
        EncryptedFieldService $crypto,
        int $tickEvery,
    ): void {
        $handle = fopen($absolutePath, 'wb');
        if ($handle === false) {
            $this->progressFail($this->token, 'Gagal membuka berkas CSV privat untuk penulisan.');

            return;
        }

        try {
            fputcsv($handle, array_map([$this, 'sanitizeCell'], $headers), ',', '"', '\\');

            $processed = 0;
            $query->orderBy('id')->chunkById(200, function ($rows) use ($handle, $form, $columns, $crypto, &$processed, $tickEvery): void {
                $this->checkCancelled();

                foreach ($rows as $submission) {
                    $rowValues = $this->formatSubmissionRow($submission, $form, $columns, $crypto);
                    fputcsv($handle, array_map([$this, 'sanitizeCell'], $rowValues), ',', '"', '\\');

                    $processed++;
                    if ($processed % $tickEvery === 0) {
                        $this->progressTick($this->token, $tickEvery, "Mengekspor {$processed} submission...");
                    }
                }
            });
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param  array<int, array{key: string, label: string, is_sensitive: bool}>  $columns
     * @param  array<int, string>  $headers
     */
    private function writeXlsx(
        Builder $query,
        Form $form,
        array $columns,
        array $headers,
        string $absolutePath,
        EncryptedFieldService $crypto,
        int $tickEvery,
    ): void {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Submissions');

        foreach ($headers as $colIdx => $heading) {
            $cellRef = Coordinate::stringFromColumnIndex($colIdx + 1).'1';
            $sheet->setCellValue($cellRef, $this->sanitizeCell($heading));
        }

        $rowNum = 2;
        $processed = 0;

        $query->orderBy('id')->chunkById(200, function ($rows) use ($sheet, $form, $columns, $crypto, &$rowNum, &$processed, $tickEvery): void {
            $this->checkCancelled();

            foreach ($rows as $submission) {
                $rowValues = $this->formatSubmissionRow($submission, $form, $columns, $crypto);
                foreach ($rowValues as $colIdx => $val) {
                    $cellRef = Coordinate::stringFromColumnIndex($colIdx + 1).$rowNum;
                    $sheet->setCellValue($cellRef, $this->sanitizeCell($val));
                }

                $rowNum++;
                $processed++;
                if ($processed % $tickEvery === 0) {
                    $this->progressTick($this->token, $tickEvery, "Mengekspor {$processed} submission ke XLSX...");
                }
            }
        });

        $writer = new Xlsx($spreadsheet);
        $writer->save($absolutePath);
        $spreadsheet->disconnectWorksheets();
    }

    private function buildQuery(): Builder
    {
        $query = FormSubmission::query()
            ->with(['version', 'submitter:id,name,email'])
            ->where('form_id', $this->formId);

        if (! empty($this->filters['excluded_ids']) && is_array($this->filters['excluded_ids'])) {
            $query->whereNotIn('id', $this->filters['excluded_ids']);
        }

        if (! empty($this->filters['selected_ids']) && is_array($this->filters['selected_ids'])) {
            $query->whereIn('id', $this->filters['selected_ids']);
        }

        $search = trim((string) ($this->filters['textSearch'] ?? ''));
        if ($search !== '') {
            $likeOp = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $term = "%{$search}%";
            $query->where(function (Builder $q) use ($likeOp, $term): void {
                $q->where('reference_number', $likeOp, $term)
                    ->orWhereHas('submitter', function (Builder $sq) use ($likeOp, $term): void {
                        $sq->where('name', $likeOp, $term)
                            ->orWhere('email', $likeOp, $term);
                    })
                    ->orWhereHas('values', function (Builder $vq) use ($likeOp, $term): void {
                        $vq->where('value_string', $likeOp, $term);
                    });
            });
        }

        $status = (string) ($this->filters['filter_status'] ?? '');
        if ($status === 'draft') {
            $query->where('is_draft', true);
        } elseif ($status === 'submitted') {
            $query->where('is_draft', false);
        }

        if (! empty($this->filters['filter_version'])) {
            $query->where('form_version_id', (int) $this->filters['filter_version']);
        }

        if (! empty($this->filters['filter_date_from'])) {
            try {
                $query->where('created_at', '>=', Carbon::parse((string) $this->filters['filter_date_from'])->startOfDay());
            } catch (\Throwable) {
            }
        }

        if (! empty($this->filters['filter_date_to'])) {
            try {
                $query->where('created_at', '<=', Carbon::parse((string) $this->filters['filter_date_to'])->endOfDay());
            } catch (\Throwable) {
            }
        }

        return $query;
    }

    /**
     * @return array<int, array{key: string, label: string, is_sensitive: bool, children: array<int, array<string, mixed>>}>
     */
    private function collectFormColumns(Form $form): array
    {
        $columns = [];
        $seen = [];

        $appendFieldColumn = static function (array $fieldData) use (&$columns, &$seen): void {
            $inputType = (string) ($fieldData['input_type'] ?? 'text');
            if (CoreFieldCatalog::isLayoutType($inputType)) {
                return;
            }
            $key = (string) ($fieldData['field_key'] ?? '');
            if ($key === '') {
                return;
            }

            $children = is_array($fieldData['children'] ?? null) ? $fieldData['children'] : [];

            if (isset($seen[$key])) {
                $idx = $seen[$key];
                if (! empty($fieldData['is_sensitive'])) {
                    $columns[$idx]['is_sensitive'] = true;
                }
                if ($columns[$idx]['children'] === [] && $children !== []) {
                    $columns[$idx]['children'] = $children;
                }

                return;
            }

            $seen[$key] = count($columns);
            $columns[] = [
                'key' => $key,
                'label' => (string) ($fieldData['input_name'] ?? $key),
                'is_sensitive' => (bool) ($fieldData['is_sensitive'] ?? false),
                'children' => $children,
            ];
        };

        foreach ($form->sections as $section) {
            foreach ($section->fields as $field) {
                $appendFieldColumn([
                    'field_key' => $field->field_key,
                    'input_name' => $field->input_name,
                    'input_type' => $field->input_type,
                    'is_sensitive' => $field->is_sensitive,
                    'children' => $field->relationLoaded('childrenRecursive')
                        ? $this->serializeFieldChildren($field->childrenRecursive)
                        : [],
                ]);
            }
        }

        // Merge columns from historical FormVersion snapshots so submissions on older versions preserve removed/renamed fields
        $versions = FormVersion::query()
            ->where('form_id', $form->id)
            ->orderBy('version_number')
            ->get(['id', 'version_number', 'schema_snapshot']);

        foreach ($versions as $version) {
            $snapshotSections = $version->schema_snapshot['sections'] ?? [];
            if (! is_array($snapshotSections)) {
                continue;
            }

            foreach ($snapshotSections as $sec) {
                if (! is_array($sec)) {
                    continue;
                }
                foreach ((array) ($sec['fields'] ?? []) as $fld) {
                    if (is_array($fld)) {
                        $appendFieldColumn($fld);
                    }
                }
            }
        }

        return $columns;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function serializeFieldChildren(iterable $fields): array
    {
        $result = [];
        foreach ($fields as $field) {
            $result[] = [
                'field_key' => (string) $field->field_key,
                'input_type' => (string) ($field->input_type ?? 'text'),
                'is_sensitive' => (bool) $field->is_sensitive,
                'children' => $field->relationLoaded('childrenRecursive')
                    ? $this->serializeFieldChildren($field->childrenRecursive)
                    : [],
            ];
        }

        return $result;
    }

    /**
     * @param  array<int, array{key: string, label: string, is_sensitive: bool, children?: array<int, array<string, mixed>>}>  $columns
     * @return array<int, string>
     */
    private function formatSubmissionRow(
        FormSubmission $submission,
        Form $form,
        array $columns,
        EncryptedFieldService $crypto,
    ): array {
        $answers = is_array($submission->answers) ? $submission->answers : [];
        $versionNum = $submission->version?->version_number ?? '-';
        $statusLabel = $submission->is_draft ? 'Draft' : 'Submitted';
        $date = ($submission->submitted_at ?? $submission->created_at)?->format('Y-m-d H:i:s') ?? '';

        $sensitiveMap = [];
        $snapshotFieldSchemas = [];
        $snapshotSections = $submission->version?->schema_snapshot['sections'] ?? [];
        if (is_array($snapshotSections)) {
            foreach ($snapshotSections as $sec) {
                foreach ((array) ($sec['fields'] ?? []) as $fld) {
                    if (is_array($fld) && ! empty($fld['field_key'])) {
                        $fKey = (string) $fld['field_key'];
                        $snapshotFieldSchemas[$fKey] = $fld;
                        if (! empty($fld['is_sensitive'])) {
                            $sensitiveMap[$fKey] = true;
                        }
                    }
                }
            }
        }

        $row = [
            (string) $submission->reference_number,
            "v{$versionNum}",
            $statusLabel,
            (string) ($submission->submitter?->name ?? 'Tamu / Sistem'),
            (string) ($submission->submitter?->email ?? '-'),
            $date,
        ];

        $domain = 'form_'.$form->id;

        foreach ($columns as $col) {
            $key = $col['key'];
            $raw = $this->findAnswerValue($answers, $key);

            $isSensitive = $col['is_sensitive'] || isset($sensitiveMap[$key]);
            if ($raw === null || $raw === '') {
                $row[] = '';

                continue;
            }

            if (is_array($raw)) {
                if ($isSensitive && ! $this->canExportSensitive) {
                    $row[] = '[SENSITIVE]';

                    continue;
                }

                $childrenSchema = is_array($snapshotFieldSchemas[$key]['children'] ?? null)
                    ? $snapshotFieldSchemas[$key]['children']
                    : (is_array($col['children'] ?? null) ? $col['children'] : []);

                $processed = $childrenSchema !== []
                    ? $this->transformNestedSensitiveValues($raw, $childrenSchema, $crypto, $domain)
                    : $raw;

                $encoded = json_encode($processed, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $row[] = (string) $encoded;

                continue;
            }

            $str = (string) $raw;
            if ($isSensitive) {
                if ($this->canExportSensitive) {
                    $row[] = (string) ($crypto->decryptOrPlaintext($str, $domain) ?? $str);
                } else {
                    $row[] = (string) ($crypto->mask($str, $domain) ?? '********');
                }

                continue;
            }

            $row[] = $str;
        }

        return $row;
    }

    /**
     * Recursively mask or decrypt `is_sensitive` child fields inside repeater / nested arrays.
     *
     * @param  array<int|string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $fieldsSchema
     * @return array<int|string, mixed>
     */
    private function transformNestedSensitiveValues(
        array $data,
        array $fieldsSchema,
        EncryptedFieldService $crypto,
        string $domain,
    ): array {
        if ($data === [] || $fieldsSchema === []) {
            return $data;
        }

        if (array_is_list($data)) {
            return array_map(
                fn (mixed $item): mixed => is_array($item)
                    ? $this->transformNestedSensitiveValues($item, $fieldsSchema, $crypto, $domain)
                    : $item,
                $data
            );
        }

        $schemaByKey = [];
        foreach ($fieldsSchema as $schemaField) {
            if (is_array($schemaField) && ! empty($schemaField['field_key'])) {
                $schemaByKey[(string) $schemaField['field_key']] = $schemaField;
            }
        }

        foreach ($data as $key => $value) {
            $cfg = $schemaByKey[(string) $key] ?? null;

            if ($cfg !== null && ! empty($cfg['is_sensitive'])) {
                if ($value === null || $value === '' || $value === []) {
                    continue;
                }

                if ($this->canExportSensitive) {
                    $data[$key] = is_array($value)
                        ? $value
                        : (string) ($crypto->decryptOrPlaintext((string) $value, $domain) ?? $value);
                } else {
                    $data[$key] = is_array($value)
                        ? '[SENSITIVE]'
                        : (string) ($crypto->mask((string) $value, $domain) ?? '********');
                }

                continue;
            }

            if (is_array($value)) {
                $childSchema = is_array($cfg['children'] ?? null) && $cfg['children'] !== []
                    ? $cfg['children']
                    : $fieldsSchema;
                $data[$key] = $this->transformNestedSensitiveValues($value, $childSchema, $crypto, $domain);
            }
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $answers
     */
    private function findAnswerValue(array $answers, string $fieldKey): mixed
    {
        if (array_key_exists($fieldKey, $answers)) {
            return $answers[$fieldKey];
        }

        foreach ($answers as $val) {
            if (is_array($val) && ! array_is_list($val) && array_key_exists($fieldKey, $val)) {
                return $val[$fieldKey];
            }
        }

        return null;
    }

    private function sanitizeCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
