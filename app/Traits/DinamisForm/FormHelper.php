<?php

namespace App\Traits\DinamisForm;

use App\Extensions\DynamicForms\FieldTypes\CoreFieldCatalog;
use App\Models\DinamisForm\Form;
use App\Models\DinamisForm\FormAnswer;
use App\Platform\Contracts\FileScannerContract;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

trait FormHelper
{
    /*
     * ===============================================================
     *  GET FORM SCHEMA
     * ===============================================================
     */
    public function schema_form(string $slug)
    {
        $form = Form::where('slug', $slug)
            ->where('is_active', true)
            ->with([
                'sections' => fn ($q) => $q->orderBy('ordering'),
                'sections.fields' => fn ($q) => $q
                    ->whereNull('parent_field_id')
                    ->orderBy('ordering')
                    ->with('childrenRecursive'),  // infinite deep nesting
            ])
            ->firstOrFail();

        return $form ?? [];
    }

    protected function getUserAutoFillMapForForm(Form $form): array
    {
        return [
            // Example: return key from payload => value from user
            // 'my-form-slug' => [
            //     'address' => 'address',
            //     'city' => 'city',
            // ],
        ][$form->slug] ?? [];
    }

    protected function applyAutoFill(Request $req, array $payload, Form $form): array
    {
        $user = $req->user();
        if (! $user) {
            return $payload;
        }

        $map = $this->getUserAutoFillMapForForm($form);
        if (! empty($map)) {
            foreach ($map as $payloadKey => $userKey) {
                if (
                    ! array_key_exists($payloadKey, $payload) ||
                    $payload[$payloadKey] === null ||
                    $payload[$payloadKey] === ''
                ) {
                    $val = data_get($user, $userKey);
                    if (! is_null($val) && $val !== '') {
                        $payload[$payloadKey] = $val;
                    }
                }
            }
        }
        // Add Auto fill for other form

        return $payload;
    }

    protected function normalizeAnswersBySchema(array $payload, Form $form): array
    {
        $normalized = [];

        foreach ($form->sections as $section) {
            $sectionKey = $section->slug ?? Str::snake((string) $section->title);
            $sectionFields = $section->fields->all();  // convert collection ke array

            if ($section->is_repeatable) {
                $sectionPayload = $payload[$sectionKey] ?? null;

                if (is_array($sectionPayload)) {
                    $normalized[$sectionKey] = collect($sectionPayload)
                        ->map(fn ($entry) => $this->normalizeFieldsRecursive($sectionFields, is_array($entry) ? $entry : []))
                        ->values()
                        ->all();
                } else {
                    $normalized[$sectionKey] = [
                        $this->normalizeFieldsRecursive($sectionFields, []),
                    ];
                }
            } else {
                $sectionPayload = $payload[$sectionKey] ?? null;

                if (! is_array($sectionPayload)) {
                    $rootPayload = [];

                    foreach ($sectionFields as $f) {
                        $fieldKey = $f->field_key ?? $f->key ?? null;
                        if ($fieldKey) {
                            $rootPayload[$fieldKey] = $payload[$fieldKey] ?? null;
                        }
                    }

                    $sectionPayload = $rootPayload;
                }

                $normalized[$sectionKey] = $this->normalizeFieldsRecursive($sectionFields, $sectionPayload);
            }
        }

        return $normalized;
    }

    protected function normalizeFieldsRecursive(array $fields, array $data): array
    {
        $normalized = [];

        foreach ($fields as $field) {
            $key = $field->field_key;
            $valueExists = array_key_exists($key, $data);

            // Field JSON / Repeater / nested
            if (in_array($field->input_type, ['json', 'repeater', 'nested_repeater', 'table_repeater'], true) && ! empty($field->children)) {
                $childFields = $field->children instanceof Collection
                    ? $field->children->all()
                    : (array) $field->children;

                $isRepeatable = $field->is_repeatable ?? false;
                $value = $data[$key] ?? null;

                if ($isRepeatable) {
                    if (is_array($value)) {
                        $normalized[$key] = collect($value)
                            ->map(fn ($row) => $this->normalizeFieldsRecursive($childFields, is_array($row) ? $row : []))
                            ->values()
                            ->all();
                    } else {
                        $minRows = $field->min_rows ?? 0;
                        $normalized[$key] = [];
                        for ($i = 0; $i < $minRows; $i++) {
                            $normalized[$key][] = $this->normalizeFieldsRecursive($childFields, []);
                        }
                    }
                } else {
                    $normalized[$key] = $this->normalizeFieldsRecursive($childFields, is_array($value) ? $value : []);
                }

                continue;
            }
            $normalized[$key] = $data[$key] ?? $field->default_value ?? null;
        }

        return $normalized;
    }

