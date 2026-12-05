<?php

declare(strict_types=1);

namespace App\Livewire\Page\Login;

use App\Models\Notification;
use App\Models\NotificationUserRead;
use App\Models\User;
use App\Platform\UI\Traits\WithCustomPagination;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Platform\UI\Traits\WithTableFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Spatie\Permission\Models\Role;

class PageNotifikasiList extends Component
{
    use WithCustomPagination, WithProgressiveDeferredLoad, WithTableFilter;

    #[Locked]
    public ?int $notificationId = null;

    public bool $modalFormVisible = false;

    #[Locked]
    public ?int $ids = null;

    public array $formdata = [];

    public array $field_details = [];

    // Filter properties (explicitly declared for PHP 8.5 compliance)
    public string $filter_type = '';

    public string $filter_date = '';

    public array $typeOptions = [];

    public string $quickFilter = 'all';

    public string $scopeMode = 'all'; // 'all' | 'personal' (khusus SUPER-ADMIN)

    protected $rules = [
        'formdata.notifikasi.title' => 'required|string|max:255',
        'formdata.notifikasi.keterangan' => 'required|string',
        'formdata.notifikasi.type' => 'required|in:user,role,all,system',
        'formdata.notifikasi.url' => 'nullable|string|max:500',
        'formdata.notifikasi.user_ids' => 'nullable|array',
        'formdata.notifikasi.user_ids.*' => 'exists:users,id',
        'formdata.notifikasi.roles' => 'nullable|array',
        'formdata.notifikasi.roles.*' => 'exists:roles,name',
    ];

    public function mount(): void
    {
        $this->bulkModel = Notification::class;
        $this->sortColumn = 'created_at';
        $this->sortDirection = 'desc';

        $this->typeOptions = [
            ['value' => '', 'label' => 'Semua Tipe'],
            ['value' => 'all', 'label' => 'All (Broadcast)'],
            ['value' => 'system', 'label' => 'System'],
            ['value' => 'role', 'label' => 'Role'],
            ['value' => 'user', 'label' => 'User (Private)'],
        ];

        $this->mountWithProgressiveDeferredLoad();
    }

    public function bulkActionLabels(): array
    {
        return [
            'mark_read' => 'Tandai Sudah Dibaca',
            'mark_unread' => 'Tandai Belum Dibaca',
            'delete' => 'Hapus Notifikasi Terpilih',
        ];
    }

    public function filterDefinitions(): array
    {
        return [
            'filter_type' => [],
            'filter_date' => [],
        ];
    }

    public function filterFields(): array
    {
        return [
            [
                'key' => 'filter_type',
                'label' => 'Tipe Notifikasi',
                'type' => 'select2',
                'options' => 'typeOptions',
                'col' => 'col-md-6',
            ],
            [
                'key' => 'filter_date',
                'label' => 'Rentang Waktu',
                'type' => 'date',
                'col' => 'col-md-6',
            ],
        ];
    }

    public function setScopeMode(string $mode): void
    {
        if (! in_array($mode, ['all', 'personal'], true)) {
            $mode = 'all';
        }

        if (! auth()->user()?->hasRole('SUPER-ADMIN')) {
            $mode = 'personal';
        }

        $this->scopeMode = $mode;
        $this->resetSelect();
        $this->resetPage();
    }

    protected function effectiveScope(): string
    {
        return (auth()->check() && auth()->user()->hasRole('SUPER-ADMIN') && $this->scopeMode === 'all')
            ? 'all'
            : 'personal';
    }

    public function setQuickFilter(string $filter): void
    {
        $this->quickFilter = in_array($filter, ['all', 'unread', 'read', 'pengajuan'], true) ? $filter : 'all';
        $this->resetSelect();
        $this->resetPage();
    }

