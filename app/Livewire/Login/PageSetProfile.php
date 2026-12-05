<?php

namespace App\Livewire\Login;

use App\Platform\Auth\AuthSessionInvalidator;
use App\Platform\Security\SecurityPolicyEnforcer;
use App\Traits\DinamisForm\WithFormDinamis;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

class PageSetProfile extends Component
{
    use WithFormDinamis;

    #[Locked]
    public $user;

    public $uniqueId;

    public function mount()
    {
        $this->uniqueId = $this->id();
        $this->user = Auth::user();
        $this->setFieldsData();
        $this->refillData();
    }

    #[Layout('layouts.guest')]
    public function render()
    {
        return view('livewire.login.page-set-profile', [
            'fields' => $this->fields,
            'field_details' => $this->field_details,
        ]);
    }

    private function refillData()
    {
        $user = Auth::user();

        $this->formdata = [
            'profile_information' => [
                'name' => $user->name ?? '',
                'username' => $user->username ?? '',
                'email' => $user->email ?? '',
                'phone_e164' => $user->phone_e164 ?? $user->no_wa ?? '',
            ],
        ];
    }

    protected function fieldLockPolicy(): array
    {
        $disable = ['username', 'name'];
        $hide = [];

        return [
            'create' => [
                'disable' => $disable,
                'hide' => $hide,
            ],
            'edit' => [
                'disable' => $disable,
                'hide' => $hide,
            ],
        ];
    }

    public function setFieldsData(): void
    {
        $enforcer = app(SecurityPolicyEnforcer::class);
        $userId = Auth::id();

        $this->fields = [
            'Profile Information' => [
                'description' => 'Data Personal Pemilik Akun',
                'fields' => [
                    'name' => 'nullable',
                    'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
                    'phone_e164' => ['required', 'regex:/^\+?62[0-9]{8,13}$/'],
                ],
            ],
            'Keamanan Akun' => [
                'description' => 'Biarkan kosong jika tidak ingin mengubah kata sandi.',
                'fields' => [
                    'current_password' => 'nullable|string',
                    'password' => ['nullable', 'string', $enforcer->passwordRule(), 'same:formdata.keamanan_akun.password_confirmation'],
                    'password_confirmation' => 'nullable|string',
                ],
            ],
        ];

        $this->field_details = [
            'name' => [
                'label' => 'Nama Lengkap',
                'desc' => 'Telah dikunci dan tidak dapat diubah.',
                'type' => 'text',
                'class' => 'mb-3 col-12',
            ],
            'username' => [
                'label' => 'Username',
                'desc' => 'Telah dikunci dan tidak dapat diubah.',
                'type' => 'text',
                'class' => 'mb-3 col-12',
            ],
            'phone_e164' => [
                'label' => 'Nomor Telepon / WhatsApp (E.164)',
                'desc' => 'Format internasional (contoh: +62812xxxxxxx). Wajib diisi.',
                'type' => 'text',
                'class' => 'mb-3 col-6',
            ],
            'email' => [
                'label' => 'Alamat Email',
                'desc' => 'Email aktif untuk keperluan notifikasi.',
                'type' => 'email',
                'class' => 'mb-3 col-6',
            ],
            'current_password' => [
                'label' => 'Kata Sandi Saat Ini',
                'desc' => 'Wajib diisi jika ingin mengubah kata sandi.',
                'type' => 'password',
                'class' => 'mb-3 col-12',
            ],
            'password' => [
                'label' => 'Password Baru',
                'desc' => 'Minimal 8 karakter.',
                'type' => 'password',
                'class' => 'mb-3 col-12',
            ],
            'password_confirmation' => [
                'label' => 'Konfirmasi Password Baru',
                'desc' => 'Ketik ulang password baru.',
                'type' => 'password',
                'class' => 'mb-3 col-12',
            ],
        ];
    }

    protected function rules(): array
    {
        $rules = [];
        foreach ($this->fields as $sectionName => $section) {
            $slug = Str::slug($sectionName, '_');
            foreach (($section['fields'] ?? []) as $fieldName => $fieldRules) {
                $rules["formdata.{$slug}.{$fieldName}"] = $fieldRules;
            }
        }

        return $rules;
    }

    protected function validationAttributes(): array
    {
        $attributes = [];
        foreach ($this->fields as $sectionName => $section) {
            $slug = Str::slug($sectionName, '_');
            foreach (($section['fields'] ?? []) as $fieldName => $fieldRules) {
                $detail = $this->field_details[$fieldName] ?? [];
                $attributes["formdata.{$slug}.{$fieldName}"] = $detail['label'] ?? $fieldName;
            }
        }

        return $attributes;
    }

