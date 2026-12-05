<?php

declare(strict_types=1);

namespace App\Extensions\ImportExport\Adapters;

use App\Extensions\ImportExport\DTO\BatchPersistResult;
use App\Extensions\ImportExport\DTO\BatchResolutionResult;
use App\Extensions\ImportExport\DTO\FieldSchema;
use App\Extensions\ImportExport\DTO\FieldSchemaRegistry;
use App\Extensions\ImportExport\DTO\ImportContext;
use App\Extensions\ImportExport\Enums\FieldDataType;
use App\Extensions\ImportExport\Enums\ImportStrategy;
use App\Extensions\ImportExport\Models\ImportStagingRow;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Throwable;

class UserImportAdapter extends AbstractImportAdapter
{
    public function entityKey(): string
    {
        return 'users';
    }

    public function entityLabel(): string
    {
        return 'Data Pengguna';
    }

    public function entityDescription(): string
    {
        return 'Impor dan perbarui data akun pengguna lengkap dengan pemetaan kolom cerdas, validasi format kontak E.164, deteksi duplikat, dan perlindungan password akun eksisting.';
    }

    public function icon(): string
    {
        return 'ni-users-fill';
    }

    public function accent(): string
    {
        return 'indigo';
    }

    public function authorizeAccess(User $actor): Response
    {
        return Gate::forUser($actor)->inspect('create', User::class);
    }

    public function resolveScopeKey(User $actor): string
    {
        return $actor->hasRole('SUPER-ADMIN') ? 'global' : 'user:'.$actor->id;
    }

    public function fieldSchema(): FieldSchemaRegistry
    {
        return new FieldSchemaRegistry([
            new FieldSchema(
                key: 'name',
                label: 'Nama Lengkap',
                type: FieldDataType::String,
                description: 'Nama lengkap pengguna.',
                required: true,
                aliases: ['nama', 'nama lengkap', 'full name', 'fullname', 'display name'],
                validationRules: ['required', 'string', 'max:255'],
                sampleHint: 'Alex Pratama',
                group: 'Identitas Akun',
            ),
            new FieldSchema(
                key: 'username',
                label: 'Username',
                type: FieldDataType::Identifier,
                description: 'Username login unik (otomatis dibuat dari Nama Lengkap bila kosong).',
                required: false,
                uniqueIdentifier: true,
                aliases: ['username', 'user name', 'akun', 'login', 'user id'],
                validationRules: ['nullable', 'string', 'max:100'],
                sampleHint: 'alex_pratama',
                group: 'Identitas Akun',
            ),
            new FieldSchema(
                key: 'email',
                label: 'Email',
                type: FieldDataType::Email,
                description: 'Alamat email login unik.',
                required: false,
                uniqueIdentifier: true,
                aliases: ['email', 'e-mail', 'alamat email', 'surel', 'email address'],
                validationRules: ['nullable', 'email', 'max:255'],
                sampleHint: 'alex@example.test',
                group: 'Kontak & Akses',
            ),
            new FieldSchema(
                key: 'phone_e164',
                label: 'Telepon (E.164)',
                type: FieldDataType::Phone,
                description: 'Nomor telepon dalam format internasional E.164 (mis. +6281234567890).',
                required: false,
                aliases: ['phone', 'phone number', 'phone_e164', 'no hp', 'nomor hp', 'telepon', 'no telp', 'telp', 'handphone', 'mobile', 'whatsapp', 'kontak'],
                normalizers: ['normalize_phone_e164'],
                validationRules: ['nullable', 'string', 'max:24'],
                sampleHint: '+6281234567890',
                group: 'Kontak & Akses',
            ),
            new FieldSchema(
                key: 'alamat',
                label: 'Alamat',
                type: FieldDataType::Text,
                description: 'Alamat pengguna (opsional).',
                required: false,
                aliases: ['alamat', 'alamat lengkap', 'address', 'domisili'],
                validationRules: ['nullable', 'string', 'max:500'],
                sampleHint: 'Jl. Merdeka No. 10',
                group: 'Profil Tambahan',
            ),
            new FieldSchema(
                key: 'keterangan_alamat',
                label: 'Keterangan Alamat',
                type: FieldDataType::Text,
                description: 'Catatan tambahan alamat (opsional).',
                required: false,
                aliases: ['keterangan alamat', 'catatan alamat', 'address note', 'address details'],
                validationRules: ['nullable', 'string', 'max:500'],
                sampleHint: 'Blok B2',
                group: 'Profil Tambahan',
            ),
            new FieldSchema(
                key: 'status_account',
                label: 'Status Akun',
                type: FieldDataType::Boolean,
                description: 'Status aktif akun (Aktif / Nonaktif / 1 / 0).',
                required: false,
                aliases: ['status', 'status akun', 'aktif', 'is active', 'active', 'status_account'],
                sampleHint: 'Aktif',
                group: 'Kontak & Akses',
            ),
            new FieldSchema(
                key: 'password',
                label: 'Password (Khusus User Baru)',
                type: FieldDataType::Secret,
                description: 'Hanya dipakai saat membuat akun baru. Tidak pernah menimpa password akun eksisting.',
                required: false,
                editableInPreview: false,
                preserveOnBlankUpdate: true,
                sensitivity: 'secret',
                aliases: ['password', 'kata sandi', 'sandi', 'pass'],
                sampleHint: '(acak aman jika kosong)',
                group: 'Keamanan',
            ),
        ]);
    }

