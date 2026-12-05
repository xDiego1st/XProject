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

    protected const CACHE_VERSION_KEY = 'status_registry_version';

    protected const CACHE_TTL = 3600;  // 60 menit

    /**
     * Ambil semua status dari cache atau DB.
     */
    public function all(): Collection
    {
        $fetchUnique = fn () => FormStatus::orderBy('form_id', 'asc')
            ->orderBy('order', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->unique(fn ($s) => strtoupper(trim($s->key)))
            ->values();

        $version = (int) Cache::get(self::CACHE_VERSION_KEY, 1);
        $cacheKey = self::CACHE_KEY_PREFIX.$version;

        $data = Cache::remember($cacheKey, self::CACHE_TTL, $fetchUnique);

        if (! $data instanceof Collection) {
            Cache::forget($cacheKey);

            return $fetchUnique();
        }

        return $data;
    }

    /**
     * Ambil konfigurasi satu status berdasarkan key-nya dan form_id spesifik.
     * Pencarian bersifat case-insensitive.
     *
     * @return array{label: string, description: string, color: string, icon: string, category: string|null}
     */
    public function getConfig(string $key, ?int $formId = null): array
    {
        $upper = strtoupper(trim($key));

        $record = null;
        if ($formId) {
            $record = FormStatus::where('form_id', $formId)
                ->whereRaw('UPPER(key) = ?', [$upper])
                ->first();
        }

        if (! $record) {
            $record = $this->all()->first(
                fn ($s) => strtoupper($s->key) === $upper
            );
        }

        if ($record) {
            $color = $record->color ?? 'secondary';
            if (! str_starts_with($color, 'bg-')) {
                $color = 'bg-'.$color;
            }

            return [
                'label' => $record->label,
                'description' => $record->desc ?? 'Status pengajuan: '.$record->label,
                'color' => $color,
                'icon' => $record->icon ?: 'fas fa-info-circle',
                'category' => $record->category,
            ];
        }

        // Fallback ke default statuses jika tidak ada di DB
        foreach (StatusHelper::getDefaultStatuses() as $def) {
            if (strtoupper($def['key']) === $upper) {
                $color = $def['color'] ?? 'secondary';
                if (! str_starts_with($color, 'bg-')) {
                    $color = 'bg-'.$color;
                }

                return [
                    'label' => $def['label'],
                    'description' => $def['desc'] ?? ('Status pengajuan: '.$def['label']),
                    'color' => $color,
                    'icon' => $def['icon'] ?: 'fas fa-info-circle',
                    'category' => $def['category'] ?? null,
                ];
            }
        }

        // Fallback default jika status tidak ditemukan di DB
        return [
            'label' => strtoupper(str_replace('_', ' ', $key)),
            'description' => 'Status pengajuan diperbarui ke '.strtoupper(str_replace('_', ' ', $key)),
            'color' => 'bg-secondary',
            'icon' => 'fas fa-info-circle',
            'category' => null,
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
        return $this
            ->all()
            ->filter(fn ($s) => strtolower($s->category ?? '') === strtolower($category))
            ->pluck('key')
            ->map(fn ($k) => strtoupper($k))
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
            ->filter(fn ($s) => in_array(strtolower($s->category ?? ''), ['cancel', 'selesai']))
            ->pluck('key')
            ->map(fn ($k) => strtoupper($k))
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
            ->filter(fn ($s) => strtolower($s->category ?? '') !== 'cancel')
            ->pluck('key')
            ->map(fn ($k) => strtoupper($k))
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
    }
}
