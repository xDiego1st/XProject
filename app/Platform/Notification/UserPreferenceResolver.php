<?php

declare(strict_types=1);

namespace App\Platform\Notification;

use App\Models\User;
use App\Models\UserNotificationPreference;
use InvalidArgumentException;

class UserPreferenceResolver
{
    /**
     * Critical notification categories that MUST bypass user opt-out (FR-NOT-005).
     *
     * @var array<int, string>
     */
    public const MANDATORY_CATEGORIES = [
        'security_alert',
        'otp',
    ];

    /**
     * Optional configurable categories presented to users in preferences UI.
     *
     * @var array<string, array{label: string, description: string, mandatory: bool}>
     */
    public const CATEGORY_DEFINITIONS = [
        'security_alert' => [
            'label' => 'Peringatan Keamanan Akun',
            'description' => 'Notifikasi aktivitas mencurigakan, login perangkat baru, dan perubahan kredensial.',
            'mandatory' => true,
        ],
        'otp' => [
            'label' => 'Kode Verifikasi (OTP)',
            'description' => 'Kode verifikasi satu kali untuk autentikasi, 2FA, dan pemulihan kata sandi.',
            'mandatory' => true,
        ],
        'workflow' => [
            'label' => 'Pembaruan Alur Kerja & Persetujuan',
            'description' => 'Perubahan status pengajuan, penugasan verifikasi, dan catatan persetujuan.',
            'mandatory' => false,
        ],
        'system_announcement' => [
            'label' => 'Pengumuman & Siaran Sistem',
            'description' => 'Informasi pemeliharaan, pembaruan platform, dan kampanye pengumuman resmi.',
            'mandatory' => false,
        ],
        'reminder' => [
            'label' => 'Pengingat & Tenggat Waktu',
            'description' => 'Pengingat tugas tertunda atau jadwal yang akan jatuh tempo.',
            'mandatory' => false,
        ],
    ];

    /**
     * Configurable delivery channels.
     *
     * @var array<string, string>
     */
    public const CHANNELS = [
        'in_app' => 'In-App (Lonceng)',
        'email' => 'Email',
        'whatsapp' => 'WhatsApp',
    ];

    public function isMandatoryCategory(string $category): bool
    {
        return in_array($this->normalizeCategory($category), self::MANDATORY_CATEGORIES, true);
    }

    public function normalizeCategory(string $category): string
    {
        return strtolower(trim($category));
    }

    public function normalizeChannel(string $channel): string
    {
        return match (strtolower(trim($channel))) {
            'wa' => 'whatsapp',
            'mail' => 'email',
            default => strtolower(trim($channel)),
        };
    }

    /**
     * Determine if a channel is enabled for a user and category.
     * Critical categories ('security_alert', 'otp') ALWAYS return true.
     */
    public function isChannelEnabled(User $user, string $category, string $channel): bool
    {
        $normalizedCategory = $this->normalizeCategory($category);
        if ($this->isMandatoryCategory($normalizedCategory)) {
            return true;
        }

        $normalizedChannel = $this->normalizeChannel($channel);

        $preference = UserNotificationPreference::query()
            ->where('user_id', $user->id)
            ->where('category', $normalizedCategory)
            ->where('channel', $normalizedChannel)
            ->first();

        return $preference ? (bool) $preference->is_enabled : true;
    }

    /**
     * Persist a user preference toggle. Mandatory categories cannot be opted out.
     */
    public function setPreference(User $user, string $category, string $channel, bool $enabled): UserNotificationPreference
    {
        $normalizedCategory = $this->normalizeCategory($category);
        $normalizedChannel = $this->normalizeChannel($channel);

        if ($this->isMandatoryCategory($normalizedCategory) && ! $enabled) {
            throw new InvalidArgumentException("Kategori notifikasi '{$normalizedCategory}' bersifat wajib aktif dan tidak dapat dinonaktifkan.");
        }

        return UserNotificationPreference::updateOrCreate(
            [
                'user_id' => $user->id,
                'category' => $normalizedCategory,
                'channel' => $normalizedChannel,
            ],
            [
                'is_enabled' => $this->isMandatoryCategory($normalizedCategory) ? true : $enabled,
            ]
        );
    }

    /**
     * Build a full preference matrix for UI display.
     *
     * @return array<string, array{
     *     category: string,
     *     label: string,
     *     description: string,
     *     mandatory: bool,
     *     channels: array<string, bool>
     * }>
     */
    public function getMatrixForUser(User $user): array
    {
        $stored = UserNotificationPreference::query()
            ->where('user_id', $user->id)
            ->get()
            ->keyBy(static fn (UserNotificationPreference $p): string => $p->category.':'.$p->channel);

        $matrix = [];

        foreach (self::CATEGORY_DEFINITIONS as $category => $meta) {
            $channels = [];
            foreach (array_keys(self::CHANNELS) as $channel) {
                if ($meta['mandatory']) {
                    $channels[$channel] = true;

                    continue;
                }

                $record = $stored->get("{$category}:{$channel}");
                $channels[$channel] = $record ? (bool) $record->is_enabled : true;
            }

            $matrix[$category] = [
                'category' => $category,
                'label' => $meta['label'],
                'description' => $meta['description'],
                'mandatory' => $meta['mandatory'],
                'channels' => $channels,
            ];
        }

        return $matrix;
    }
}
