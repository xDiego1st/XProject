<?php

declare(strict_types=1);

namespace App\Livewire\Extensions\ShortUrls;

use App\Models\ShortUrl;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Services\ShortUrlService;
use App\Traits\WithCustomPagination;
use App\Traits\WithTableFilter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Component;

class ShortUrlManager extends Component
{
    use WithCustomPagination;
    use WithProgressiveDeferredLoad;
    use WithTableFilter;

    public string $search = '';

    public string $filter_status = '';

    public bool $showFormModal = false;

    public ?int $editingId = null;

    public string $originalUrl = '';

    public string $customCode = '';

    public string $expiresAt = '';

    public function mount(): void
    {
        if (Gate::denies('viewAny', ShortUrl::class)) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses Manajemen Short URL.');
        }

        $this->mountWithProgressiveDeferredLoad();
    }

    protected function filterDefinitions(): array
    {
        return [
            'filter_status' => [
                'type' => 'callback',
                'callback' => function ($query, $value): void {
                    if ($value === 'active') {
                        $query->active();
                    } elseif ($value === 'expired') {
                        $query->whereNotNull('expires_at')->where('expires_at', '<=', now());
                    }
                },
            ],
        ];
    }

    public function filterFields(): array
    {
        return [
            [
                'key' => 'filter_status',
                'label' => 'Status Tautan',
                'type' => 'select',
                'options' => 'statusOptions',
                'placeholder' => 'Semua Status',
                'col' => 'col-md-4',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function getStatusOptionsProperty(): array
    {
        return [
            'active' => 'Aktif',
            'expired' => 'Kedaluwarsa / Non-Aktif',
        ];
    }

    public function openCreateModal(): void
    {
        if (Gate::denies('create', ShortUrl::class)) {
            abort(403);
        }

        $this->reset(['editingId', 'originalUrl', 'customCode', 'expiresAt']);
        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function openEditModal(int $id): void
    {
        $record = ShortUrl::query()->findOrFail($id);
        if (Gate::denies('update', $record)) {
            abort(403);
        }

        $this->editingId = $record->id;
        $this->originalUrl = (string) $record->original_url;
        $this->customCode = (string) $record->code;
        $this->expiresAt = $record->expires_at ? $record->expires_at->format('Y-m-d\TH:i') : '';
        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function closeFormModal(): void
    {
        $this->showFormModal = false;
        $this->reset(['editingId', 'originalUrl', 'customCode', 'expiresAt']);
        $this->resetValidation();
    }

    public function save(): void
    {
        $record = $this->editingId ? ShortUrl::query()->findOrFail($this->editingId) : null;

        if ($record) {
            if (Gate::denies('update', $record)) {
                abort(403);
            }
        } elseif (Gate::denies('create', ShortUrl::class)) {
            abort(403);
        }

        $uniqueRule = $record
            ? 'unique:short_urls,code,'.$record->id
            : 'unique:short_urls,code';

        $this->validate([
            'originalUrl' => ['required', 'string', 'max:2048'],
            'customCode' => ['nullable', 'string', 'min:3', 'max:32', 'regex:/^[A-Za-z0-9_-]+$/', $uniqueRule],
            'expiresAt' => ['nullable', 'date'],
        ], [
            'originalUrl.required' => 'URL tujuan wajib diisi.',
            'customCode.regex' => 'Kode pendek hanya boleh berisi huruf, angka, tanda hubung (-), atau garis bawah (_).',
            'customCode.unique' => 'Kode pendek tersebut sudah digunakan.',
        ]);

        $normalizedUrl = trim($this->originalUrl);
        if (! ShortUrlService::isSafeTargetUrl($normalizedUrl)) {
            $this->addError('originalUrl', 'URL tujuan ditolak oleh kebijakan keamanan SSRF/XSS (hanya HTTP/HTTPS publik atau path internal aman).');

            return;
        }

        $code = trim($this->customCode);
        if ($code === '') {
            $code = Str::random(6);
            while (ShortUrl::query()->where('code', $code)->exists()) {
                $code = Str::random(6);
            }
        }

        $expires = trim($this->expiresAt) !== '' ? Carbon::parse($this->expiresAt) : null;

        if ($record) {
            $old = ['code' => $record->code, 'original_url' => $record->original_url, 'expires_at' => $record->expires_at?->toIso8601String()];
            $record->update([
                'code' => $code,
                'original_url' => $normalizedUrl,
                'expires_at' => $expires,
            ]);

            UnifiedAuditLogger::record(
                stream: SystemAuditLog::STREAM_SYSTEM,
                action: 'short_url.updated',
                subject: $record,
                oldValues: $old,
                newValues: ['code' => $code, 'original_url' => $normalizedUrl, 'expires_at' => $expires?->toIso8601String()],
                module: 'short_urls',
            );
            $msg = "Short URL /s/{$code} berhasil diperbarui.";
        } else {
            $created = ShortUrl::query()->create([
                'code' => $code,
                'original_url' => $normalizedUrl,
                'clicks_count' => 0,
                'created_by' => Auth::id(),
                'expires_at' => $expires,
            ]);

            UnifiedAuditLogger::record(
                stream: SystemAuditLog::STREAM_SYSTEM,
                action: 'short_url.created',
                subject: $created,
                newValues: ['code' => $code, 'original_url' => $normalizedUrl, 'expires_at' => $expires?->toIso8601String()],
                module: 'short_urls',
            );
            $msg = "Short URL /s/{$code} berhasil dibuat.";
        }

        $this->closeFormModal();
        $this->dispatch('sweet-alert', icon: 'success', title: 'Berhasil', text: $msg);
    }

    public function toggleExpiration(int $id): void
    {
        $record = ShortUrl::query()->findOrFail($id);
        if (Gate::denies('update', $record)) {
            abort(403);
        }

        $wasExpired = $record->isExpired();
        $record->expires_at = $wasExpired ? null : now()->subMinute();
        $record->save();

        UnifiedAuditLogger::record(
            stream: SystemAuditLog::STREAM_SYSTEM,
            action: $wasExpired ? 'short_url.reactivated' : 'short_url.expired',
            subject: $record,
            module: 'short_urls',
        );

        $this->dispatch('sweet-alert', icon: 'success', title: 'Status Diperbarui', text: $wasExpired ? "Tautan /s/{$record->code} diaktifkan kembali." : "Tautan /s/{$record->code} dinonaktifkan.");
    }

    public function deleteShortUrl(int $id): void
    {
        $record = ShortUrl::query()->findOrFail($id);
        if (Gate::denies('delete', $record)) {
            abort(403);
        }

        $code = $record->code;
        $record->delete();

        UnifiedAuditLogger::record(
            stream: SystemAuditLog::STREAM_SYSTEM,
            action: 'short_url.deleted',
            metadata: ['code' => $code, 'description' => "Menghapus short URL /s/{$code}."],
            module: 'short_urls',
            severity: 'warning',
        );

        $this->dispatch('sweet-alert', icon: 'success', title: 'Terhapus', text: "Short URL /s/{$code} telah dihapus.");
    }

    public function search()
    {
        $query = ShortUrl::query()->with('creator');

        if ($this->search !== '') {
            $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $term = "%{$this->search}%";
            $query->where(function ($q) use ($likeOp, $term): void {
                $q->where('code', $likeOp, $term)
                    ->orWhere('original_url', $likeOp, $term);
            });
        }

        $this->applyFilters($query);

        return $query->orderBy('created_at', $this->order);
    }

    public function render()
    {
        $hasTable = Schema::hasTable('short_urls');
        $stats = ['total' => 0, 'active' => 0, 'expired' => 0, 'clicks' => 0];
        $records = null;

        if ($this->readyToLoad && $hasTable) {
            $now = now()->toDateTimeString();
            $row = ShortUrl::query()
                ->selectRaw(
                    'COUNT(*) as total, SUM(CASE WHEN expires_at IS NULL OR expires_at > ? THEN 1 ELSE 0 END) as active_cnt, SUM(CASE WHEN expires_at IS NOT NULL AND expires_at <= ? THEN 1 ELSE 0 END) as expired_cnt, COALESCE(SUM(clicks_count), 0) as total_clicks',
                    [$now, $now]
                )
                ->first();

            $stats = [
                'total' => (int) ($row->total ?? 0),
                'active' => (int) ($row->active_cnt ?? 0),
                'expired' => (int) ($row->expired_cnt ?? 0),
                'clicks' => (int) ($row->total_clicks ?? 0),
            ];

            $records = $this->search()->paginate($this->perPage);
        }

        return view('livewire.extensions.short-urls.short-url-manager', [
            'records' => $records,
            'stats' => $stats,
            'canManage' => Gate::allows('create', ShortUrl::class),
        ])->layout('layouts.base')->layoutData(['title' => 'Manajemen Short URL']);
    }
}