    public function validateStep1()
    {
        try {
            $step1Rules = [];
            $slug = Str::slug('Profile Information', '_');
            foreach (($this->fields['Profile Information']['fields'] ?? []) as $fieldName => $fieldRules) {
                $step1Rules["formdata.{$slug}.{$fieldName}"] = $fieldRules;
            }

            $this->validate($step1Rules);
            $this->dispatch('next-step');
        } catch (ValidationException $e) {
            $messages = $e->validator->errors()->all();
            $bullet = Str::title(implode("\n", $messages));
            $this->dispatch('toastMagic',
                status: 'error',
                title: 'Validasi Gagal',
                message: $bullet,
                options: [
                    'showCloseBtn' => true,
                ]);

            $this->dispatch('scroll-to-validation-error', errors: array_keys($e->validator->errors()->toArray()));

            throw $e;
        }
    }

    public function submit()
    {
        try {
            $this->validate();

            $pwd = data_get($this->formdata, 'keamanan_akun.password');
            $currentPwd = data_get($this->formdata, 'keamanan_akun.current_password');

            $enforcer = app(SecurityPolicyEnforcer::class);

            if (! empty($pwd)) {
                if (empty($currentPwd)) {
                    throw ValidationException::withMessages([
                        'formdata.keamanan_akun.current_password' => 'Kata sandi saat ini wajib diisi.',
                    ]);
                }
                if (! Hash::check($currentPwd, Auth::user()->password)) {
                    throw ValidationException::withMessages([
                        'formdata.keamanan_akun.current_password' => 'Kata sandi saat ini salah.',
                    ]);
                }
                if ($enforcer->isPasswordInHistory(Auth::user(), (string) $pwd)) {
                    throw ValidationException::withMessages([
                        'formdata.keamanan_akun.password' => 'Kata sandi baru tidak boleh sama dengan riwayat kata sandi sebelumnya.',
                    ]);
                }
            }
        } catch (ValidationException $e) {
            $messages = $e->validator->errors()->all();
            $bullet = Str::title(implode("\n", $messages));

            $this->dispatch('toastMagic',
                status: 'error',
                title: 'Validasi Gagal',
                message: $bullet,
                options: [
                    'showCloseBtn' => true,
                ]);

            $this->dispatch('scroll-to-validation-error', errors: array_keys($e->validator->errors()->toArray()));

            throw $e;
        }

        $user = Auth::user();
        $updates = [
            'status_account' => 1,
            'email' => data_get($this->formdata, 'profile_information.email') ?? data_get($this->formdata, 'email'),
            'phone_e164' => data_get($this->formdata, 'profile_information.phone_e164') ?? data_get($this->formdata, 'phone_e164'),
        ];

        $newHash = null;
        if (! empty($pwd)) {
            $newHash = Hash::make((string) $pwd);
            $updates['password'] = $newHash;
            $updates['must_change_password'] = false;
            if (Schema::hasColumn('users', 'password_changed_at')) {
                $updates['password_changed_at'] = now();
            }
        }

        $user->forceFill($updates)->save();

        if ($newHash !== null) {
            app(SecurityPolicyEnforcer::class)->recordPasswordHistory($user, $newHash);
            app(AuthSessionInvalidator::class)->invalidateOnCredentialChange($user, session()->getId());
        }

        Auth::shouldUse('web');

        $guard = config('jetstream.guard', config('auth.defaults.guard', 'web'));
        session()->put('password_hash_'.$guard, $user->getAuthPassword());
        session()->regenerate();

        return redirect()->route('admin.dashboard');
    }

    public function updated(string $property): void
    {
        $this->validateOnly($property);

        if ($property === 'formdata.profile_information.phone_e164' || $property === 'formdata.phone_e164') {
            $phone = data_get($this->formdata, 'profile_information.phone_e164') ?? data_get($this->formdata, 'phone_e164', '');
            $cleanPhone = preg_replace('/\s+/', '', $phone);
            if (isset($this->formdata['profile_information'])) {
                $this->formdata['profile_information']['phone_e164'] = $cleanPhone;
            } else {
                $this->formdata['phone_e164'] = $cleanPhone;
            }
        }
    }

    public function messages(): array
    {
        return [
            'formdata.profile_information.name.required' => 'Nama wajib diisi.',
            'formdata.profile_information.phone_e164.required' => 'Nomor telepon / WA wajib diisi.',
            'formdata.profile_information.phone_e164.regex' => 'Nomor telepon harus diawali 62 / +62 dan hanya angka.',
            'formdata.keamanan_akun.password.min' => 'Password baru minimal 8 karakter.',
            'formdata.keamanan_akun.password.same' => 'Konfirmasi password tidak cocok.',
        ];
    }
}
