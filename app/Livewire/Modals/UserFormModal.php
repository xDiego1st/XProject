<?php

namespace App\Livewire\Modals;

use App\Models\User;
use App\Platform\Auth\AuthSessionInvalidator;
use App\Platform\Iam\SudoModeService;
use App\Platform\Iam\UnifiedAuthorizationService;
use App\Platform\Security\SecurityPolicyEnforcer;
use App\Traits\DinamisForm\WithFormDinamis;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Component;
use Spatie\Permission\Models\Role;

class UserFormModal extends Component
{
    use WithFormDinamis;

    public $data;

    public string $sudoPassword = '';

    public function mount($ids = null)
    {
        $this->ids = $ids;
        $this->setFieldsData();
        $this->initializeFormData();

        if ($this->ids) {
            $this->syncFormData();
        }

        $this->applyCreatorForcedFieldsToFormdata();
    }

    public function render()
    {
        return view('livewire.modals.user-form-modal', [
            'fields' => $this->fields,
            'field_details' => $this->field_details,
        ]);
    }

    public function customUpdatedTrigger($field)
    {
        // No custom trigger logic currently needed
    }

    /*
     * ===========================================================
     * Dynamic Fields
     * ===========================================================
     */
    private function setFieldsData(): void
    {
        $isEdit = ! empty($this->ids);

        // =========================================
        // 1) RULES AKUN
        // =========================================
        $emailRule = $isEdit
            ? 'required|email|max:255|unique:users,email,'.$this->ids
            : 'required|email|max:255|unique:users,email';

        $usernameRule = $isEdit
            ? 'required|string|max:50|alpha_dash|unique:users,username,'.$this->ids
            : 'required|string|max:50|alpha_dash|unique:users,username';

        $enforcer = app(SecurityPolicyEnforcer::class);
        $passwordRule = $isEdit
            ? ['nullable', 'string', $enforcer->passwordRule()]
            : ['required', 'string', $enforcer->passwordRule()];

        // =========================================
        // 2) FIELDS (RULES)
        // =========================================
        $this->fields = [
            'Akun' => [
                'description' => 'Informasi akun login dan role (Spatie Permission).',
                'fields' => [
                    'name' => 'nullable|string|max:255',
                    'email' => $emailRule,
                    'username' => $usernameRule,
                    'password' => $passwordRule,
                    'role_name' => 'required|string|exists:roles,name',
                    'phone_e164' => 'nullable|string|max:24|regex:/^\+?62[0-9]{8,13}$/',
                ],
            ],
        ];

        // =========================================
        // 3) FIELD DETAILS (UI)
        // =========================================
        $this->field_details = [
            'name' => [
                'label' => 'Nama Lengkap',
                'desc' => 'Contoh: Rasyid Abdul Halim',
                'type' => 'text',
                'class' => 'mb-3 col-xxl-6 col-md-6',
            ],
            'email' => [
                'label' => 'Email',
                'desc' => 'Wajib unik dan format email valid.',
                'type' => 'email',
                'class' => 'mb-3 col-xxl-6 col-md-6',
            ],
            'username' => [
                'label' => 'Username',
                'desc' => 'Wajib unik. Tanpa spasi (alpha_dash).',
                'type' => 'text',
                'class' => 'mb-3 col-xxl-6 col-md-6',
            ],
            'password' => [
                'label' => $isEdit ? 'Password (Opsional)' : 'Password',
                'desc' => $isEdit ? 'Kosongkan jika tidak ingin mengubah password.' : 'Minimal 8 karakter.',
                'type' => 'password',
                'class' => 'mb-3 col-xxl-6 col-md-6',
            ],
            'role_name' => [
                'label' => 'Role',
                'desc' => 'Role account yang akan dibuat.',
                'type' => 'select',
                'data_select' => $this->assignableRoleOptions,
                'class' => 'mb-3 col-xxl-12 col-md-6',
            ],
            'phone_e164' => [
                'label' => 'Nomor Telepon / WhatsApp (E.164)',
                'desc' => 'Format: +62xxxxxxxxxxx',
                'type' => 'text',
                'class' => 'mb-3 col-xxl-12 col-md-6',
            ],
        ];
    }

    protected function fieldLockPolicy(): array
    {
        return [
            'create' => [
                'disable' => [],
                'force_from_creator' => [],
                'skip_validation' => [],
                'unset_payload' => [],
                'hide' => [],
            ],
            'edit' => [
                'disable' => ['username', 'email'],
                'force_from_creator' => [],
                'skip_validation' => ['username', 'email'],
                'unset_payload' => ['username', 'email'],
                'hide' => [],
            ],
        ];
    }

