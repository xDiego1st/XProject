<?php

namespace App\Traits;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use ReflectionMethod;

trait WithSweetAlert
{
    public function alertMessage($icon, $title, $text, $timer = 0)
    {
        $status = match (strtolower((string) $icon)) {
            'success' => 'success',
            'warning' => 'warning',
            'info' => 'info',
            default => 'error',
        };

        $this->dispatch(
            'toastMagic',
            status: $status,
            title: $title,
            message: $text,
        );
    }

    public function alertEvent($icon, $title, $text, $emitEvent, $data = [])
    {
        $this->dispatch(
            'swal:alert',
            title: $title,
            text: $text,
            icon: $icon,
            showConfirmButton: true,
            showCancelButton: true,
            cancelButtonText: 'Tidak',
            confirmButtonText: 'Ya',
            emitEvent: $emitEvent,  // Nama event yang akan diemit oleh Livewire
            data: $data,  // data yang dikirimkan
        );
    }

    public function alertEventTo($icon, $title, $text, $emitEvent, $data, $id)
    {
        $this->dispatch(
            'swal:alertto',
            title: $title,
            text: $text,
            icon: $icon,
            showConfirmButton: true,
            showCancelButton: true,
            cancelButtonText: 'Tidak',
            confirmButtonText: 'Ya',
            emitEvent: $emitEvent,
            data: $data,
            componentId: $id,  // <<— penting: id instance komponen ini
        );
    }

    public function alertMessageSuccess(string $titleOrText, ?string $text = null): void
    {
        $title = $text === null ? __('common.alerts.success_title') : $titleOrText;
        $message = $text ?? $titleOrText;

        $this->alertMessage('success', $title, $message, 4000);
    }

    public function alertMessageError(string $titleOrText, ?string $text = null): void
    {
        $title = $text === null ? __('common.alerts.error_title') : $titleOrText;
        $message = $text ?? $titleOrText;

        $this->alertMessage('error', $title, $message, 6000);
    }

    public function alertMessageWarning(string $titleOrText, ?string $text = null): void
    {
        $title = $text === null ? __('common.alerts.warning_title') : $titleOrText;
        $message = $text ?? $titleOrText;

        $this->alertMessage('warning', $title, $message, 5000);
    }

    public function alertMessageInfo(string $titleOrText, ?string $text = null): void
    {
        $title = $text === null ? __('common.alerts.info_title') : $titleOrText;
        $message = $text ?? $titleOrText;

        $this->alertMessage('info', $title, $message, 4000);
    }

    public function confirmDialog($do, $id)
    {
        $data['id'] = $id;
        $data['do'] = $do;
        $this->alertEvent('warning', 'Are You Sure?', 'Kamu Akan Melakukan '.$do.' Terhadap Data #'.$id, 'confirmAction', $data);
    }

    #[On('showAlert')]
    public function handleAlert($msg)
    {
        $this->alertMessage('success', 'Success', $msg, 5000);
    }

    public function validateWithAlert(): void
    {
        try {
            // validasi pakai $this->rules
            $this->validate();
        } catch (ValidationException $e) {
            $messages = $e->validator->errors()->all();
            $bullet = Str::title('❌ '.implode("\n❌ ", $messages));

            // Dispatch ke Livewire event showAlertError
            $this->dispatch('showAlertError', [
                'type' => 'error',
                'title' => __('common.alerts.validation_failed'),
                'msg' => $bullet,
                'timeout' => 15000,
            ]);

            throw $e;  // opsional biar error field tetap muncul
        }
    }

    #[On('showAlertError')]
    public function handleAlertError(array $data): void
    {
        // Ambil payload dengan default aman
        $type = $data['type'] ?? 'success';
        $title = $data['title'] ?? '';
        $message = $data['msg'] ?? '';
        $timeout = $data['timeout'] ?? 5000;

        // Panggil util/kustom alert kamu
        // Misal: alertMessage($type, $title, $message, $timeout)
        $this->alertMessage($type, $title, $message, (int) $timeout);
    }

    public function confirm(string $method, array $params = [], array $swal = []): void
    {
        // default config swal
        $config = array_merge([
            'title' => __('common.alerts.are_you_sure'),
            'text' => '',
            'icon' => 'warning',
            'showCancelButton' => true,
            'reverseButtons' => true,
            'confirmButtonText' => __('common.actions.confirm'),
            'cancelButtonText' => __('common.actions.cancel'),
            'timer' => null,
            'timerProgressBar' => true,
        ], $swal);

        $this->dispatch(
            'swal:confirm',
            config: $config,
            method: $method,
            params: array_values($params),
            componentId: method_exists($this, 'getId') ? $this->getId() : null,
        );
    }

    public function confirmWithPassword(string $method, array $params = [], array $swal = []): void
    {
        $config = array_merge([
            'title' => __('common.alerts.security_confirm_title'),
            'text' => __('common.alerts.security_confirm_text'),
            'icon' => 'warning',
            'input' => 'password',
            'inputPlaceholder' => __('Password').'...',
            'inputAttributes' => [
                'autocapitalize' => 'off',
                'autocorrect' => 'off',
            ],
            'showCancelButton' => true,
            'reverseButtons' => true,
            'confirmButtonText' => __('common.actions.proceed'),
            'cancelButtonText' => __('common.actions.cancel'),
        ], $swal);

        $this->dispatch(
            'swal:confirmWithPassword',
            config: $config,
            method: $method,
            params: array_values($params),
            componentId: method_exists($this, 'getId') ? $this->getId() : null,
        );
    }

    /**
     * Explicit allowlist of component methods callable via verifyPasswordAndCall().
     * Components must override this method to opt-in (fail-closed by default).
     *
     * @return array<int, string>
     */
    protected function allowedPasswordConfirmedMethods(): array
    {
        return [];
    }

    public function verifyPasswordAndCall(string $password, string $method, array $params = [])
    {
        $user = auth()->user();
        if (! $user) {
            throw new AuthorizationException('Autentikasi diperlukan.');
        }

        if (! in_array($method, $this->allowedPasswordConfirmedMethods(), true)) {
            throw new AuthorizationException('Metode aksi konfirmasi tidak diizinkan.');
        }

        if (! method_exists($this, $method)) {
            throw new AuthorizationException('Metode aksi tidak ditemukan.');
        }

        $reflection = new ReflectionMethod($this, $method);
        if (! $reflection->isPublic() || $reflection->isStatic() || $method === 'verifyPasswordAndCall') {
            throw new AuthorizationException('Metode aksi tidak valid.');
        }

        if ($password === '' || ! Hash::check($password, (string) $user->password)) {
            $this->alertMessageError('Autentikasi gagal! Kata sandi yang Anda masukkan salah.');

            return;
        }

        // Jika benar, jalankan method yang dituju
        $this->{$method}(...$params);
    }
}