    public function buildDeduplicationKey(array $normalizedRow, array $resolvedRelations): ?string
    {
        $username = strtolower(trim((string) ($normalizedRow['username'] ?? '')));
        if ($username !== '') {
            return 'user:'.$username;
        }

        $email = strtolower(trim((string) ($normalizedRow['email'] ?? '')));
        if ($email !== '') {
            return 'email:'.$email;
        }

        return null;
    }

    public function transformRow(array $normalizedRow, array $resolvedRelations, ImportContext $ctx): array
    {
        $name = trim((string) ($normalizedRow['name'] ?? ''));
        $rawUsername = trim((string) ($normalizedRow['username'] ?? ''));
        $rawEmail = trim((string) ($normalizedRow['email'] ?? ''));

        if ($rawUsername !== '') {
            $normalizedRow['username'] = strtolower(preg_replace('/[^a-zA-Z0-9_.\-]/', '', str_replace(' ', '_', $rawUsername)) ?? $rawUsername);
            $normalizedRow['__username_explicit'] = true;
        } elseif ($rawEmail !== '' && str_contains($rawEmail, '@')) {
            $localPart = explode('@', $rawEmail)[0];
            $normalizedRow['username'] = strtolower(preg_replace('/[^a-zA-Z0-9_]/', '_', $localPart) ?? 'user');
            $normalizedRow['__username_explicit'] = false;
        } elseif ($name !== '') {
            $normalizedRow['username'] = $this->generateSmartUsername($name);
            $normalizedRow['__username_explicit'] = false;
        } else {
            $normalizedRow['username'] = '';
            $normalizedRow['__username_explicit'] = false;
        }

        if ($rawEmail !== '') {
            $normalizedRow['email'] = strtolower($rawEmail);
            $normalizedRow['__email_explicit'] = true;
        } elseif ($normalizedRow['username'] !== '') {
            $normalizedRow['email'] = $normalizedRow['username'].'@users.local';
            $normalizedRow['__email_explicit'] = false;
        } else {
            $normalizedRow['email'] = '';
            $normalizedRow['__email_explicit'] = false;
        }

        if (isset($normalizedRow['status_account']) && is_bool($normalizedRow['status_account'])) {
            $normalizedRow['status_account'] = $normalizedRow['status_account'] ? 1 : 0;
        }

        return $normalizedRow;
    }