    protected function rules(): array
    {
        $rules = [];
        $skip = $this->lockedFields('skip_validation') ?? [];

        foreach ($this->fields as $section_name => $section) {
            $sectionSlug = Str::slug($section_name, '_');

            foreach (($section['fields'] ?? []) as $fieldName => $validationRules) {
                if (in_array($fieldName, $skip, true)) {
                    continue;
                }

                $fieldRules = [];
                if (is_string($validationRules)) {
                    $fieldRules = explode('|', $validationRules);
                } elseif (is_array($validationRules)) {
                    $fieldRules = $validationRules;
                }

                $rules["formdata.{$sectionSlug}.{$fieldName}"] = $fieldRules;
            }
        }

        return $rules;
    }

    protected function validationAttributes(): array
    {
        $attributes = [];
        foreach ($this->fields as $section_name => $section) {
            $sectionSlug = Str::slug($section_name, '_');

            foreach (($section['fields'] ?? []) as $fieldName => $validationRules) {
                $detail = $this->field_details[$fieldName] ?? [];
                $attributes["formdata.{$sectionSlug}.{$fieldName}"] = $detail['label'] ?? $fieldName;
            }
        }

        return $attributes;
    }

    protected function buildPayloadFromDynamicFields(): array
    {
        $payload = [];
        $akunData = $this->formdata['akun'] ?? [];

        $allowed = array_keys($this->fields['Akun']['fields'] ?? []);

        foreach ($allowed as $field) {
            if (property_exists($this, 'virtualFields') && in_array($field, (array) $this->virtualFields, true)) {
                continue;
            }

            if (array_key_exists($field, $akunData)) {
                $payload[$field] = $akunData[$field];
            }
        }

        foreach ($payload as $k => $v) {
            if ($v === '') {
                $payload[$k] = null;
            }
        }

        return $payload;
    }

    public function submit(): void
    {
        if (! empty($this->ids)) {
            $this->authorize('update', User::findOrFail($this->ids));
        } else {
            $this->authorize('create', User::class);
        }

        try {
            $this->validate();
        } catch (ValidationException $e) {
            $this->handleValidationFailure($e);
            throw $e;
        }

        $roleName = (string) data_get($this->formdata, 'akun.role_name', '');
        $existingUser = ! empty($this->ids) ? User::find($this->ids) : null;
        $touchesSuperAdmin = strtoupper($roleName) === 'SUPER-ADMIN'
            || ($existingUser && $existingUser->hasRole('SUPER-ADMIN') && strtoupper($roleName) !== 'SUPER-ADMIN');

        if ($touchesSuperAdmin) {
            $sudo = app(SudoModeService::class);
            if (! $sudo->isActive()) {
                $actor = Auth::user();
                if (! $actor || $this->sudoPassword === '' || ! $sudo->confirm($actor, $this->sudoPassword)) {
                    $this->addError('sudoPassword', 'Konfirmasi kata sandi (Sudo Mode) diperlukan untuk menetapkan atau mengubah peran SUPER-ADMIN.');

                    return;
                }
            }
        }

        $this->alertEvent(
            'warning',
            'Konfirmasi Data',
            'Apakah kamu yakin data yang kamu masukkan sudah benar dan siap untuk disimpan? Pastikan semua informasi sudah lengkap dan valid.',
            'confirmedAction',
            []
        );
    }

    #[On('confirmedAction')]
    public function onSave(): void
    {
        if (! empty($this->ids)) {
            $this->authorize('update', User::findOrFail($this->ids));
        } else {
            $this->authorize('create', User::class);
        }

        try {
            DB::beginTransaction();
            $this->applyCreatorForcedFieldsToFormdata();
            $this->validate();

            $payload = $this->buildPayloadFromDynamicFields();
            $this->applyCreatorForcedFieldsToPayload($payload);

            if (! empty($this->ids)) {
                foreach ($this->lockedFields('unset_payload') as $locked) {
                    unset($payload[$locked]);
                }
            }

            $passwordChanged = false;
            $plainPassword = null;
            $hashedPassword = null;
            if (array_key_exists('password', $payload)) {
                if (! empty($this->ids) && empty($payload['password'])) {
                    unset($payload['password']);  // edit kosong => tidak overwrite
                } elseif (! empty($payload['password'])) {
                    $plainPassword = (string) $payload['password'];
                    $enforcer = app(SecurityPolicyEnforcer::class);
                    if (! empty($this->ids)) {
                        $targetForHistory = User::find($this->ids);
                        if ($targetForHistory && $enforcer->isPasswordInHistory($targetForHistory, $plainPassword)) {
                            throw ValidationException::withMessages([
                                'formdata.akun.password' => ['Kata sandi baru tidak boleh sama dengan riwayat kata sandi sebelumnya.'],
                            ]);
                        }
                    }
                    $hashedPassword = Hash::make($plainPassword);
                    $payload['password'] = $hashedPassword;
                    if (Schema::hasColumn('users', 'password_changed_at')) {
                        $payload['password_changed_at'] = now();
                    }
                    $passwordChanged = true;
                }
            }

            $savedUser = $this->logicSave($payload);

            if ($passwordChanged && $savedUser instanceof User && $hashedPassword !== null) {
                app(SecurityPolicyEnforcer::class)->recordPasswordHistory($savedUser, $hashedPassword);
                if (! empty($this->ids) && (int) $savedUser->id !== (int) Auth::id()) {
                    app(AuthSessionInvalidator::class)->invalidateAllForUser($savedUser);
                }
            }

            DB::commit();

            $this->dispatch('TriggerWhenClosedModals');
            $this->dispatch('refreshDatatable');
            $this->alertMessageSuccess('Data berhasil disimpan!');
        } catch (ValidationException $e) {
            DB::rollBack();
            $this->handleValidationFailure($e);
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal menyimpan user: '.$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
            $this->alertMessageError('Gagal menyimpan data! '.$e->getMessage());
        }
    }

