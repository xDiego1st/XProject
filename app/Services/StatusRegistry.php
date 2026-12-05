<?php

namespace App\Services;

use App\Helpers\StatusHelper;
use App\Models\DinamisForm\FormStatus;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * StatusRegistry
 *
 * Sumber kebenaran tunggal untuk semua status pengajuan.
 * Mengambil data dari tabel `form_statuses` (dinamis) dengan caching.
 *
 * Cara pakai:
 *   app(StatusRegistry::class)->getKeysForCategory('diproses')
 *   atau via helper StatusHelper::keysForCategory('cancel')
 */
class StatusRegistry
{
    protected const CACHE_KEY_PREFIX = 'status_registry_all:v';

    protected const CACHE_FORM_KEY_PREFIX = 'status_registry_form:';

    protected const CACHE_VERSION_KEY = 'status_registry_version';

    protected const CACHE_TTL = 3600;  // 60 menit

    protected ?Collection $memoizedAll = null;

    /**
     * @var array<string, array<string, mixed>>
     */
    protected array $memoizedAllConfigs = [];

    /**
     * @var array<int, array<string, array<string, mixed>>>
     */
    protected array $memoizedFormConfigs = [];

    /**
     * @var array<string, array<string, mixed>>|null
     */
    protected ?array $memoizedDefaultConfigs = null;

    protected ?int $memoizedVersion = null;

    protected ?object $memoizedRequest = null;