    protected function buildDynamicRules(
        Form $form,
        array $payload,
        Request $req,
        bool $isUpdate = false
    ): array {
        $rules = [];
        $photoFields = [];

        $ignoreId = null;
        if (isset($this->data->id)) {
            $ignoreId = $this->data->id;
        } elseif (isset($this->ids)) {
            $ignoreId = $this->ids;
        } else {
            $ignoreId = $req->route('answerId') ?? $req->route('answer') ?? $req->route('id');
        }

        /*
         * =====================================================
         * Cache schema (per request)
         * =====================================================
         */
        static $schemaCache = [];
        $cacheKey = $form->id;

        if (! isset($schemaCache[$cacheKey])) {
            $schemaCache[$cacheKey] = $form->sections->map(function ($section) {
                return [
                    'key' => $section->slug ?? Str::snake((string) $section->title),
                    'is_repeatable' => (bool) $section->is_repeatable,
                    'fields' => $section->fields,
                ];
            })->all();
        }

        $sections = $schemaCache[$cacheKey];

        /*
         * =====================================================
         * Recursive collector
         * =====================================================
         */
        $collectRules = function (
            $fields,
            array $payloadSubset,
            ?string $prefix
        ) use (&$collectRules, &$rules, &$photoFields, $isUpdate, $req, $ignoreId) {
            foreach ($fields as $field) {
                $key = $field->field_key;
                $attr = $prefix ? "{$prefix}.{$key}" : $key;

                $tipe = $field->input_type ?? 'text';
                $isJson = in_array($tipe, ['json', 'repeater', 'nested_repeater', 'table_repeater'], true);
                $isFile = CoreFieldCatalog::isFileType((string) $tipe);

                $value = $payloadSubset[$key] ?? null;
                $hasChildren = ! empty($field->children);

                /*
                 * =========================================
                 * DAFTARKAN PHOTO FIELD (INI YANG HILANG)
                 * =========================================
                 */
                if ($isFile) {
                    $photoFields[] = $attr;
                }

                /*
                 * =========================================
                 * JSON / repeatable
                 * =========================================
                 */
                if ($isJson && $hasChildren) {
                    $rules[$attr] = 'nullable|array';

                    if (is_array($value)) {
                        foreach ($value as $i => $row) {
                            if (is_array($row)) {
                                $collectRules(
                                    $field->children,
                                    $row,
                                    "{$attr}.{$i}"
                                );
                            }
                        }
                    }

                    continue;
                }

                /*
                 * =========================================
                 * Primitive rules
                 * =========================================
                 */
                if (! empty($field->rules)) {
                    $finalRules = $this->normalizeConditionalRules(
                        $field->rules,
                        $payloadSubset,
                        $key
                    );

                    // Hapus rule 'string' agar input berupa angka murni (misal '123')
                    // tidak gagal validasi hanya karena dianggap integer oleh frontend/Livewire
                    $rulesArr = explode('|', $finalRules);
                    $rulesArr = array_filter($rulesArr, fn ($r) => trim($r) !== 'string');
                    $finalRules = implode('|', $rulesArr);

                    if (! $isUpdate) {
                        $rules[$attr] = $finalRules;
                    } else {
                        if ($isFile) {
                            $requestKey = last(explode('.', $attr));

                            if ($req->hasFile($requestKey)) {
                                $rules[$attr] = $finalRules;
                            }
                        } else {
                            // cek apakah root adalah array
                            $root = explode('.', $attr)[0];

                            $isLivewire = $this instanceof Component;

                            if (! $isLivewire && (! isset($rules[$root]) || $rules[$root] !== 'array')) {
                                $finalRules = $this->relaxRequiredRules($finalRules);
                            }

                            $rules[$attr] = $finalRules;
                        }

                        if ($ignoreId && isset($rules[$attr])) {
                            $rulesArr = explode('|', $rules[$attr]);
                            $rulesArr = array_map(function ($rule) use ($ignoreId) {
                                $rule = trim($rule);
                                if (str_starts_with($rule, 'unique:')) {
                                    $parts = explode(',', $rule);
                                    if (count($parts) >= 2) {
                                        $table = str_replace('unique:', '', $parts[0]);
                                        $column = $parts[1];

                                        $newRule = "unique:{$table},{$column},{$ignoreId},id";

                                        if (count($parts) > 2) {
                                            $extras = array_slice($parts, 2);
                                            $newRule .= ','.implode(',', $extras);
                                        } else {
                                            if (Schema::hasColumn($table, 'deleted_at')) {
                                                $newRule .= ',deleted_at,NULL';
                                            }
                                        }

                                        return $newRule;
                                    }
                                }

                                return $rule;
                            }, $rulesArr);
                            $rules[$attr] = implode('|', $rulesArr);
                        }
                    }
                }

                /*
                 * =========================================
                 * Children non-json
                 * =========================================
                 */
                if ($hasChildren && ! $isJson && is_array($value)) {
                    $collectRules($field->children, $value, $attr);
                }
            }
        };

        /*
         * =====================================================
         * Loop sections
         * =====================================================
         */
        foreach ($sections as $section) {
            $sectionKey = $section['key'];
            $sectionPayload = $payload[$sectionKey] ?? [];

            if ($section['is_repeatable']) {
                $rules[$sectionKey] = 'nullable|array';

                if (is_array($sectionPayload)) {
                    foreach ($sectionPayload as $i => $row) {
                        if (is_array($row)) {
                            $collectRules(
                                $section['fields'],
                                $row,
                                "{$sectionKey}.{$i}"
                            );
                        }
                    }
                }
            } else {
                $collectRules(
                    $section['fields'],
                    is_array($sectionPayload) ? $sectionPayload : [],
                    $sectionKey
                );
            }
        }

        return [$rules, $photoFields];
    }