    public function sortBy(string $column): void
    {
        $allowedColumns = ['id', 'title', 'type', 'created_at'];
        $safeColumn = in_array($column, $allowedColumns, true) ? $column : 'created_at';

        $this->resetSelect();
        if ($this->sortColumn === $safeColumn) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortColumn = $safeColumn;
            $this->sortDirection = 'asc';
        }
        $this->resetPage();
    }

    public function search(): Builder
    {
        $user = auth()->user();
        $driver = DB::connection()->getDriverName();
        $likeOp = $driver === 'pgsql' ? 'ilike' : 'like';

        $query = Notification::query()
            ->withCount('reads as total_reads')
            ->withExists(['reads as is_read' => function ($q) use ($user): void {
                $q->where('user_id', $user->id);
            }])
            ->forInbox($user, $this->effectiveScope());

        if ($this->quickFilter === 'unread') {
            $query->whereDoesntHave('reads', function ($q) use ($user): void {
                $q->where('user_id', $user->id);
            });
        } elseif ($this->quickFilter === 'read') {
            $query->whereHas('reads', function ($q) use ($user): void {
                $q->where('user_id', $user->id);
            });
        } elseif ($this->quickFilter === 'pengajuan') {
            $query->where(function ($q) use ($likeOp): void {
                $q
                    ->where('title', $likeOp, '%Pengajuan%')
                    ->orWhere('title', $likeOp, '%Layanan%')
                    ->orWhere('title', $likeOp, '%Tiket%')
                    ->orWhere('body', $likeOp, '%Pengajuan%');
            });
        }

        if (! empty($this->textSearch)) {
            $term = '%'.$this->textSearch.'%';
            $query->where(function ($q) use ($likeOp, $term): void {
                $q
                    ->where('title', $likeOp, $term)
                    ->orWhere('body', $likeOp, $term);
            });
        }

        if (! empty($this->filter_type)) {
            $query->where('type', $this->filter_type);
        }

        if (! empty($this->filter_date)) {
            $dates = explode(' to ', $this->filter_date);
            if (count($dates) === 2) {
                $query->whereBetween('created_at', [
                    trim($dates[0]).' 00:00:00',
                    trim($dates[1]).' 23:59:59',
                ]);
            } elseif (count($dates) === 1 && trim($dates[0]) !== '') {
                $query->whereBetween('created_at', [
                    trim($dates[0]).' 00:00:00',
                    trim($dates[0]).' 23:59:59',
                ]);
            }
        }

        $allowedSort = ['id', 'title', 'type', 'created_at'];
        $sortCol = in_array($this->sortColumn, $allowedSort, true) ? $this->sortColumn : 'created_at';
        $sortDir = strtolower((string) $this->sortDirection) === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($sortCol, $sortDir);
    }

    public function markSingleAsRead(int $id): void
    {
        $user = auth()->user();
        $notification = Notification::forInbox($user, $this->effectiveScope())->find($id);
        if (! $notification) {
            return;
        }

        NotificationUserRead::updateOrCreate(
            ['notification_id' => $notification->id, 'user_id' => $user->id],
            ['read_at' => now()]
        );

        $this->dispatch('update-notif-count');
        if (method_exists($this, 'alertMessage')) {
            $this->alertMessage('success', 'Berhasil', 'Notifikasi telah ditandai dibaca.');
        }
    }

    /**
     * @return array{
     *     is_pengajuan: bool,
     *     ticket_code: string|null,
     *     submission_id: string|null,
     *     detail_url: string|null,
     *     category: string,
     *     icon: string,
     *     icon_bg: string
     * }
     */
    public function getNotificationMeta(Notification $notification): array
    {
        $title = (string) ($notification->title ?? '');
        $desc = (string) ($notification->body ?? $notification->keterangan ?? '');
        $rawUrl = (string) ($notification->action_url ?? $notification->url ?? '');
        $fullText = $title.' '.$desc.' '.$rawUrl;

        $isPengajuan = false;
        $ticketCode = null;
        $submissionId = null;

        $safeUrl = Notification::resolveSafeRedirectUrl($rawUrl, '#');
        $detailUrl = ($safeUrl !== '#') ? $safeUrl : null;

        $category = 'Notifikasi';
        $icon = 'ni-bell';
        $iconBg = 'bg-primary-dim text-primary';

        if (preg_match('/(Layanan Terjadwal-\d+-[A-Z0-9]+)/i', $fullText, $matches)) {
            $ticketCode = strtoupper($matches[1]);
            $isPengajuan = true;
        } elseif (preg_match('/(TIK-[A-Z0-9\-]+)/i', $fullText, $matches)) {
            $ticketCode = strtoupper($matches[1]);
            $isPengajuan = true;
        } elseif (preg_match('/(REG-\d+-[A-Z0-9]+)/i', $fullText, $matches)) {
            $ticketCode = strtoupper($matches[1]);
            $isPengajuan = true;
        }

        if (preg_match('/[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}/i', $fullText, $uuidMatches)) {
            $submissionId = $uuidMatches[0];
        }

        $titleLower = strtolower($title);
        $notifCategory = strtolower((string) ($notification->category ?? ''));

        if ($notifCategory === 'security_alert' || $notifCategory === 'security' || str_contains($titleLower, 'keamanan')) {
            $category = 'Keamanan';
            $icon = 'ni-shield-alert';
            $iconBg = 'bg-danger-dim text-danger';
        } elseif ($isPengajuan || $notifCategory === 'workflow' || str_contains($titleLower, 'pengajuan') || str_contains($titleLower, 'tiket')) {
            $category = 'Alur Kerja / Layanan';
            $icon = 'ni-ticket';
            $iconBg = 'bg-primary-dim text-primary';
        } elseif (str_contains($titleLower, 'surat') || str_contains($titleLower, 'dokumen')) {
            $category = 'Dokumen / Surat';
            $icon = 'ni-clipboad-check';
            $iconBg = 'bg-info-dim text-info';
        } elseif (str_contains($titleLower, 'selesai')) {
            $category = 'Selesai';
            $icon = 'ni-check-circle';
            $iconBg = 'bg-success-dim text-success';
        } elseif ($notification->type === 'system') {
            $category = 'Sistem';
            $icon = 'ni-server';
            $iconBg = 'bg-warning-dim text-warning';
        }

        return [
            'is_pengajuan' => $isPengajuan,
            'ticket_code' => $ticketCode,
            'submission_id' => $submissionId,
            'detail_url' => $detailUrl,
            'category' => $category,
            'icon' => $icon,
            'icon_bg' => $iconBg,
        ];
    }

    public function openNotification(int $id): mixed
    {
        $user = auth()->user();
        $notification = Notification::forInbox($user, $this->effectiveScope())->find($id);
        if (! $notification) {
            return null;
        }

        NotificationUserRead::updateOrCreate(
            ['notification_id' => $notification->id, 'user_id' => $user->id],
            ['read_at' => now()]
        );

        $this->dispatch('update-notif-count');

        $safeUrl = Notification::resolveSafeRedirectUrl($notification->action_url ?? $notification->url, '/dashboard');
        if ($safeUrl !== '#') {
            return redirect($safeUrl);
        }

        return null;
    }

    public function resolveNotificationUrl(Notification $notification): ?string
    {
        $meta = $this->getNotificationMeta($notification);

        return $meta['detail_url'] ?? null;
    }

    public function markAllAsRead(): void
    {
        $user = auth()->user();
        $query = Notification::forInbox($user, $this->effectiveScope());

        $now = now()->toDateTimeString();
        $markedCount = 0;

        $query->whereDoesntHave('reads', static function (Builder $q) use ($user): void {
            $q->where('user_id', $user->id);
        })
            ->orderBy('id')
            ->chunkById(200, static function ($rows) use ($user, $now, &$markedCount): void {
                $inserts = [];
                foreach ($rows as $row) {
                    $inserts[] = [
                        'notification_id' => $row->id,
                        'user_id' => $user->id,
                        'read_at' => $now,
                    ];
                }

                if ($inserts !== []) {
                    NotificationUserRead::insertOrIgnore($inserts);
                    $markedCount += count($inserts);
                }
            });

        if (method_exists($this, 'alertMessage')) {
            $this->alertMessage('success', 'Berhasil', "{$markedCount} notifikasi telah ditandai dibaca.");
        }

        $this->dispatch('update-notif-count');
    }

    public function showCreateModal(): void
    {
        if (! auth()->user()->hasRole(['SUPER-ADMIN', 'ADMIN'])) {
            abort(403);
        }

        $this->resetForm();
        $this->modalFormVisible = true;
        $this->setDynamicFields();

        $this->dispatch('refreshSelectType', value: 'all');
    }

    public function customUpdatedTrigger($field): void {}

    protected function applyCreatorForcedFieldsToFormdata(): void {}

    public function updated($property, $value = null): void
    {
        if (is_string($property) && str_starts_with($property, 'formdata.notifikasi.type')) {
            $this->setDynamicFields();
        }

        if (in_array($property, ['textSearch', 'filter_type', 'filter_date', 'perPage'], true)) {
            $this->resetSelect();
        }
    }

    public function showEditModal(int $id): void
    {
        if (! auth()->user()->hasRole(['SUPER-ADMIN', 'ADMIN'])) {
            abort(403);
        }

        $this->ids = $id;
        $notif = Notification::findOrFail($id);
        $this->notificationId = $id;
        $this->formdata = [
            'notifikasi' => [
                'title' => $notif->title,
                'keterangan' => $notif->body ?? $notif->keterangan,
                'url' => $notif->action_url ?? $notif->url,
                'type' => $notif->type,
                'user_ids' => $notif->user_ids ?? [],
                'roles' => $notif->target_roles ?? [],
            ],
        ];
        $this->modalFormVisible = true;
        $this->setDynamicFields();
        $this->dispatch('refreshSelectType', value: $notif->type);
    }

    private function setDynamicFields(): void
    {
        $baseRules = [
            'type' => 'required|in:all,system,user,role',
            'title' => 'required|string|max:255',
            'keterangan' => 'required|string',
        ];

        $this->fields = [
            'Notifikasi' => [
                'description' => 'Form Notifikasi',
                'fields' => $baseRules,
            ],
        ];

        $type = $this->formdata['notifikasi']['type'] ?? 'all';

        $this->field_details = [
            'type' => [
                'label' => 'Target Audiens',
                'desc' => 'Tentukan siapa yang menerima notifikasi',
                'type' => 'select',
                'data_select' => [
                    ['value' => 'all', 'label' => 'Semua Pengguna (Broadcast)'],
                    ['value' => 'role', 'label' => 'Berdasarkan Peran (Role)'],
                    ['value' => 'user', 'label' => 'Pengguna Spesifik'],
                    ['value' => 'system', 'label' => 'Notifikasi Sistem'],
                ],
                'class' => 'mb-3 col-xxl-12 col-md-12',
                'value' => $type,
            ],
        ];

        if ($type === 'role') {
            $roles = Role::query()
                ->orderByDesc('level')
                ->get(['name'])
                ->map(static fn (Role $role): array => ['value' => $role->name, 'label' => $role->name])
                ->toArray();

            $this->field_details['roles'] = [
                'label' => 'Pilih Peran (Role)',
                'desc' => 'Notifikasi dikirim ke semua pengguna dengan peran ini',
                'type' => 'select2_multiple',
                'data_select' => $roles,
                'class' => 'mb-3 col-xxl-12 col-md-12',
            ];
            $this->fields['Notifikasi']['fields']['roles'] = 'required|array';
        } elseif ($type === 'user') {
            $users = User::query()
                ->select('id', 'name')
                ->orderBy('name')
                ->get()
                ->map(static fn (User $u): array => ['value' => $u->id, 'label' => $u->name])
                ->toArray();

            $this->field_details['user_ids'] = [
                'label' => 'Pilih Pengguna',
                'desc' => 'Pilih pengguna yang akan menerima notifikasi ini',
                'type' => 'select2_multiple',
                'data_select' => $users,
                'class' => 'mb-3 col-xxl-12 col-md-12',
            ];
            $this->fields['Notifikasi']['fields']['user_ids'] = 'required|array';
        }

        $this->field_details['title'] = [
            'label' => 'Judul Notifikasi',
            'desc' => 'Masukkan judul singkat dan jelas',
            'type' => 'text',
            'class' => 'mb-3 col-xxl-12 col-md-12',
        ];

        $this->field_details['keterangan'] = [
            'label' => 'Isi Notifikasi',
            'desc' => 'Detail pesan notifikasi',
            'type' => 'textarea',
            'class' => 'mb-3 col-xxl-12 col-md-12',
        ];

        $this->dispatch('select2:sync-values');
    }

    public function submit(): void
    {
        if (! auth()->user()->hasRole(['SUPER-ADMIN', 'ADMIN'])) {
            abort(403);
        }

        $this->validate();

        $type = (string) ($this->formdata['notifikasi']['type'] ?? 'all');
        $userIds = null;
        $targetRoles = null;

        if ($type === 'role') {
            $roles = array_values(array_filter(array_map('strval', (array) ($this->formdata['notifikasi']['roles'] ?? []))));
            $targetRoles = $roles;
            $userIds = $roles !== [] ? User::role($roles)->pluck('id')->map(static fn ($id): int => (int) $id)->toArray() : [];
        } elseif ($type === 'user') {
            $userIds = array_map('intval', (array) ($this->formdata['notifikasi']['user_ids'] ?? []));
        }

        $safeUrl = Notification::resolveSafeRedirectUrl(
            $this->formdata['notifikasi']['url'] ?? null,
            '#'
        );

        $data = [
            'title' => $this->formdata['notifikasi']['title'],
            'action_url' => $safeUrl,
            'body' => $this->formdata['notifikasi']['keterangan'],
            'type' => $type,
            'target_roles' => $targetRoles,
            'user_ids' => $userIds,
        ];

        $isEditing = (bool) $this->notificationId;

        if ($isEditing) {
            Notification::findOrFail($this->notificationId)->update($data);
        } else {
            Notification::create($data);
        }

        $this->modalFormVisible = false;
        $this->resetForm();
        if (method_exists($this, 'alertMessage')) {
            $this->alertMessage('success', 'Berhasil', $isEditing ? 'Notifikasi diperbarui' : 'Notifikasi berhasil dibuat');
        }
    }

    public function delete(int $id): void
    {
        if (! auth()->user()->hasRole(['SUPER-ADMIN', 'ADMIN'])) {
            abort(403);
        }

        Notification::findOrFail($id)->delete();
        if (method_exists($this, 'alertMessage')) {
            $this->alertMessage('success', 'Berhasil', 'Notifikasi berhasil dihapus!');
        }
    }

    public function clearAll(): void
    {
        if (! auth()->user()->hasRole(['SUPER-ADMIN', 'ADMIN'])) {
            abort(403);
        }

        NotificationUserRead::query()->delete();
        Notification::query()->delete();

        if (method_exists($this, 'alertMessage')) {
            $this->alertMessage('success', 'Berhasil', 'Semua data notifikasi berhasil dibersihkan!');
        }
        $this->dispatch('update-notif-count');
    }

    #[On('bulkAction')]
    public function bulkActionHandle(mixed $data): void
    {
        if ($data === 'ALL_MATCHING' || $this->selectAllMatching) {
            $allQuery = clone $this->search();
            if (! empty($this->excludedIds)) {
                $allQuery->whereNotIn('notifications.id', $this->excludedIds);
            }
            $ids = $allQuery->pluck('notifications.id')->map(static fn ($id): int => (int) $id)->values();
        } else {
            $ids = collect(is_array($data) ? $data : [$data])
                ->filter()
                ->map(static fn ($v): int => (int) $v)
                ->unique()
                ->values();
        }

        if ($ids->isEmpty()) {
            if (method_exists($this, 'alertMessage')) {
                $this->alertMessage('warning', 'Info', 'Tidak ada data yang dipilih.', 2000);
            }

            return;
        }

        $user = auth()->user();

        if ($this->bulkAction === 'mark_read') {
            $now = now()->toDateTimeString();
            $visibleIdsQuery = Notification::forInbox($user, $this->effectiveScope())->whereIn('id', $ids);
            $allowedIds = $visibleIdsQuery->pluck('id');

            $existingReadIds = NotificationUserRead::query()
                ->where('user_id', $user->id)
                ->whereIn('notification_id', $allowedIds)
                ->pluck('notification_id');

            $toInsert = $allowedIds->diff($existingReadIds);
            $inserts = [];
            foreach ($toInsert as $notifId) {
                $inserts[] = [
                    'notification_id' => (int) $notifId,
                    'user_id' => $user->id,
                    'read_at' => $now,
                ];
            }

            if ($inserts !== []) {
                foreach (array_chunk($inserts, 200) as $chunk) {
                    NotificationUserRead::insertOrIgnore($chunk);
                }
            }

            if (method_exists($this, 'alertMessage')) {
                $this->alertMessage('success', 'Berhasil', count($allowedIds).' notifikasi ditandai sudah dibaca.');
            }
        } elseif ($this->bulkAction === 'mark_unread') {
            NotificationUserRead::query()
                ->where('user_id', $user->id)
                ->whereIn('notification_id', $ids)
                ->delete();

            if (method_exists($this, 'alertMessage')) {
                $this->alertMessage('success', 'Berhasil', count($ids).' notifikasi ditandai belum dibaca.');
            }
        } elseif ($this->bulkAction === 'delete') {
            if (! $user->hasRole(['SUPER-ADMIN', 'ADMIN'])) {
                if (method_exists($this, 'alertMessage')) {
                    $this->alertMessage('error', 'Gagal', 'Akses ditolak.');
                }

                return;
            }

            NotificationUserRead::query()->whereIn('notification_id', $ids)->delete();
            Notification::query()->whereIn('id', $ids)->delete();

            if (method_exists($this, 'alertMessage')) {
                $this->alertMessage('success', 'Berhasil', 'Sebanyak '.count($ids).' notifikasi berhasil dihapus!');
            }
        }

        $this->resetSelect();
        $this->dispatch('update-notif-count');
    }

    public function authorizeBulkAction(string $action, mixed $target): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        if (in_array($action, ['delete', 'force_delete'], true)) {
            return $user->hasAnyRole(['SUPER-ADMIN', 'ADMIN']);
        }

        return in_array($action, ['mark_read', 'mark_unread'], true);
    }

    public function shouldDisplayField(string $fieldName): bool
    {
        return true;
    }

    public function isFieldRequired(string $fieldName): bool
    {
        foreach ($this->fields as $section) {
            if (isset($section['fields'][$fieldName])) {
                $rules = $section['fields'][$fieldName];
                if (is_string($rules) && str_contains($rules, 'required')) {
                    return true;
                }
                if (is_array($rules) && in_array('required', $rules, true)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function resetForm(): void
    {
        $this->formdata = [
            'notifikasi' => [
                'type' => 'all',
            ],
        ];

        $this->notificationId = null;
    }

    public function render()
    {
        $user = auth()->user();
        $isSuperAdmin = $user->hasRole('SUPER-ADMIN');
        $notifications = null;
        $totalCount = 0;
        $unreadCount = 0;
        $readCount = 0;
        $pengajuanCount = 0;
        $personalCount = 0;

        if ($this->readyToLoad) {
            $notifications = $this->search()->paginate($this->perPage);
            $this->totalData = $notifications->total();

            $driver = DB::connection()->getDriverName();
            $likeOp = $driver === 'pgsql' ? 'ilike' : 'like';

            $baseCountQuery = Notification::forInbox($user, $this->effectiveScope());

            $totalCount = (clone $baseCountQuery)->count();
            $unreadCount = (clone $baseCountQuery)->whereDoesntHave('reads', static fn ($q) => $q->where('user_id', $user->id))->count();
            $readCount = (clone $baseCountQuery)->whereHas('reads', static fn ($q) => $q->where('user_id', $user->id))->count();
            $pengajuanCount = (clone $baseCountQuery)->where(function ($q) use ($likeOp): void {
                $q
                    ->where('title', $likeOp, '%Pengajuan%')
                    ->orWhere('title', $likeOp, '%Layanan%')
                    ->orWhere('title', $likeOp, '%Tiket%')
                    ->orWhere('body', $likeOp, '%Pengajuan%');
            })->count();

            $personalCount = $isSuperAdmin
                ? Notification::visibleFor($user)->count()
                : $totalCount;
        }

        return view('livewire.page.login.page-notifikasi-list', [
            'notifications' => $notifications,
            'fields' => $this->fields,
            'field_details' => $this->field_details,
            'canManage' => $user->hasRole(['SUPER-ADMIN', 'ADMIN']),
            'isSuperAdmin' => $isSuperAdmin,
            'personalCount' => $personalCount,
            'totalCount' => $totalCount,
            'unreadCount' => $unreadCount,
            'readCount' => $readCount,
            'pengajuanCount' => $pengajuanCount,
        ])->layout('layouts.base');
    }
}
