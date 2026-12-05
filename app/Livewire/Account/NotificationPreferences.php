<?php

declare(strict_types=1);

namespace App\Livewire\Account;

use App\Platform\Notification\UserPreferenceResolver;
use App\Traits\WithSweetAlert;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Livewire\Component;

class NotificationPreferences extends Component
{
    use WithSweetAlert;

    /**
     * @var array<string, array<string, mixed>>
     */
    public array $matrix = [];

    /**
     * @var array<string, string>
     */
    public array $channels = [];

    public function mount(UserPreferenceResolver $resolver): void
    {
        if (! Auth::check()) {
            abort(403);
        }

        $this->channels = UserPreferenceResolver::CHANNELS;
        $this->loadMatrix($resolver);
    }

    public function loadMatrix(?UserPreferenceResolver $resolver = null): void
    {
        $resolver ??= app(UserPreferenceResolver::class);
        $this->matrix = $resolver->getMatrixForUser(Auth::user());
    }

    public function togglePreference(string $category, string $channel, UserPreferenceResolver $resolver): void
    {
        if (! Auth::check()) {
            abort(403);
        }

        $user = Auth::user();
        $normalizedCategory = $resolver->normalizeCategory($category);
        $normalizedChannel = $resolver->normalizeChannel($channel);

        if ($resolver->isMandatoryCategory($normalizedCategory)) {
            $this->alertMessage(
                'warning',
                'Kategori Wajib Aktif',
                'Notifikasi keamanan (security_alert & otp) dikunci aktif demi keamanan akun dan tidak dapat dinonaktifkan.'
            );
            $this->loadMatrix($resolver);

            return;
        }

        $currentlyEnabled = $resolver->isChannelEnabled($user, $normalizedCategory, $normalizedChannel);

        try {
            $resolver->setPreference($user, $normalizedCategory, $normalizedChannel, ! $currentlyEnabled);
            $this->loadMatrix($resolver);

            $statusText = ! $currentlyEnabled ? 'diaktifkan' : 'dinonaktifkan';
            $this->alertMessage('success', 'Preferensi Diperbarui', "Saluran {$normalizedChannel} untuk {$normalizedCategory} berhasil {$statusText}.");
        } catch (InvalidArgumentException $e) {
            $this->alertMessage('warning', 'Tidak Diizinkan', $e->getMessage());
            $this->loadMatrix($resolver);
        }
    }

    public function render()
    {
        return view('livewire.account.notification-preferences')
            ->layout('layouts.base')
            ->layoutData(['title' => 'Preferensi Notifikasi']);
    }
}