    protected function normalizeConditionalRules(
        string $rules,
        array $payloadSubset,
        string $currentFieldKey = ''
    ): string {
        $conditionalRequiredRules = [
            'required_with',
            'required_without',
            'required_with_all',
            'required_without_all',
            'required_if',
            'required_unless',
            'required_with_siblings',
        ];
        $rulesArr = explode('|', $rules);

        foreach ($rulesArr as $i => $rule) {
            foreach ($conditionalRequiredRules as $prefix) {
                if (! str_starts_with($rule, $prefix.':') && $rule !== $prefix) {
                    continue;
                }

                $params = [];
                if (str_contains($rule, ':')) {
                    $paramStr = explode(':', $rule, 2)[1] ?? '';
                    $params = explode(',', $paramStr);
                }

                if ($this->shouldActivateRequired($prefix, $params, $payloadSubset, $currentFieldKey)) {
                    // Activate requirement: change to 'required', remove 'nullable'
                    $rulesArr[$i] = 'required';
                    $rulesArr = array_filter($rulesArr, fn ($r) => $r !== 'nullable');
                } else {
                    // Do not activate requirement: remove this conditional rule completely
                    unset($rulesArr[$i]);
                }

                break;  // processed this rule
            }
        }

        return implode('|', array_values($rulesArr));
    }

    protected function relaxRequiredRules(string $rules): string
    {
        $parts = explode('|', $rules);

        $parts = array_map(function ($rule) {
            // required
            if ($rule === 'required') {
                return 'nullable';
            }

            // required_if, required_with, dll
            if (str_starts_with($rule, 'required')) {
                return 'nullable';
            }

            return $rule;
        }, $parts);

        // pastikan nullable hanya 1
        $parts = array_unique($parts);

        return implode('|', $parts);
    }

    protected function shouldActivateRequired(
        string $type,
        array $params,
        array $payload,
        string $currentFieldKey = ''
    ): bool {
        return match ($type) {
            // required_with_siblings
            'required_with_siblings' => collect($payload)->except([$currentFieldKey])->contains(fn ($val) => ! empty($val) && $val !== []),

            // required_with:a,b
            'required_with' => collect($params)->contains(fn ($p) => ! empty(data_get($payload, $p))),

            // required_with_all:a,b
            'required_with_all' => collect($params)->every(fn ($p) => ! empty(data_get($payload, $p))),

            // required_without:a,b
            'required_without' => collect($params)->contains(fn ($p) => empty(data_get($payload, $p))),

            // required_without_all:a,b
            'required_without_all' => collect($params)->every(fn ($p) => empty(data_get($payload, $p))),

            // required_if:field,value
            'required_if' => (
                count($params) >= 2 &&
                (string) data_get($payload, $params[0]) === (string) $params[1]
            ),

            // required_unless:field,value
            'required_unless' => (
                count($params) >= 2 &&
                (string) data_get($payload, $params[0]) !== (string) $params[1]
            ),

            default => false,
        };
    }

