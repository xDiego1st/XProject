<?php

declare(strict_types=1);

namespace App\Livewire\Platform\Announcements;

use App\Models\Role;
use App\Platform\Announcements\SystemAnnouncement;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\Security\UrlSafetyValidator;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Traits\WithCustomPagination;
use App\Traits\WithTableFilter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class AnnouncementManager extends Component
{
    use WithCustomPagination;
    use WithProgressiveDeferredLoad;
    use WithTableFilter;

    public string $search = '';

    public string $filter_severity = '';

    public bool $showFormModal = false;

    public ?int $editingId = null;

    public string $title = '';

    public string $body = '';

    public string $severity = 'info';

    /** @var array<int, string> */
    public array $targetRoles = [];

    public string $startsAt = '';

    public string $endsAt = '';

    public bool $isDismissible = true;

    public bool $isActive = true;

    public string $actionLabel = '';

    public string $actionUrl = '';

    public function mount(): void
    {
        if (Gate::denies('viewAny', SystemAnnouncement::class)) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses Announcement Center.');
        }

        $this->mountWithProgressiveDeferredLoad();
    }

    protected function filterDefinitions(): array
    {
        return [
            'filter_severity' => ['field' => 'severity', 'operator' => 'exact'],
        ];
    }

    public function filterFields(): array
    {
        return [
            [
                'key' => 'filter_severity',
                'label' => 'Severity',
                'type' => 'select',
                'options' => 'severityOptions',
                'placeholder' => 'Semua Severity',
                'col' => 'col-md-4',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function getSeverityOptionsProperty(): array
    {
        return [
            'info' => 'Info (Biru)',
            'success' => 'Success (Hijau)',
            'warning' => 'Warning (Kuning)',
            'danger' => 'Critical / Danger (Merah)',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function getRoleOptionsProperty(): array
    {
        if (! Schema::hasTable('roles')) {
            return [];
        }

        return Role::query()->orderByDesc('level')->orderBy('name')->pluck('name', 'name')->all();
    }

    public function openCreateModal(): void
    {
        if (Gate::denies('create', SystemAnnouncement::class)) {
            abort(403);
        }

        $this->reset([
            'editingId',
            'title',
            'body',
            'targetRoles',
            'startsAt',
            'endsAt',
            'actionLabel',
            'actionUrl',
        ]);
        $this->severity = 'info';
        $this->isDismissible = true;
        $this->isActive = true;
        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function openEditModal(int $id): void
    {
        $record = SystemAnnouncement::query()->findOrFail($id);
        if (Gate::denies('update', $record)) {
            abort(403);
        }

        $this->editingId = $record->id;
        $this->title = (string) $record->title;
        $this->body = (string) $record->body;
        $this->severity = (string) $record->severity;
        $this->targetRoles = array_values(array_filter(array_map('strval', (array) ($record->target_roles ?? []))));
        $this->startsAt = $record->starts_at ? $record->starts_at->format('Y-m-d\TH:i') : '';
        $this->endsAt = $record->ends_at ? $record->ends_at->format('Y-m-d\TH:i') : '';
        $this->isDismissible = (bool) $record->is_dismissible;
        $this->isActive = (bool) $record->is_active;
        $this->actionLabel = (string) ($record->action_label ?? '');
        $this->actionUrl = (string) ($record->action_url ?? '');
        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function closeFormModal(): void
    {
        $this->showFormModal = false;
        $this->resetValidation();
    }

    public function save(): void
    {
        $record = $this->editingId ? SystemAnnouncement::query()->findOrFail($this->editingId) : null;

        if ($record) {
            if (Gate::denies('update', $record)) {
                abort(403);
            }
        } elseif (Gate::denies('create', SystemAnnouncement::class)) {
            abort(403);
        }

        $this->validate([
            'title' => ['required', 'string', 'min:3', 'max:180'],
            'body' => ['required', 'string', 'min:5', 'max:3000'],
            'severity' => ['required', 'in:info,success,warning,danger'],
            'targetRoles' => ['array'],
            'targetRoles.*' => ['string', 'exists:roles,name'],
            'startsAt' => ['nullable', 'date'],
            'endsAt' => ['nullable', 'date', 'after_or_equal:startsAt'],
            'actionLabel' => ['nullable', 'string', 'max:80'],
            'actionUrl' => ['nullable', 'string', 'max:500'],
        ]);

        $cleanUrl = trim($this->actionUrl);
        if ($cleanUrl !== '' && ! UrlSafetyValidator::isInternalSafeUrl($cleanUrl) && ! UrlSafetyValidator::isSafeExternalUrl($cleanUrl)) {
            $this->addError('actionUrl', 'URL aksi tidak aman atau tidak valid.');

            return;
        }

        $payload = [
            'title' => trim($this->title),
            'body' => trim($this->body),
            'severity' => $this->severity,
            'target_roles' => $this->targetRoles !== [] ? array_values(array_unique($this->targetRoles)) : null,
            'starts_at' => trim($this->startsAt) !== '' ? Carbon::parse($this->startsAt) : null,
            'ends_at' => trim($this->endsAt) !== '' ? Carbon::parse($this->endsAt) : null,
            'is_dismissible' => $this->isDismissible,
            'is_active' => $this->isActive,
            'action_label' => trim($this->actionLabel) !== '' ? trim($this->actionLabel) : null,
            'action_url' => $cleanUrl !== '' ? $cleanUrl : null,
        ];

        if ($record) {
            $record->update($payload);
            UnifiedAuditLogger::record(
                stream: SystemAuditLog::STREAM_SYSTEM,
                action: 'announcement.updated',
                subject: $record,
                newValues: ['title' => $record->title, 'severity' => $record->severity, 'is_active' => $record->is_active],
                module: 'announcements',
            );
            $msg = 'Pengumuman berhasil diperbarui.';
        } else {
            $payload['created_by'] = Auth::id();
            $created = SystemAnnouncement::query()->create($payload);
            UnifiedAuditLogger::record(
                stream: SystemAuditLog::STREAM_SYSTEM,
                action: 'announcement.created',
                subject: $created,
                newValues: ['title' => $created->title, 'severity' => $created->severity, 'is_active' => $created->is_active],
                module: 'announcements',
            );
            $msg = 'Pengumuman baru berhasil dipublikasikan.';
        }

        $this->closeFormModal();
        $this->dispatch('sweet-alert', icon: 'success', title: 'Berhasil', text: $msg);
    }

    public function toggleActive(int $id): void
    {
        $record = SystemAnnouncement::query()->findOrFail($id);
        if (Gate::denies('update', $record)) {
            abort(403);
        }

        $record->is_active = ! $record->is_active;
        $record->save();

        $this->dispatch('sweet-alert', icon: 'success', title: 'Status Diubah', text: $record->is_active ? 'Pengumuman diaktifkan.' : 'Pengumuman dinonaktifkan.');
    }

    public function deleteAnnouncement(int $id): void
    {
        $record = SystemAnnouncement::query()->findOrFail($id);
        if (Gate::denies('delete', $record)) {
            abort(403);
        }

        $title = $record->title;
        $record->delete();

        UnifiedAuditLogger::record(
            stream: SystemAuditLog::STREAM_SYSTEM,
            action: 'announcement.deleted',
            metadata: ['title' => $title],
            module: 'announcements',
            severity: 'warning',
        );

        $this->dispatch('sweet-alert', icon: 'success', title: 'Terhapus', text: "Pengumuman '{$title}' telah dihapus.");
    }

    public function search()
    {
        $query = SystemAnnouncement::query()->with('creator');

        if ($this->search !== '') {
            $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $term = "%{$this->search}%";
            $query->where(static function ($q) use ($likeOp, $term): void {
                $q->where('title', $likeOp, $term)
                    ->orWhere('body', $likeOp, $term);
            });
        }

        $this->applyFilters($query);

        return $query->orderBy('created_at', $this->order);
    }

    public function render()
    {
        $hasTable = Schema::hasTable('system_announcements');
        $stats = ['total' => 0, 'active' => 0, 'scheduled' => 0, 'critical' => 0];
        $records = null;

        if ($this->readyToLoad && $hasTable) {
            $now = now()->toDateTimeString();
            $row = SystemAnnouncement::query()
                ->selectRaw(
                    "COUNT(*) as total, SUM(CASE WHEN is_active = true AND (starts_at IS NULL OR starts_at <= ?) AND (ends_at IS NULL OR ends_at >= ?) THEN 1 ELSE 0 END) as live_cnt, SUM(CASE WHEN is_active = true AND starts_at IS NOT NULL AND starts_at > ? THEN 1 ELSE 0 END) as scheduled_cnt, SUM(CASE WHEN severity = 'danger' AND is_active = true THEN 1 ELSE 0 END) as critical_cnt",
                    [$now, $now, $now]
                )
                ->first();

            $stats = [
                'total' => (int) ($row->total ?? 0),
                'active' => (int) ($row->live_cnt ?? 0),
                'scheduled' => (int) ($row->scheduled_cnt ?? 0),
                'critical' => (int) ($row->critical_cnt ?? 0),
            ];

            $records = $this->search()->paginate($this->perPage);
        }

        return view('livewire.platform.announcements.announcement-manager', [
            'records' => $records,
            'stats' => $stats,
            'canManage' => Gate::allows('create', SystemAnnouncement::class),
        ])->layout('layouts.base')->layoutData(['title' => 'Announcement Center']);
    }
}