    public function generateSmartUsername(string $fullName): string
    {
        $cleaned = preg_replace('/\.([a-zA-Z])/', '. $1', trim($fullName)) ?? trim($fullName);
        $words = array_values(array_filter(explode(' ', $cleaned)));
        $twoWords = array_slice($words, 0, 2);
        $raw = implode('_', $twoWords);
        $slug = strtolower(preg_replace('/[^a-zA-Z0-9_]/', '', str_replace('.', '', $raw)) ?? '');

        return $slug !== '' ? $slug : 'user_'.substr(md5($fullName), 0, 6);
    }

    public function resolveAndValidateBatch(array $stagedItems, ImportContext $ctx): BatchResolutionResult
    {
        $result = new BatchResolutionResult;
        if ($stagedItems === []) {
            return $result;
        }

        $usernames = [];
        $emails = [];

        foreach ($stagedItems as $item) {
            $norm = $item['normalized_values'];
            $u = strtolower(trim((string) ($norm['username'] ?? '')));
            if ($u !== '') {
                $usernames[$u] = true;
            }
            $e = strtolower(trim((string) ($norm['email'] ?? '')));
            if ($e !== '') {
                $emails[$e] = true;
            }
        }

        $selectCols = [
            'id', 'name', 'username', 'email', 'phone_e164',
            'alamat', 'keterangan_alamat', 'status_account',
        ];

        $dbUsers = collect();

        if ($usernames !== []) {
            $dbUsers = $dbUsers->merge(
                User::with('roles')->whereIn(DB::raw('LOWER(username)'), array_keys($usernames))->get($selectCols)
            );
        }

        if ($emails !== []) {
            $dbUsers = $dbUsers->merge(
                User::with('roles')->whereIn(DB::raw('LOWER(email)'), array_keys($emails))->get($selectCols)
            );
        }

        $dbUsers = $dbUsers->unique('id')->values();

        $byUsername = [];
        $byEmail = [];
        foreach ($dbUsers as $u) {
            /** @var User $u */
            if (! empty($u->username)) {
                $byUsername[strtolower((string) $u->username)] = $u;
            }
            if (! empty($u->email)) {
                $byEmail[strtolower((string) $u->email)] = $u;
            }
        }

        $claimedUsernamesInBatch = [];
        $claimedEmailsInBatch = [];

        foreach ($stagedItems as $item) {
            $idx = $item['row_index'];
            $norm = $item['normalized_values'];

            $name = trim((string) ($norm['name'] ?? ''));
            $username = strtolower(trim((string) ($norm['username'] ?? '')));
            $email = strtolower(trim((string) ($norm['email'] ?? '')));
            $isUsernameExplicit = (bool) ($norm['__username_explicit'] ?? false);
            $isEmailExplicit = (bool) ($norm['__email_explicit'] ?? false);

            /** @var User|null $existing */
            $existing = null;
            if ($username !== '' && isset($byUsername[$username])) {
                $existing = $byUsername[$username];
            }
            if ($existing === null && $email !== '' && isset($byEmail[$email])) {
                $existing = $byEmail[$email];
            }

            if ($existing === null && $username !== '' && ! $isUsernameExplicit) {
                $baseU = $username;
                $suffixNum = 2;
                $candidateU = $username;
                while (isset($byUsername[$candidateU]) || isset($claimedUsernamesInBatch[$candidateU])) {
                    $candidateU = $baseU.'_'.$suffixNum;
                    $suffixNum++;
                }
                if ($candidateU !== $username) {
                    $username = $candidateU;
                    $result->normalizedOverridesByRowIndex[$idx]['username'] = $username;
                    if (! $isEmailExplicit) {
                        $email = $username.'@users.local';
                        $result->normalizedOverridesByRowIndex[$idx]['email'] = $email;
                    }
                }
            }

            if ($existing !== null && $ctx->actor !== null && ! $ctx->actor->hasRole('SUPER-ADMIN')) {
                $updateGate = Gate::forUser($ctx->actor)->inspect('update', $existing);
                if ($updateGate->denied()) {
                    $result->extraErrorsByRowIndex[$idx]['_row'][] = [
                        'severity' => 'error',
                        'code' => 'UNAUTHORIZED_UPDATE',
                        'message' => $updateGate->message() ?: 'Anda tidak berwenang memperbarui akun pengguna ini.',
                        'received' => $existing->username,
                        'expected' => 'Akun pengguna di bawah wewenang Anda',
                        'suggestion' => 'Lewati baris ini.',
                    ];
                }
            }

            if ($existing === null) {
                if ($username !== '' && (isset($byUsername[$username]) || isset($claimedUsernamesInBatch[$username]))) {
                    $result->extraErrorsByRowIndex[$idx]['username'][] = [
                        'severity' => 'error',
                        'code' => 'USERNAME_TAKEN',
                        'message' => "Username '{$username}' sudah digunakan oleh pengguna lain.",
                        'received' => $username,
                        'expected' => 'Username unik',
                        'suggestion' => 'Ubah username pada tombol Koreksi baris ini.',
                    ];
                }

                if ($email !== '' && (isset($byEmail[$email]) || isset($claimedEmailsInBatch[$email]))) {
                    if (! $isEmailExplicit && $username !== '') {
                        $email = $username.'_'.substr(md5((string) $idx.$name), 0, 4).'@users.local';
                        $result->normalizedOverridesByRowIndex[$idx]['email'] = $email;
                    } else {
                        $result->extraErrorsByRowIndex[$idx]['email'][] = [
                            'severity' => 'error',
                            'code' => 'EMAIL_TAKEN',
                            'message' => "Email '{$email}' sudah terdaftar di database.",
                            'received' => $email,
                            'expected' => 'Email unik',
                            'suggestion' => 'Gunakan email berbeda pada baris ini.',
                        ];
                    }
                }
            }

            if ($username !== '') {
                $claimedUsernamesInBatch[$username] = true;
            }
            if ($email !== '') {
                $claimedEmailsInBatch[$email] = true;
            }

            if ($existing !== null) {
                $result->existingByRowIndex[$idx] = [
                    'id' => $existing->id,
                    'username' => $existing->username,
                    'email' => $existing->email,
                ];

                if (! $isUsernameExplicit) {
                    $result->normalizedOverridesByRowIndex[$idx]['username'] = $existing->username;
                }
                if (! $isEmailExplicit) {
                    $result->normalizedOverridesByRowIndex[$idx]['email'] = $existing->email;
                }

                $diff = $this->computeHumanReadableDiff($existing, $norm, $ctx);
                $result->diffsByRowIndex[$idx] = $diff;

                if ($ctx->strategy === ImportStrategy::InsertOnly || $ctx->strategy === ImportStrategy::SkipDuplicate) {
                    $result->rowActionsByRowIndex[$idx] = 'skip';
                    $result->forceSkipByRowIndex[$idx] = true;
                    $result->extraWarningsByRowIndex[$idx]['_row'][] = [
                        'severity' => 'warning',
                        'code' => 'EXISTING_SKIPPED',
                        'message' => "Pengguna '{$existing->name}' (@{$existing->username}) sudah terdaftar dan dilewati sesuai strategi {$ctx->strategy->label()}.",
                        'received' => $existing->username,
                        'expected' => 'Data baru saja',
                        'suggestion' => 'Gunakan strategi Upsert jika ingin memperbarui data eksisting.',
                    ];
                } elseif ($ctx->strategy === ImportStrategy::RejectDuplicate) {
                    $result->rowActionsByRowIndex[$idx] = 'skip';
                    $result->extraErrorsByRowIndex[$idx]['_row'][] = [
                        'severity' => 'error',
                        'code' => 'DUPLICATE_REJECTED',
                        'message' => "Pengguna '{$existing->name}' (@{$existing->username}) sudah ada di database (ditolak oleh strategi Reject Duplicate).",
                        'received' => $existing->username,
                        'expected' => 'Data baru unik',
                        'suggestion' => 'Gunakan strategi Upsert atau hapus baris duplikat.',
                    ];
                } elseif ($diff === []) {
                    $result->rowActionsByRowIndex[$idx] = 'identical';
                    $result->forceSkipByRowIndex[$idx] = true;
                } else {
                    $result->rowActionsByRowIndex[$idx] = 'update';
                }
            } else {
                if ($ctx->strategy === ImportStrategy::UpdateOnly) {
                    $result->rowActionsByRowIndex[$idx] = 'skip';
                    $result->forceSkipByRowIndex[$idx] = true;
                    $result->extraWarningsByRowIndex[$idx]['_row'][] = [
                        'severity' => 'warning',
                        'code' => 'NEW_SKIPPED_UPDATE_ONLY',
                        'message' => "Pengguna '{$name}' belum terdaftar di database dan dilewati sesuai strategi Update Only.",
                        'received' => $name,
                        'expected' => 'Data eksisting saja',
                        'suggestion' => 'Gunakan strategi Upsert untuk menambahkan data baru.',
                    ];
                } else {
                    $result->rowActionsByRowIndex[$idx] = 'insert';
                }
            }
        }

        return $result;
    }