    protected function extractConditionalRule(string $rules): ?array
    {
        foreach ([
            'required_with',
            'required_without',
            'required_if',
            'required_unless',
        ] as $type) {
            if (preg_match("/{$type}:([^|]+)/", $rules, $m)) {
                return [
                    'type' => $type,
                    'params' => array_map('trim', explode(',', $m[1])),
                ];
            }
        }

        return null;
    }

    protected function applyPrettyConditionalMessages(array $errors, Form $form): array
    {
        $result = [];

        /*
         * ======================================
         * Build field schema map (1x)
         * ======================================
         */
        $fieldMap = [];
        foreach ($form->sections as $section) {
            foreach ($section->fields as $field) {
                $fieldMap[(string) $field->field_key] = $field;
            }
        }

        /*
         * ======================================
         * Local caches
         * ======================================
         */
        $labelCache = [];
        $selectOptionCache = [];

        /*
         * ======================================
         * Helper: format pilihan select
         * ======================================
         */
        $formatOptions = static function (array $labels, int $limit = 3): string {
            $labels = array_values(array_unique(array_filter($labels)));
            $total = count($labels);

            if ($total <= $limit) {
                return implode(', ', $labels);
            }

            return implode(', ', array_slice($labels, 0, $limit))
                .', dan '.($total - $limit).' lainnya';
        };

        foreach ($errors as $field => $messages) {
            $messages = (array) $messages;
            if (! $messages) {
                continue;
            }

            /*
             * ======================================
             * Parse field path
             * ======================================
             */
            $parts = explode('.', $field);
            $lastPart = end($parts);

            /*
             * ======================================
             * Build LABEL (cached, aman)
             * ======================================
             */
            if (! isset($labelCache[$field])) {
                $labelParts = [];

                foreach ($parts as $i => $part) {
                    if (is_numeric($part)) {
                        if ($i > 0 && ! is_numeric($parts[$i - 1])) {
                            $labelParts[] = '['.((int) $part + 1).']';
                        }

                        continue;
                    }

                    if ($labelParts) {
                        $labelParts[] = '-';
                    }

                    $labelParts[] = Str::headline(str_replace('_', ' ', $part));
                }

                $labelCache[$field] = implode(' ', $labelParts);
            }

            $label = $labelCache[$field];

            /*
             * =====================================================
             * CONDITIONAL REQUIRED OVERRIDE (CORE FIX)
             * =====================================================
             */
            if (isset($fieldMap[$lastPart])) {
                $schemaField = $fieldMap[$lastPart];

                if (! empty($schemaField->rules)) {
                    $conditional = $this->extractConditionalRule($schemaField->rules);

                    if ($conditional) {
                        $targets = [];

                        foreach ($conditional['params'] as $param) {
                            if (isset($fieldMap[$param])) {
                                $targets[] = Str::headline(
                                    str_replace('_', ' ', $fieldMap[$param]->input_name ?? $param)
                                );
                            } else {
                                $targets[] = Str::headline(str_replace('_', ' ', $param));
                            }
                        }

                        $targetText = implode(', ', $targets);

                        $result[$field] = match ($conditional['type']) {
                            'required_with' => ["{$label} wajib diisi ketika {$targetText} diisi."],

                            'required_without' => ["{$label} wajib diisi ketika {$targetText} tidak diisi."],

                            'required_if' => ["{$label} wajib diisi sesuai kondisi {$targetText}."],

                            'required_unless' => ["{$label} wajib diisi kecuali {$targetText}."],

                            default => ["{$label} wajib diisi."],
                        };

                        continue;  // ⛔ hentikan processing field ini
                    }
                }
            }

            /*
             * ======================================
             * Extract TAIL pesan Laravel
             * ======================================
             */
            $tails = [];

            foreach ($messages as $msg) {
                $clean = $msg;

                $pos = mb_stripos($clean, str_replace('_', ' ', $lastPart));
                if ($pos !== false) {
                    $clean = trim(mb_substr($clean, $pos + mb_strlen($lastPart)));
                }

                $clean = ltrim($clean, '. ');
                $clean = rtrim($clean, '.');

                if ($clean !== '') {
                    $tails[] = $clean;
                }
            }

            $tails = array_values(array_unique($tails));
            if (! $tails) {
                continue;
            }

            /*
             * ======================================
             * Select / Multi-select override
             * ======================================
             */
            if (isset($fieldMap[$lastPart])) {
                $schemaField = $fieldMap[$lastPart];

                if (in_array((string) $schemaField->input_type, ['select', 'multi-select'], true)) {
                    if (! isset($selectOptionCache[$lastPart])) {
                        $raw = $schemaField->options;

                        $options = is_array($raw)
                            ? $raw
                            : (is_string($raw) ? json_decode($raw, true) : []);

                        $labels = [];
                        foreach ((array) $options as $o) {
                            if (isset($o['label'])) {
                                $labels[] = $o['label'];
                            } elseif (isset($o['value'])) {
                                $labels[] = $o['value'];
                            }
                        }

                        $selectOptionCache[$lastPart] = $labels;
                    }

                    if ($selectOptionCache[$lastPart]) {
                        $result[$field] = [
                            "{$label} harus salah satu dari: "
                                .$formatOptions($selectOptionCache[$lastPart]).'.',
                        ];

                        continue;
                    }
                }
            }

            /*
             * ======================================
             * Default fallback message
             * ======================================
             */
            $joinedTail = count($tails) === 1
                ? $tails[0]
                : implode(' dan ', $tails);

            $result[$field] = [
                "{$label} {$joinedTail}.",
            ];
        }

        return $result;
    }

