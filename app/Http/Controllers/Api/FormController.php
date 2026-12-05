<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Extensions\DynamicForms\FieldTypes\CoreFieldCatalog;
use App\Extensions\DynamicForms\Models\FormSubmission;
use App\Extensions\DynamicForms\Models\FormVersion;
use App\Extensions\DynamicForms\Services\FormSubmissionService;
use App\Extensions\DynamicForms\Services\FormValidationCompiler;
use App\Http\Controllers\Controller;
use App\Http\Resources\DinamisForm\FormAnswerSummaryResource;
use App\Http\Resources\DinamisForm\FormResource;
use App\Models\DinamisForm\Form;
use App\Models\DinamisForm\FormAnswer;
use App\Models\User;
use App\Platform\Security\EncryptedFieldService;
use App\Traits\ApiResponder;
use App\Traits\DinamisForm\FormHelper;
use App\Traits\DinamisForm\HasFormSummary;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FormController extends Controller
{
    use ApiResponder;
    use FormHelper;
    use HasFormSummary {
        summary as private traitSummary;
    }

    public function __construct(
        private readonly FormValidationCompiler $validationCompiler,
        private readonly FormSubmissionService $submissionService,
        private readonly EncryptedFieldService $encryptedFieldService,
    ) {}

    public function schema(Request $req, string $slug): JsonResponse
    {
        $this->ensureDynamicFormsEnabled();

        $form = $this->schema_form($slug);

        return $this->ok($req, new FormResource($form), 'Data berhasil diambil');
    }

    public function summary(Request $req, string $slug): JsonResponse
    {
        $this->ensureDynamicFormsEnabled();

        return $this->traitSummary($req, $slug);
    }

    public function submitAnswer(Request $req, string $slug): JsonResponse
    {
        $this->ensureDynamicFormsEnabled();

        $form = Form::with([
            'sections' => fn ($q) => $q->orderBy('ordering'),
            'sections.fields' => fn ($q) => $q->whereNull('parent_field_id')->orderBy('ordering')->with('childrenRecursive'),
            'publishedVersion',
        ])
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $user = $req->user();
        if (! $user instanceof User || ! Gate::forUser($user)->allows('create', FormSubmission::class)) {
            return $this->fail($req, 'Akses ditolak. Anda tidak berhak mengirim formulir ini.', [], 403);
        }

        $hasVersion = $form->current_published_version_id !== null
            || FormVersion::query()->where('form_id', $form->id)->exists();

        if ($hasVersion) {
            try {
                $payload = $this->applyAutoFill($req, $req->all(), $form);
                $submission = $this->submissionService->submit($form, $payload, $user, null, true);

                return $this->ok($req, [
                    'id' => $submission->id,
                    'submission_id' => $submission->id,
                    'reference_number' => $submission->reference_number,
                    'form_id' => $form->id,
                    'form_version_id' => $submission->form_version_id,
                    'is_draft' => $submission->is_draft,
                    'answers' => $this->maskSensitiveForUser(
                        $submission->answers ?? [],
                        $submission->version?->schema_snapshot ?? [],
                        $user,
                        (int) $form->id
                    ),
                    'submitted_at' => $submission->submitted_at?->toIso8601String(),
                ], 'Data berhasil disimpan');
            } catch (ValidationException $e) {
                return $this->failValidation($req, $e->errors());
            }
        }

        // Fallback for forms without published FormVersion: still enforce FormValidationCompiler
        $payload = $this->applyAutoFill($req, $req->all(), $form);

        try {
            $validated = $this->validationCompiler->compileAndValidate($form, $payload, (int) $form->id);
        } catch (ValidationException $e) {
            return $this->failValidation($req, $e->errors());
        }

        return DB::transaction(function () use ($req, $form, $user, $validated): JsonResponse {
            $photoFields = $this->extractFilePaths($form);
            foreach ($photoFields as $f) {
                if ($req->hasFile(last(explode('.', $f)))) {
                    Arr::forget($validated, $f);
                }
            }

            $answer = FormAnswer::query()->create([
                'form_id' => $form->id,
                'answers' => json_encode($validated, JSON_UNESCAPED_UNICODE),
                'created_by' => $user->id,
            ]);

            $updatedAnswers = $this->processUpload($req, $answer, $validated, $photoFields);
            $answer->update([
                'answers' => json_encode($updatedAnswers, JSON_UNESCAPED_UNICODE),
            ]);

            return $this->ok(
                $req,
                (new FormResource($form))->additional([
                    'answers' => $this->decodeAnswers($answer),
                    'compact' => true,
                    'answer_id' => $answer->id,
                    'answer_model' => $answer->load('creator'),
                    'logs' => json_decode((string) $answer->logs, true),
                ]),
                'Data berhasil disimpan'
            );
        });
    }

    public function updateAnswer(Request $req, string $slug, int $answerId): JsonResponse
    {
        $this->ensureDynamicFormsEnabled();

        $form = Form::with([
            'sections' => fn ($q) => $q->orderBy('ordering'),
            'sections.fields' => fn ($q) => $q->whereNull('parent_field_id')->orderBy('ordering')->with('childrenRecursive'),
        ])
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $user = $req->user();
        if (! $user instanceof User) {
            return $this->fail($req, 'Autentikasi diperlukan.', [], 403);
        }

        $submission = FormSubmission::query()
            ->with('version')
            ->where('form_id', $form->id)
            ->find($answerId);

        if ($submission !== null) {
            if (! Gate::forUser($user)->allows('update', $submission)) {
                return $this->fail($req, 'Akses ditolak. Anda tidak berhak mengubah data ini.', [], 403);
            }

            $existingAnswers = is_array($submission->answers) ? $submission->answers : [];
            $incoming = $this->applyAutoFill($req, $req->all(), $form);
            $merged = array_replace_recursive($existingAnswers, $incoming);

            try {
                $updated = $this->submissionService->resubmit($submission, $merged, true);

                return $this->ok($req, [
                    'id' => $updated->id,
                    'submission_id' => $updated->id,
                    'reference_number' => $updated->reference_number,
                    'form_id' => $form->id,
                    'form_version_id' => $updated->form_version_id,
                    'answers' => $this->maskSensitiveForUser(
                        $updated->answers ?? [],
                        $updated->version?->schema_snapshot ?? [],
                        $user,
                        (int) $form->id
                    ),
                    'updated_at' => $updated->updated_at?->toIso8601String(),
                ], 'Data berhasil diperbarui');
            } catch (ValidationException $e) {
                return $this->failValidation($req, $e->errors());
            }
        }

        $answer = FormAnswer::query()
            ->where('form_id', $form->id)
            ->find($answerId);

        if (! $answer) {
            return $this->fail($req, "Data dengan ID {$answerId} tidak ditemukan.", [], 404);
        }

        if (! Gate::forUser($user)->allows('update', $answer)) {
            return $this->fail($req, 'Akses ditolak. Anda tidak berhak mengubah data ini.', [], 403);
        }

        $oldAnswers = $this->decodeAnswers($answer);
        $incoming = $this->applyAutoFill($req, $req->all(), $form);
        $mergedAnswers = array_replace_recursive($oldAnswers, $incoming);

        try {
            $validated = $this->validationCompiler->compileAndValidate($form, $mergedAnswers, (int) $form->id);
        } catch (ValidationException $e) {
            return $this->failValidation($req, $e->errors());
        }

        return DB::transaction(function () use ($req, $form, $answer, $validated): JsonResponse {
            $photoFields = $this->extractFilePaths($form);
            foreach ($photoFields as $f) {
                if ($req->hasFile(last(explode('.', $f)))) {
                    Arr::forget($validated, $f);
                }
            }

            $finalAnswers = $this->processUpload($req, $answer, $validated, $photoFields, true);
            $answer->update([
                'answers' => json_encode($finalAnswers, JSON_UNESCAPED_UNICODE),
            ]);

            return $this->ok(
                $req,
                (new FormResource($form))->additional([
                    'answers' => $finalAnswers,
                    'compact' => true,
                    'answer_id' => $answer->id,
                    'answer_model' => $answer->load('creator'),
                    'logs' => json_decode((string) $answer->logs, true),
                ]),
                'Data berhasil diperbarui'
            );
        });
    }

    public function deleteAnswer(Request $req, string $slug, int $id): JsonResponse
    {
        $this->ensureDynamicFormsEnabled();

        $form = Form::with('sections.fields')
            ->where('slug', $slug)
            ->firstOrFail();

        $user = $req->user();
        if (! $user instanceof User) {
            return $this->fail($req, 'Autentikasi diperlukan.', [], 403);
        }

        $submission = FormSubmission::query()
            ->where('form_id', $form->id)
            ->find($id);

        if ($submission !== null) {
            if (! Gate::forUser($user)->allows('delete', $submission)) {
                return $this->fail($req, 'Akses ditolak. Anda tidak berhak menghapus data ini.', [], 403);
            }

            $payload = [
                'id' => $submission->id,
                'reference_number' => $submission->reference_number,
                'form_version_id' => $submission->form_version_id,
            ];

            $submission->clearMediaCollection('submission_uploads');
            $submission->clearMediaCollection('form_uploads');
            $submission->delete();

            return $this->ok($req, $payload, 'Data berhasil dihapus');
        }

        $answer = FormAnswer::query()
            ->where('form_id', $form->id)
            ->find($id);

        if (! $answer) {
            return $this->fail($req, "Data dengan ID {$id} tidak ditemukan.", [], 404);
        }

        if (! Gate::forUser($user)->allows('delete', $answer)) {
            return $this->fail($req, 'Akses ditolak. Anda tidak berhak menghapus data ini.', [], 403);
        }

        $summary = (new FormAnswerSummaryResource($answer, $form))->resolve();
        $answer->clearMediaCollection('form_uploads');
        $answer->delete();

        return $this->ok($req, $summary, 'Data berhasil dihapus');
    }

    public function showAnswer(Request $req, string $slug, int $id): JsonResponse
    {
        $this->ensureDynamicFormsEnabled();

        $form = Form::with('sections.fields')
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $user = $req->user();
        if (! $user instanceof User) {
            return $this->fail($req, 'Autentikasi diperlukan.', [], 403);
        }

        $submission = FormSubmission::query()
            ->with(['version', 'submitter:id,name,email'])
            ->where('form_id', $form->id)
            ->find($id);

        if ($submission !== null) {
            if (! Gate::forUser($user)->allows('view', $submission)) {
                return $this->fail($req, 'Akses ditolak. Anda tidak berhak melihat rincian data ini.', [], 403);
            }

            return $this->ok($req, [
                'id' => $submission->id,
                'reference_number' => $submission->reference_number,
                'form_id' => $submission->form_id,
                'form_version_id' => $submission->form_version_id,
                'version_number' => $submission->version?->version_number,
                'is_draft' => $submission->is_draft,
                'answers' => $this->maskSensitiveForUser(
                    $submission->answers ?? [],
                    $submission->version?->schema_snapshot ?? [],
                    $user,
                    (int) $form->id
                ),
                'submitted_by' => $submission->submitter ? [
                    'id' => $submission->submitter->id,
                    'name' => $submission->submitter->name,
                    'email' => $submission->submitter->email,
                ] : null,
                'submitted_at' => $submission->submitted_at?->toIso8601String(),
                'created_at' => $submission->created_at?->toIso8601String(),
                'updated_at' => $submission->updated_at?->toIso8601String(),
            ], 'Data berhasil didapatkan');
        }

        $answer = FormAnswer::query()
            ->select(['id', 'form_id', 'answers', 'logs', 'created_by', 'created_at', 'updated_at'])
            ->with(['creator:id,name', 'creator.roles:id,name'])
            ->where('form_id', $form->id)
            ->find($id);

        if (! $answer) {
            return $this->fail($req, "Data dengan ID {$id} tidak ditemukan.", [], 404);
        }

        if (! Gate::forUser($user)->allows('view', $answer)) {
            return $this->fail($req, 'Akses ditolak. Anda tidak berhak melihat rincian data ini.', [], 403);
        }

        return $this->ok(
            $req,
            new FormAnswerSummaryResource($answer, $form),
            'Data berhasil didapatkan'
        );
    }

    public function listAnswersUser(Request $req, string $slug): JsonResponse
    {
        $this->ensureDynamicFormsEnabled();

        return $this->getAnswers($req, $slug, true);
    }

    public function listAnswersAll(Request $req, string $slug): JsonResponse
    {
        $this->ensureDynamicFormsEnabled();

        return $this->getAnswers($req, $slug, false);
    }

    protected function getAnswers(Request $req, string $slug, bool $onlyMine): JsonResponse
    {
        $form = Form::with('sections.fields')
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $user = $req->user();
        $perPage = max(1, min((int) $req->get('per_page', 10), 100));

        $usesSubmissions = $form->current_published_version_id !== null
            || FormSubmission::query()->where('form_id', $form->id)->exists();

        if ($usesSubmissions) {
            $query = FormSubmission::query()
                ->with(['version:id,form_id,version_number,schema_snapshot', 'submitter:id,name,email'])
                ->where('form_id', $form->id);

            if ($onlyMine && $user instanceof User) {
                $query->where('submitted_by', $user->id);
            }

            if ($req->filled('q')) {
                $term = '%'.trim((string) $req->q).'%';
                $likeOp = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
                $query->where(function (Builder $q) use ($likeOp, $term): void {
                    $q->where('reference_number', $likeOp, $term)
                        ->orWhereHas('values', function (Builder $vq) use ($likeOp, $term): void {
                            $vq->where('value_string', $likeOp, $term);
                        });
                });
            }

            $submissions = $query->orderByDesc('id')->paginate($perPage);
            $rows = collect($submissions->items())->map(function (FormSubmission $sub) use ($user, $form): array {
                return [
                    'id' => $sub->id,
                    'reference_number' => $sub->reference_number,
                    'form_version_id' => $sub->form_version_id,
                    'version_number' => $sub->version?->version_number,
                    'is_draft' => $sub->is_draft,
                    'answers' => $this->maskSensitiveForUser(
                        $sub->answers ?? [],
                        $sub->version?->schema_snapshot ?? [],
                        $user,
                        (int) $form->id
                    ),
                    'submitted_by' => $sub->submitter ? [
                        'id' => $sub->submitter->id,
                        'name' => $sub->submitter->name,
                        'email' => $sub->submitter->email,
                    ] : null,
                    'submitted_at' => $sub->submitted_at?->toIso8601String(),
                    'created_at' => $sub->created_at?->toIso8601String(),
                ];
            })->all();

            return $this->okPaginated(
                $req,
                $submissions,
                $rows,
                $onlyMine ? 'Data form milik Anda berhasil diambil' : 'Semua data form berhasil diambil'
            );
        }

        $query = FormAnswer::with('creator')
            ->where('form_id', $form->id);

        if ($onlyMine && $user instanceof User) {
            $query->where('created_by', $user->id);
        }

        if ($req->filled('q')) {
            $search = '%'.trim((string) $req->q).'%';
            $driver = DB::connection()->getDriverName();
            if ($driver === 'pgsql') {
                $query->whereRaw('CAST(answers AS TEXT) ILIKE ?', [$search]);
            } else {
                $query->where('answers', 'like', $search);
            }
        }

        $answers = $query->orderByDesc('id')->paginate($perPage);
        $rows = collect($answers->items())
            ->values()
            ->map(static fn (FormAnswer $ans): array => (new FormAnswerSummaryResource($ans, $form))->resolve())
            ->all();

        return $this->okPaginated(
            $req,
            $answers,
            $rows,
            $onlyMine ? 'Data form milik Anda berhasil diambil' : 'Semua data form berhasil diambil'
        );
    }

    private function ensureDynamicFormsEnabled(): void
    {
        abort_unless(
            (bool) config('platform.extensions.dynamic_forms.enabled', true),
            404,
            'Ekstensi Dynamic Forms sedang dinonaktifkan.'
        );
    }

    /**
     * @return array<int, string>
     */
    private function extractFilePaths(Form $form): array
    {
        $paths = [];
        foreach ($form->sections as $section) {
            $sectionKey = $section->slug ?? Str::snake((string) $section->title);
            foreach ($section->fields as $field) {
                if (CoreFieldCatalog::isFileType((string) $field->input_type)) {
                    $paths[] = $sectionKey !== '' ? "{$sectionKey}.{$field->field_key}" : (string) $field->field_key;
                }
            }
        }

        return $paths;
    }

    /**
     * @param  array<string, mixed>  $answers
     * @param  array<string, mixed>  $snapshot
     * @return array<string, mixed>
     */
    private function maskSensitiveForUser(array $answers, array $snapshot, ?User $user, int $formId): array
    {
        $sensitiveKeys = [];
        foreach ((array) ($snapshot['sections'] ?? []) as $sec) {
            $this->collectSensitiveKeysRecursive((array) ($sec['fields'] ?? []), $sensitiveKeys);
        }

        if ($sensitiveKeys === []) {
            return $answers;
        }

        $domain = "form_{$formId}";
        if ($this->encryptedFieldService->canReveal($user)) {
            return $this->decryptAnswersRecursive($answers, $sensitiveKeys, $domain);
        }

        return $this->maskAnswersRecursive($answers, $sensitiveKeys, $domain);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, bool>  $sensitiveKeys
     * @return array<string, mixed>
     */
    private function decryptAnswersRecursive(array $data, array $sensitiveKeys, string $domain): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->decryptAnswersRecursive($value, $sensitiveKeys, $domain);

                continue;
            }

            if (is_string($key) && isset($sensitiveKeys[$key]) && is_string($value) && $this->encryptedFieldService->isEncrypted($value)) {
                $decrypted = $this->encryptedFieldService->decrypt($value, $domain);
                if ($decrypted !== null) {
                    $data[$key] = $decrypted;
                }
            }
        }

        return $data;
    }

    /**
     * @param  array<int, array<string, mixed>>  $fields
     * @param  array<string, bool>  $sensitiveKeys
     */
    private function collectSensitiveKeysRecursive(array $fields, array &$sensitiveKeys): void
    {
        foreach ($fields as $field) {
            if (! is_array($field)) {
                continue;
            }
            if (! empty($field['is_sensitive']) && ! empty($field['field_key'])) {
                $sensitiveKeys[(string) $field['field_key']] = true;
            }
            if (! empty($field['children']) && is_array($field['children'])) {
                $this->collectSensitiveKeysRecursive($field['children'], $sensitiveKeys);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, bool>  $sensitiveKeys
     * @return array<string, mixed>
     */
    private function maskAnswersRecursive(array $data, array $sensitiveKeys, string $domain): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->maskAnswersRecursive($value, $sensitiveKeys, $domain);

                continue;
            }

            if (is_string($key) && isset($sensitiveKeys[$key]) && is_scalar($value) && (string) $value !== '') {
                $data[$key] = $this->encryptedFieldService->mask((string) $value, $domain) ?? '********';
            }
        }

        return $data;
    }
}