    public function persistBatch(Collection $stagingRows, ImportContext $ctx): BatchPersistResult
    {
        $result = new BatchPersistResult;
        $userRole = Role::firstOrCreate(
            ['name' => 'USER', 'guard_name' => 'web'],
            ['level' => (int) config('platform.role_scale.USER', 10)]
        );

        foreach ($stagingRows as $row) {
            /** @var ImportStagingRow $row */
            try {
                $norm = $row->getNormalizedFields();
                $rowAction = $row->row_action;
                $existingId = $row->existing_record_id;

                if ($rowAction === 'update' && $existingId !== null) {
                    $existingUser = User::find($existingId);
                    if (! $existingUser) {
                        throw new \RuntimeException("User ID {$existingId} tidak ditemukan saat eksekusi update.");
                    }

                    // Re-check policy per target row for non-SUPER-ADMIN actors
                    if ($ctx->actor !== null && ! $ctx->actor->hasRole('SUPER-ADMIN')) {
                        $updateGate = Gate::forUser($ctx->actor)->inspect('update', $existingUser);
                        if ($updateGate->denied()) {
                            throw new \RuntimeException($updateGate->message() ?: 'Akses pembaruan pengguna ditolak.');
                        }
                    }

                    $candidatePayload = [
                        'name' => $norm['name'] ?? null,
                        'phone_e164' => $norm['phone_e164'] ?? null,
                        'alamat' => $norm['alamat'] ?? null,
                        'keterangan_alamat' => $norm['keterangan_alamat'] ?? null,
                        'status_account' => $norm['status_account'] ?? null,
                    ];

                    if (! empty($norm['__email_explicit']) && ! empty($norm['email'])) {
                        $candidatePayload['email'] = $norm['email'];
                    }
                    if (! empty($norm['__username_explicit']) && ! empty($norm['username'])) {
                        $candidatePayload['username'] = $norm['username'];
                    }

                    $updateData = $this->filterWhitelistedAttributes(
                        payload: $candidatePayload,
                        ctx: $ctx,
                        isUpdate: true,
                        existingAttributes: $existingUser->getAttributes()
                    );

                    // ABSOLUTE PASSWORD SAFETY GUARD: existing user password must NEVER be overwritten or reset on import!
                    unset($updateData['password'], $updateData['must_change_password']);

                    if ($updateData === []) {
                        $result->outcomesByStagingId[$row->id] = [
                            'status' => 'skipped',
                            'record_id' => $existingUser->id,
                        ];
                        $result->skippedCount++;

                        continue;
                    }

                    $existingUser->fill($updateData);
                    $existingUser->save();

                    if ($existingUser->roles()->count() === 0) {
                        $existingUser->assignRole($userRole);
                    }

                    $result->outcomesByStagingId[$row->id] = [
                        'status' => 'updated',
                        'record_id' => $existingUser->id,
                    ];
                    $result->updatedCount++;

                    continue;
                }

                $username = trim((string) ($norm['username'] ?? ''));
                $email = trim((string) ($norm['email'] ?? ''));
                if ($username === '' || $email === '') {
                    throw new \RuntimeException('Username dan Email wajib tersedia untuk membuat akun pengguna baru.');
                }

                $plainPassword = null;
                if (! empty($norm['__encrypted_password']) && is_string($norm['__encrypted_password'])) {
                    try {
                        $decrypted = Crypt::decryptString($norm['__encrypted_password']);
                        if (trim($decrypted) !== '') {
                            $plainPassword = trim($decrypted);
                        }
                    } catch (Throwable) {
                        $plainPassword = null;
                    }
                }

                $mustChangePassword = false;
                if ($plainPassword === null) {
                    $plainPassword = Str::password(16);
                    $mustChangePassword = true;
                }

                $statusAccount = isset($norm['status_account']) && $norm['status_account'] !== ''
                    ? ((int) (bool) $norm['status_account'])
                    : 1;

                $newUser = User::create([
                    'name' => trim((string) ($norm['name'] ?? '')),
                    'username' => $username,
                    'email' => $email,
                    'password' => Hash::make($plainPassword),
                    'must_change_password' => $mustChangePassword,
                    'phone_e164' => ($norm['phone_e164'] ?? '') !== '' ? (string) $norm['phone_e164'] : null,
                    'alamat' => ($norm['alamat'] ?? '') !== '' ? (string) $norm['alamat'] : null,
                    'keterangan_alamat' => ($norm['keterangan_alamat'] ?? '') !== '' ? (string) $norm['keterangan_alamat'] : null,
                    'status_account' => $statusAccount,
                ]);

                if (! $newUser->hasRole('USER')) {
                    $newUser->assignRole($userRole);
                }

                $result->outcomesByStagingId[$row->id] = [
                    'status' => 'inserted',
                    'record_id' => $newUser->id,
                ];
                $result->insertedCount++;
            } catch (Throwable $e) {
                $result->outcomesByStagingId[$row->id] = [
                    'status' => 'failed',
                    'error' => $e->getMessage(),
                ];
                $result->failedCount++;
            }
        }

        return $result;
    }