    protected function processUpload(
        Request $req,
        FormAnswer $answer,
        array $answers,
        array $photoFields,
        bool $isUpdate = false
    ): array {
        foreach ($photoFields as $path) {
            // Ambil request key (field HTML)
            $segments = explode('.', $path);
            $requestKey = end($segments);

            // CREATE & UPDATE → cek via requestKey
            if (! $req->hasFile($requestKey)) {
                continue;
            }

            $files = $req->file($requestKey);
            $files = is_array($files) ? $files : [$files];

            // UPDATE → hapus media lama (field ini saja)
            if ($isUpdate) {
                $answer
                    ->getMedia('form_uploads')
                    ->where('custom_properties.field', $path)
                    ->each(fn ($m) => $m->delete());
            }

            $urls = [];

            foreach ($files as $file) {
                if (! $file instanceof UploadedFile) {
                    continue;
                }

                $realPath = $file->getRealPath();
                if (! $realPath || ! is_file($realPath)) {
                    throw ValidationException::withMessages([
                        $path => 'Berkas unggahan tidak valid atau tidak dapat dibaca.',
                    ]);
                }

                // Scan every uploaded file (including non-raster documents) via FileScannerContract
                $scanResult = app(FileScannerContract::class)->scan($realPath);
                if (! ($scanResult['clean'] ?? false)) {
                    $reason = (string) ($scanResult['metadata']['reason'] ?? 'Berkas ditolak oleh pemindai keamanan.');
                    throw ValidationException::withMessages([
                        $path => $reason,
                    ]);
                }

                // Derive extension strictly from server-detected MIME type (never trust client extension)
                $safeExt = $file->guessExtension() ?: match (strtolower((string) ($scanResult['metadata']['detected_mime'] ?? ''))) {
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp',
                    'image/gif' => 'gif',
                    'application/pdf' => 'pdf',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
                    'text/csv' => 'csv',
                    'text/plain' => 'txt',
                    default => 'bin',
                };

                $filename = Str::slug(str_replace('.', '_', $path))
                    .'_'.now()->timestamp.'_'.Str::random(6)
                    .'.'.$safeExt;

                $media = $answer
                    ->addMedia($file)
                    ->usingName($filename)
                    ->usingFileName($filename)
                    ->withCustomProperties([
                        'field' => $path,
                    ])
                    ->toMediaCollection('form_uploads');

                $urls[] = $media->getFullUrl();
            }

            // SET KE FULL PATH (JSON)
            Arr::set($answers, $path, count($urls) === 1 ? $urls[0] : $urls);
        }

        return $answers;
    }

    protected function decodeAnswers(FormAnswer $answer): array
    {
        if (is_array($answer->answers)) {
            return $answer->answers;
        }

        return json_decode($answer->answers ?? '[]', true) ?: [];
    }

    protected function cleanSpaces(string $v): string
    {
        // ganti NBSP dll jadi spasi biasa
        $v = str_replace(
            ["\u{00A0}", "\u{202F}", "\u{3000}"],
            ' ',
            (string) $v
        );
        // rapikan semua whitespace jadi single space
        $v = preg_replace('/\s+/u', ' ', $v);

        return trim((string) $v);
    }

    // END HELPER FUNCTIONS ==================================================================================
}