    /**
     * Ambil semua status dari cache atau DB.
     */
    public function all(): Collection
    {
        $version = $this->resolveVersion();

        if ($this->memoizedAll instanceof Collection && $this->memoizedVersion === $version) {
            return $this->memoizedAll;
        }

        $fetchUnique = static fn (): Collection => FormStatus::orderBy('form_id', 'asc')
            ->orderBy('order', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->unique(static fn ($s): string => strtoupper(trim((string) $s->key)))
            ->values();

        $cacheKey = self::CACHE_KEY_PREFIX.$version;
        $data = Cache::remember($cacheKey, self::CACHE_TTL, $fetchUnique);

        if (! $data instanceof Collection) {
            Cache::forget($cacheKey);
            $data = $fetchUnique();
            Cache::put($cacheKey, $data, self::CACHE_TTL);
        }

        $this->memoizedVersion = $version;
        $this->memoizedAll = $data;
        $this->memoizedAllConfigs = [];

        foreach ($data as $record) {
            $upper = strtoupper(trim((string) $record->key));
            if ($upper !== '' && ! isset($this->memoizedAllConfigs[$upper])) {
                $this->memoizedAllConfigs[$upper] = $this->formatRecordConfig($record);
            }
        }

        return $data;
    }

    /**
     * Cek cepat apakah suatu form memiliki status SOP kustom di `form_statuses`.
     */
    public function hasFormStatuses(int $formId): bool
    {
        if ($formId <= 0) {
            return false;
        }

        return $this->getFormConfigMap($formId) !== [];
    }

    public function getVersion(): int
    {
        return $this->resolveVersion();
    }

    /**
     * Ambil konfigurasi satu status berdasarkan key-nya dan form_id spesifik.
     * Pencarian bersifat case-insensitive.
     *
     * @return array<string, mixed>
     */
    public function getConfig(string $key, ?int $formId = null): array
    {
        $upper = strtoupper(trim($key));

        if ($formId !== null && $formId > 0) {
            $formConfigs = $this->getFormConfigMap($formId);
            if (isset($formConfigs[$upper])) {
                return $formConfigs[$upper];
            }
        }

        $this->all();
        if (isset($this->memoizedAllConfigs[$upper])) {
            return $this->memoizedAllConfigs[$upper];
        }

        $defaults = $this->getDefaultConfigMap();
        if (isset($defaults[$upper])) {
            return $defaults[$upper];
        }

        // Fallback default jika status tidak ditemukan di DB
        $normalizedLabel = strtoupper(str_replace('_', ' ', $key));

        return [
            'label' => $normalizedLabel,
            'description' => 'Status pengajuan diperbarui ke '.$normalizedLabel,
            'color' => 'bg-secondary',
            'icon' => 'fas fa-info-circle',
            'category' => null,
            'sla_hours' => null,
            'allowed_roles' => [],
            'allowed_from_keys' => [],
            'requires_note' => false,
            'allow_requester' => false,
            'allow_revision' => false,
            'notify_applicant' => true,
        ];
    }

    /**
     * Ambil semua key status untuk category tertentu.
     * Key dikembalikan dalam UPPERCASE.
     *
     * @param  string  $category  diajukan | diproses | selesai | cancel
     * @return array<string>
     */
    public function getKeysForCategory(string $category): array
    {
        $target = strtolower($category);

        return $this
            ->all()
            ->filter(static fn ($s): bool => strtolower((string) ($s->category ?? '')) === $target)
            ->pluck('key')
            ->map(static fn ($k): string => strtoupper((string) $k))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Key status terminal (tidak dapat diproses lagi).
     * Category: selesai (PEMBAYARAN_LUNAS) + cancel (DIBATALKAN, DITOLAK)
     */
    public function getTerminalKeys(): array
    {
        return $this
            ->all()
            ->filter(static fn ($s): bool => in_array(strtolower((string) ($s->category ?? '')), ['cancel', 'selesai'], true))
            ->pluck('key')
            ->map(static fn ($k): string => strtoupper((string) $k))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Key status yang dianggap "aktif" (bukan cancel).
     */
    public function getActiveKeys(): array
    {
        return $this
            ->all()
            ->filter(static fn ($s): bool => strtolower((string) ($s->category ?? '')) !== 'cancel')
            ->pluck('key')
            ->map(static fn ($k): string => strtoupper((string) $k))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Key status yang dianggap "selesai" (final positif).
     */
    public function getFinishedKeys(): array
    {
        return $this->getKeysForCategory('selesai');
    }

    /**
     * Key status cancel (dibatalkan/ditolak).
     */
    public function getCancelKeys(): array
    {
        return $this->getKeysForCategory('cancel');
    }

    /**
     * Invalidate cache using versioned cache keys. Dipanggil setelah create/update/delete FormStatus.
     */
    public function flush(): void
    {
        $version = (int) Cache::get(self::CACHE_VERSION_KEY, 1);
        Cache::forget(self::CACHE_KEY_PREFIX.$version);
        Cache::forever(self::CACHE_VERSION_KEY, $version + 1);

        $this->clearInMemoryCache();
    }

    protected function resolveVersion(): int
    {
        $currentRequest = app()->bound('request') ? app('request') : null;

        if ($this->memoizedVersion !== null && $this->memoizedRequest === $currentRequest) {
            return $this->memoizedVersion;
        }

        if ($this->memoizedRequest !== $currentRequest) {
            $this->clearInMemoryCache();
            $this->memoizedRequest = $currentRequest;
        }

        $version = (int) Cache::get(self::CACHE_VERSION_KEY, 1);
        if ($this->memoizedVersion !== null && $this->memoizedVersion !== $version) {
            $this->clearInMemoryCache();
        }

        $this->memoizedVersion = $version;

        return $version;
    }

    protected function clearInMemoryCache(): void
    {
        $this->memoizedAll = null;
        $this->memoizedAllConfigs = [];
        $this->memoizedFormConfigs = [];
        $this->memoizedVersion = null;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    protected function getFormConfigMap(int $formId): array
    {
        $version = $this->resolveVersion();

        if (isset($this->memoizedFormConfigs[$formId])) {
            return $this->memoizedFormConfigs[$formId];
        }

        $cacheKey = self::CACHE_FORM_KEY_PREFIX.$formId.':v'.$version;

        $map = Cache::remember($cacheKey, self::CACHE_TTL, function () use ($formId): array {
            $records = FormStatus::query()
                ->where('form_id', $formId)
                ->orderBy('order', 'asc')
                ->orderBy('id', 'asc')
                ->get();

            $built = [];
            foreach ($records as $record) {
                $upper = strtoupper(trim((string) $record->key));
                if ($upper !== '' && ! isset($built[$upper])) {
                    $built[$upper] = $this->formatRecordConfig($record);
                }
            }

            return $built;
        });

        if (! is_array($map)) {
            Cache::forget($cacheKey);
            $map = [];
        }

        $this->memoizedFormConfigs[$formId] = $map;

        return $map;
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRecordConfig(FormStatus $record): array
    {
        $color = $record->color ?? 'secondary';
        if (! str_starts_with($color, 'bg-')) {
            $color = 'bg-'.$color;
        }

        $cleanRoles = is_array($record->allowed_roles)
            ? array_values(array_filter(
                array_map(static fn ($r): string => trim((string) $r), $record->allowed_roles),
                static fn (string $r): bool => $r !== '' && strtoupper($r) !== 'SUPER-ADMIN'
            ))
            : [];

        $cleanFromKeys = is_array($record->allowed_from_keys ?? null)
            ? array_values(array_filter(
                array_map(static fn ($k): string => strtoupper(trim((string) $k)), $record->allowed_from_keys),
                static fn (string $k): bool => $k !== ''
            ))
            : [];

        return [
            'label' => $record->label,
            'description' => $record->desc ?? 'Status pengajuan: '.$record->label,
            'color' => $color,
            'icon' => $record->icon ?: 'fas fa-info-circle',
            'category' => $record->category,
            'sla_hours' => $record->sla_hours !== null ? (int) $record->sla_hours : null,
            'allowed_roles' => $cleanRoles,
            'allowed_from_keys' => $cleanFromKeys,
            'requires_note' => (bool) ($record->requires_note ?? false),
            'allow_requester' => (bool) ($record->allow_requester ?? false),
            'allow_revision' => (bool) ($record->allow_revision ?? false),
            'notify_applicant' => (bool) ($record->notify_applicant ?? true),
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    protected function getDefaultConfigMap(): array
    {
        if ($this->memoizedDefaultConfigs !== null) {
            return $this->memoizedDefaultConfigs;
        }

        $map = [];
        foreach (StatusHelper::getDefaultStatuses() as $def) {
            $upper = strtoupper((string) $def['key']);
            $color = $def['color'] ?? 'secondary';
            if (! str_starts_with($color, 'bg-')) {
                $color = 'bg-'.$color;
            }

            $map[$upper] = [
                'label' => $def['label'],
                'description' => $def['desc'] ?? ('Status pengajuan: '.$def['label']),
                'color' => $color,
                'icon' => $def['icon'] ?: 'fas fa-info-circle',
                'category' => $def['category'] ?? null,
                'sla_hours' => isset($def['sla_hours']) ? (int) $def['sla_hours'] : null,
                'allowed_roles' => is_array($def['allowed_roles'] ?? null) ? array_values($def['allowed_roles']) : [],
                'allowed_from_keys' => is_array($def['allowed_from_keys'] ?? null) ? array_values($def['allowed_from_keys']) : [],
                'requires_note' => (bool) ($def['requires_note'] ?? false),
                'allow_requester' => (bool) ($def['allow_requester'] ?? false),
                'allow_revision' => (bool) ($def['allow_revision'] ?? false),
                'notify_applicant' => (bool) ($def['notify_applicant'] ?? true),
            ];
        }

        $this->memoizedDefaultConfigs = $map;

        return $map;
    }
}