    private function logicSave($payload)
    {
        $roleName = (string) data_get($this->formdata, 'akun.role_name', '');
        $existingUser = ! empty($this->ids) ? User::query()->findOrFail($this->ids) : null;
        $touchesSuperAdmin = strtoupper($roleName) === 'SUPER-ADMIN'
            || ($existingUser && $existingUser->hasRole('SUPER-ADMIN') && $roleName !== '' && strtoupper($roleName) !== 'SUPER-ADMIN');

        if ($touchesSuperAdmin) {
            $sudo = app(SudoModeService::class);
            if (! $sudo->isActive()) {
                $actor = Auth::user();
                if (! $actor || $this->sudoPassword === '' || ! $sudo->confirm($actor, $this->sudoPassword)) {
                    throw ValidationException::withMessages([
                        'sudoPassword' => ['Verifikasi Sudo Mode diperlukan untuk menetapkan atau mengubah peran SUPER-ADMIN.'],
                    ]);
                }
            }
        }

        // 7) save create/update
        if ($existingUser) {
            Gate::authorize('update', $existingUser);
            $currentRole = $existingUser->getRoleNames()->first() ?? '';
            if ($roleName !== '' && strtoupper($roleName) !== strtoupper($currentRole)) {
                $this->assertRoleAssignable($roleName);
                Gate::authorize('changeRole', [$existingUser, $roleName]);
            }
            $user = $existingUser;
            $user->fill($payload)->save();
        } else {
            Gate::authorize('create', User::class);
            Gate::authorize('createWithPayload', [User::class, ['role_name' => $roleName]]);
            $user = User::query()->create($payload);
            $this->ids = $user->id;
        }
        if ($roleName !== '') {
            $this->assertRoleAssignable($roleName);
            $user->syncRoles([$roleName]);
            app(UnifiedAuthorizationService::class)->invalidateCache($user);
        }

        return $user;
    }

    /*
     * ===========================================================
     * Open/Edit
     * ===========================================================
     */
    private function syncFormData(): void
    {
        $user = User::query()->findOrFail($this->ids);

        $roleName = $user->getRoleNames()->first();

        $this->formdata['akun'] = [
            'name' => $user->name,
            'email' => $user->email,
            'username' => $user->username,
            'phone_e164' => $user->phone_e164,
            'role_name' => $roleName,
        ];
    }

    /*
     * ===========================================================
     * Assignable Roles (creator -> role yang boleh dibuat)
     * ===========================================================
     */
    protected function assignableRolesMap(): array
    {
        return [
            'SUPER-ADMIN' => ['*'],
            'ADMIN' => ['MANAGER', 'USER'],
            'MANAGER' => ['USER'],
        ];
    }

    private function setScopeField()
    {
        $this->scopeRoleMap = [];
        $this->scopeLockMap = [
            'username',
            'email',
        ];
    }

    /*
     * ===========================================================
     * Creator forced fields (scope)
     * ===========================================================
     */
    protected function applyCreatorForcedFieldsToFormdata(): void
    {
        $u = Auth::user();
        if (! $u) {
            return;
        }

        $force = $this->lockedFields('force_from_creator') ?? [];

        // Forced field lainnya
        foreach ($force as $f) {
            data_set($this->formdata, "akun.{$f}", data_get($u, $f));
        }

        // Amanin UI sync
        $this->dispatch('select2:sync-values');
    }
}