    /**
     * Direct ImportAdapterContract::upsertBatch implementation for programmatic batch upserts.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<string, mixed>  $context
     * @return array{inserted: int, updated: int, skipped: int, errors: array<int, array<string, mixed>>}
     */
    public function upsertBatch(array $rows, array $context = []): array
    {
        $inserted = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        $actor = ($context['actor'] ?? null) instanceof User ? $context['actor'] : null;
        $userRole = Role::firstOrCreate(
            ['name' => 'USER', 'guard_name' => 'web'],
            ['level' => (int) config('platform.role_scale.USER', 10)]
        );

        foreach ($rows as $index => $rawRow) {
            try {
                $name = trim((string) ($rawRow['name'] ?? ''));
                $username = strtolower(trim((string) ($rawRow['username'] ?? '')));
                $email = strtolower(trim((string) ($rawRow['email'] ?? '')));

                if ($username === '' && $name !== '') {
                    $username = $this->generateSmartUsername($name);
                }
                if ($email === '' && $username !== '') {
                    $email = $username.'@users.local';
                }

                $existing = null;
                if ($username !== '') {
                    $existing = User::whereRaw('LOWER(username) = ?', [$username])->first();
                }
                if ($existing === null && $email !== '') {
                    $existing = User::whereRaw('LOWER(email) = ?', [$email])->first();
                }

                if ($existing !== null) {
                    if ($actor !== null && ! $actor->hasRole('SUPER-ADMIN')) {
                        $gate = Gate::forUser($actor)->inspect('update', $existing);
                        if ($gate->denied()) {
                            $errors[] = ['row' => $index, 'message' => $gate->message() ?: 'Unauthorized update'];

                            continue;
                        }
                    }

                    $updates = [];
                    foreach (['name', 'phone_e164', 'alamat', 'keterangan_alamat'] as $col) {
                        if (array_key_exists($col, $rawRow) && $rawRow[$col] !== null && trim((string) $rawRow[$col]) !== '') {
                            $updates[$col] = trim((string) $rawRow[$col]);
                        }
                    }
                    if (array_key_exists('status_account', $rawRow) && $rawRow['status_account'] !== null && $rawRow['status_account'] !== '') {
                        $updates['status_account'] = (int) (bool) $rawRow['status_account'];
                    }

                    if ($updates === []) {
                        $skipped++;

                        continue;
                    }

                    $existing->fill($updates)->save();
                    $updated++;

                    continue;
                }

                if ($name === '' || $username === '' || $email === '') {
                    $errors[] = ['row' => $index, 'message' => 'Nama, username, atau email tidak lengkap.'];

                    continue;
                }

                $plainPass = isset($rawRow['password']) && trim((string) $rawRow['password']) !== ''
                    ? trim((string) $rawRow['password'])
                    : Str::password(16);

                $created = User::create([
                    'name' => $name,
                    'username' => $username,
                    'email' => $email,
                    'password' => Hash::make($plainPass),
                    'must_change_password' => ! isset($rawRow['password']) || trim((string) $rawRow['password']) === '',
                    'phone_e164' => ! empty($rawRow['phone_e164']) ? (string) $rawRow['phone_e164'] : null,
                    'alamat' => ! empty($rawRow['alamat']) ? (string) $rawRow['alamat'] : null,
                    'keterangan_alamat' => ! empty($rawRow['keterangan_alamat']) ? (string) $rawRow['keterangan_alamat'] : null,
                    'status_account' => isset($rawRow['status_account']) ? (int) (bool) $rawRow['status_account'] : 1,
                ]);
                if (! $created->hasRole('USER')) {
                    $created->assignRole($userRole);
                }
                $inserted++;
            } catch (Throwable $e) {
                $errors[] = ['row' => $index, 'message' => $e->getMessage()];
            }
        }

        return [
            'inserted' => $inserted,
            'updated' => $updated,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    /**
     * @param  array<string, mixed>  $norm
     * @return array<string, array{old: mixed, new: mixed}>
     */
    private function computeHumanReadableDiff(User $existing, array $norm, ImportContext $ctx): array
    {
        $diffs = [];
        $existingAttrs = $existing->getAttributes();

        $compareMap = [
            'name' => ['old' => (string) ($existingAttrs['name'] ?? ''), 'new' => (string) ($norm['name'] ?? '')],
            'phone_e164' => ['old' => (string) ($existingAttrs['phone_e164'] ?? ''), 'new' => (string) ($norm['phone_e164'] ?? '')],
            'alamat' => ['old' => (string) ($existingAttrs['alamat'] ?? ''), 'new' => (string) ($norm['alamat'] ?? '')],
            'keterangan_alamat' => ['old' => (string) ($existingAttrs['keterangan_alamat'] ?? ''), 'new' => (string) ($norm['keterangan_alamat'] ?? '')],
        ];

        if (array_key_exists('status_account', $norm) && $norm['status_account'] !== null && $norm['status_account'] !== '') {
            $compareMap['status_account'] = [
                'old' => (string) ((int) ($existingAttrs['status_account'] ?? 1)),
                'new' => (string) ((int) (bool) $norm['status_account']),
            ];
        }

        foreach ($compareMap as $fieldKey => $cfg) {
            if ($ctx->mappedFieldKeys !== [] && ! $ctx->isFieldMapped($fieldKey)) {
                continue;
            }
            if ($cfg['new'] === '') {
                continue;
            }
            if ($ctx->strategy === ImportStrategy::SelectiveMerge && $cfg['old'] !== '') {
                continue;
            }
            if ($cfg['old'] !== $cfg['new']) {
                $diffs[$fieldKey] = [
                    'old' => $cfg['old'] !== '' ? $cfg['old'] : '(kosong)',
                    'new' => $cfg['new'],
                ];
            }
        }

        return $diffs;
    }
}
