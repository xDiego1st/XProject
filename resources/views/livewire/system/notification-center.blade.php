<div class="container-fluid" wire:init="loadDataInit">
    <div class="nk-content-inner">
        <div class="nk-content-body">

            <x-custom.table.executive-header
                theme="cyan"
                title="Notification Center"
                badge="Multi-Channel Engine"
                icon="ni-bell"
                tooltip="Pusat pengiriman pengumuman massal, pemantauan riwayat pengiriman pesan keluar, dan pengaturan templat notifikasi otomatis."
                description="Kendalikan komunikasi sistem, pancarkan pesan lintas saluran, dan pantau log pengiriman." />

            <x-custom.table.filter-panel-styles />

            <div class="nk-block mt-3">
                <x-custom.tabs.scrollable-nav id="notifCenterTabs" card-class="mb-3">
                    @if ($canBroadcast)
                        <x-custom.tabs.tab-pill
                            :active="$activeTab === 'broadcast'"
                            icon="ni-rss"
                            title="Broadcast"
                            theme="cyan"
                            data-bs-toggle="tooltip"
                            data-bs-placement="bottom"
                            data-bs-title="Kirim pengumuman massal ke semua pengguna atau peran tertentu"
                            wire:click="changeTab('broadcast')"
                            wireTarget="changeTab('broadcast')" />
                    @endif
                    <x-custom.tabs.tab-pill
                        :active="$activeTab === 'logs'"
                        icon="ni-list"
                        icon-color="text-info"
                        title="Delivery Logs"
                        theme="cyan"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        data-bs-title="Pantau catatan keberhasilan atau kegagalan pengiriman notifikasi lintas saluran"
                        wire:click="changeTab('logs')"
                        wireTarget="changeTab('logs')" />
                    <x-custom.tabs.tab-pill
                        :active="$activeTab === 'templates'"
                        icon="ni-template"
                        icon-color="text-purple"
                        title="Template Studio"
                        theme="purple"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        data-bs-title="Kelola dan pratinjau format pesan otomatis untuk In-App, Email, dan WhatsApp"
                        wire:click="changeTab('templates')"
                        wireTarget="changeTab('templates')" />
                </x-custom.tabs.scrollable-nav>

                @if (! $readyToLoad)
                    <x-custom.shimmer.table :rows="6" :cols="5" />
                @elseif ($activeTab === 'broadcast' && $canBroadcast)
                    <div wire:key="tab-broadcast" class="card card-bordered user-mgmt-card shadow-sm border-0 mt-3">
                        <div class="card-inner">
                            <div class="row g-4">
                                <div class="col-lg-7">
                                    <form wire:submit.prevent="sendBroadcast">
                                        <div class="form-group mb-3">
                                            <label class="form-label" for="title">Judul Pesan</label>
                                            <div class="form-control-wrap">
                                                <input type="text" wire:model="title" class="form-control"
                                                    id="title" placeholder="Masukkan judul notifikasi">
                                            </div>
                                            @error('title')
                                                <span class="text-danger small">{{ $message }}</span>
                                            @enderror
                                        </div>
                                        <div class="form-group mb-3">
                                            <label class="form-label" for="message">Konten / Isi Pesan</label>
                                            <div class="form-control-wrap">
                                                <textarea wire:model="message" class="form-control" id="message" rows="4"
                                                    placeholder="Ketikkan isi pesan broadcast di sini..."></textarea>
                                            </div>
                                            @error('message')
                                                <span class="text-danger small">{{ $message }}</span>
                                            @enderror
                                        </div>
                                        <div class="form-group mb-3">
                                            <label class="form-label d-inline-flex align-items-center gap-1">
                                                <span>Target Audiens</span>
                                                <x-custom.tooltip-hint text="Pilih siapa penerima pengumuman ini: seluruh akun aktif atau hanya pengguna dengan peran (role) tertentu." />
                                            </label>
                                            @php
                                                $ncTargetRoleOptions = array_merge(
                                                    [['value' => 'all', 'label' => 'Semua Pengguna']],
                                                    collect($roleOptions)->map(fn ($roleName) => [
                                                        'value' => (string) $roleName,
                                                        'label' => 'Hanya ' . $roleName,
                                                    ])->values()->all()
                                                );
                                            @endphp
                                            <x-custom.forms.select2
                                                model="targetRole"
                                                label="Target Audiens"
                                                placeholder="Pilih Target Audiens..."
                                                :required="true"
                                                :allow-clear="false"
                                                :data="$ncTargetRoleOptions" />
                                            @error('targetRole')
                                                <span class="text-danger small">{{ $message }}</span>
                                            @enderror
                                        </div>

                                        <hr class="mt-4 mb-4">

                                        <div class="form-group mb-3">
                                            <label class="form-label mb-2 d-inline-flex align-items-center gap-1">
                                                <span>Saluran Pengiriman (Channels)</span>
                                                <x-custom.tooltip-hint text="Centang satu atau beberapa jalur pengiriman: lonceng aplikasi (In-App), WhatsApp, Email, atau siaran langsung layar aktif (Reverb Real-Time)." />
                                            </label>
                                            <ul class="custom-control-group g-3 align-center flex-wrap">
                                                <li>
                                                    <div class="custom-control custom-checkbox custom-control-pro no-control checked">
                                                        <input type="checkbox" class="custom-control-input"
                                                            id="ch-inapp" wire:model="channel_in_app">
                                                        <label class="custom-control-label" for="ch-inapp"><em
                                                                class="icon ni ni-bell"></em><span>In-App</span></label>
                                                    </div>
                                                </li>
                                                <li>
                                                    <div class="custom-control custom-checkbox custom-control-pro no-control">
                                                        <input type="checkbox" class="custom-control-input"
                                                            id="ch-wa" wire:model="channel_wa">
                                                        <label class="custom-control-label" for="ch-wa"><em
                                                                class="icon ni ni-whatsapp"></em><span>WhatsApp</span></label>
                                                    </div>
                                                </li>
                                                <li>
                                                    <div class="custom-control custom-checkbox custom-control-pro no-control">
                                                        <input type="checkbox" class="custom-control-input"
                                                            id="ch-email" wire:model="channel_email">
                                                        <label class="custom-control-label" for="ch-email"><em
                                                                class="icon ni ni-mail"></em><span>Email</span></label>
                                                    </div>
                                                </li>
                                                <li>
                                                    <div class="custom-control custom-checkbox custom-control-pro no-control">
                                                        <input type="checkbox" class="custom-control-input"
                                                            id="ch-broadcast" wire:model="channel_broadcast">
                                                        <label class="custom-control-label" for="ch-broadcast"><em
                                                                class="icon ni ni-rss"></em><span>Reverb Real-Time</span></label>
                                                    </div>
                                                </li>
                                            </ul>
                                            @error('channels')
                                                <span class="text-danger small d-block mt-1">{{ $message }}</span>
                                            @enderror
                                        </div>

                                        <div class="form-group mt-4">
                                            <button type="submit"
                                                class="btn btn-primary d-inline-flex align-items-center gap-1.5"
                                                wire:loading.attr="disabled"
                                                wire:target="sendBroadcast">
                                                <span wire:loading.remove wire:target="sendBroadcast">
                                                    <em class="icon ni ni-send me-1"></em><span>Pancarkan Pesan!</span>
                                                </span>
                                                <span wire:loading wire:target="sendBroadcast" style="display: none;">
                                                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                                                    <span>Memproses Broadcast...</span>
                                                </span>
                                            </button>
                                        </div>
                                    </form>
                                </div>
                                <div class="col-lg-5">
                                    <div class="card border nc-tips-card rounded-3">
                                        <div class="card-inner">
                                            <h6 class="title text-dark"><em class="icon ni ni-info-i me-1 text-primary"></em> Tips Penyiaran</h6>
                                            <ul class="list-unstyled mb-0 small text-muted">
                                                <li class="mb-2"><strong class="text-dark">In-App & Reverb:</strong> Pesan masuk ke lonceng notifikasi dan terpancar ke channel privat pengguna secara real-time.</li>
                                                <li class="mb-2"><strong class="text-dark">WhatsApp (WAKU) & Email:</strong> Diproses asinkron via <code>NotificationOrchestrator</code> dengan proteksi idempotency dan menghormati preferensi pengguna.</li>
                                                <li><strong class="text-danger">Peringatan:</strong> Siaran massal dieksekusi bertahap oleh <em>background TrackedJob</em> dengan pemantauan progres langsung.</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @elseif($activeTab === 'logs')
                    <div wire:key="tab-logs" x-data="{ showFilters: @entangle('showFilters') }">
                        <x-custom.table.card class="mt-3">
                            <x-custom.table.toolbar
                                :show-search="true"
                                search-model="textSearch"
                                search-placeholder="Cari nama, email, penerima, atau template key..."
                                :show-filter="true"
                                filter-target="showFilters"
                                :filter-active-count="$this->getActiveFilterCount()"
                                :show-display="true"
                                :per-page="$perPage"
                                :show-options="$show"
                                :order="$sortDirection">
                                <x-slot:left>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <div class="bulk-select-wrap" style="min-width: 220px;" wire:ignore>
                                            <select id="selectBulkAction_{{ $this->getId() }}" class="form-select js-select2"
                                                data-search="off" data-placeholder="Bulk Action"
                                                wire:model="bulkAction"
                                                data-csp-selectbox-id="selectBulkAction_{{ $this->getId() }}" data-csp-selectbox-model="bulkAction" data-csp-selectbox-defer="false">
                                                <option value="">Bulk Action</option>
                                                <option value="delete">Hapus Log</option>
                                            </select>
                                        </div>
                                        <button type="button"
                                            class="btn btn-sm btn-primary rounded-3 d-inline-flex align-items-center gap-1 {{ $this->hasBulkSelection($deliveryLogs->total()) && !empty($bulkAction) ? '' : 'disabled' }}"
                                            @click.prevent="$confirmBulkAction($wire, 'Yakin ingin menghapus log pengiriman yang dipilih?')"
                                            wire:loading.attr="disabled"
                                            wire:target="bulkButton">
                                            <span wire:loading.remove wire:target="bulkButton">Apply</span>
                                            <span wire:loading wire:target="bulkButton" style="display: none;">
                                                <span class="spinner-border spinner-border-sm"></span>
                                            </span>
                                        </button>
                                        @if ($canBroadcast)
                                            <button type="button" class="btn btn-sm btn-outline-danger rounded-3 d-inline-flex align-items-center gap-1"
                                                wire:click="triggerClearAllLogs"
                                                wire:loading.attr="disabled"
                                                wire:target="triggerClearAllLogs,executeClearAllLogs"
                                                data-bs-toggle="tooltip"
                                                data-bs-title="Bersihkan seluruh riwayat log pengiriman notifikasi di latar belakang"
                                                title="Bersihkan Seluruh Log">
                                                <span wire:loading.remove wire:target="triggerClearAllLogs,executeClearAllLogs">
                                                    <em class="icon ni ni-trash"></em><span class="d-none d-sm-inline ms-1">Clear All</span>
                                                </span>
                                                <span wire:loading wire:target="triggerClearAllLogs,executeClearAllLogs" style="display: none;">
                                                    <span class="spinner-border spinner-border-sm"></span>
                                                </span>
                                            </button>
                                        @endif
                                    </div>
                                </x-slot:left>
                            </x-custom.table.toolbar>

                            <div x-show="showFilters" style="display: none;" x-transition>
                                <x-custom.table.filter-panel :filterFields="$this->filterFields()" title="Filter Log Pengiriman" icon="ni-filter" />
                            </div>

                            <x-custom.table.selection-banner
                                :selected="$selected"
                                :select-all-matching="$selectAllMatching"
                                :excluded-ids="$excludedIds"
                                :total="$deliveryLogs->total()"
                                label="log pengiriman" />

                            <div class="p-0 card-inner table-responsive nk-tb-scrollable">
                                <table class="table table-hover align-middle mb-0" style="min-width: 780px;">
                                    <thead class="user-table-head table-light text-muted small text-uppercase">
                                        <tr>
                                            <th width="40" class="text-center ps-3">
                                                <input type="checkbox" class="form-check-input" id="uid_select_all" wire:model.live="selectAll">
                                            </th>
                                            <th>Penerima</th>
                                            <th>Template / Event</th>
                                            <th>Saluran</th>
                                            <th>Status</th>
                                            <th>Waktu Pengiriman</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($deliveryLogs as $log)
                                            <tr class="user-row-item" wire:key="log-{{ $log->id }}">
                                                <td class="text-center ps-3">
                                                    <input type="checkbox" class="form-check-input" id="uid_{{ $log->id }}"
                                                        wire:model.live="selected" value="{{ (string) $log->id }}">
                                                </td>
                                                <td>
                                                    <div class="fw-semibold text-dark">{{ $log->user_name ?: ($log->recipient_masked ?: 'System Target') }}</div>
                                                    <div class="small text-muted">{{ $log->email ?: $log->recipient_masked }}</div>
                                                </td>
                                                <td>
                                                    <code class="small">{{ $log->template_key ?: '-' }}</code>
                                                </td>
                                                <td>
                                                    @if (in_array($log->channel, ['whatsapp', 'wa'], true))
                                                        <span class="badge bg-success-dim text-success rounded-pill px-2.5 py-1"><em class="icon ni ni-whatsapp me-1"></em>WhatsApp</span>
                                                    @elseif($log->channel === 'email')
                                                        <span class="badge bg-danger-dim text-danger rounded-pill px-2.5 py-1"><em class="icon ni ni-mail me-1"></em>Email</span>
                                                    @elseif($log->channel === 'broadcast')
                                                        <span class="badge bg-info-dim text-info rounded-pill px-2.5 py-1"><em class="icon ni ni-rss me-1"></em>Broadcast</span>
                                                    @else
                                                        <span class="badge bg-primary-dim text-primary rounded-pill px-2.5 py-1"><em class="icon ni ni-bell me-1"></em>In-App</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <x-custom.badge.live-status :status="$log->status" :label="ucfirst($log->status)" :pulse="false" size="xs" />
                                                    @if ($log->error_message)
                                                        <span class="d-block small text-muted mt-1" style="max-width:220px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" title="{{ $log->error_message }}">
                                                            {{ $log->error_message }}
                                                        </span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if ($log->sent_at)
                                                        <div class="small fw-semibold text-dark">{{ \Carbon\Carbon::parse($log->sent_at)->format('d M Y') }}</div>
                                                        <div class="small text-muted">{{ \Carbon\Carbon::parse($log->sent_at)->format('H:i:s') }}</div>
                                                    @else
                                                        <span class="text-muted small">-</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <x-custom.table.empty-state colspan="6" icon="ni-bell-off" title="Belum ada log pengiriman" description="Tidak ada data log pengiriman notifikasi yang sesuai filter saat ini." />
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            <x-custom.table.pagination :paginator="$deliveryLogs" />
                        </x-custom.table.card>
                    </div>
                @elseif($activeTab === 'templates')
                    <div wire:key="tab-templates">
                        <livewire:platform.notifications.notification-template-studio :embedded="true" />
                    </div>
                @endif
            </div>

        </div>
    </div>

    <style>
        .nc-tips-card {
            background: #f8fafc;
            border-color: #e2e8f0 !important;
        }
        .dark-mode .nc-tips-card,
        [data-theme="dark"] .nc-tips-card,
        [data-bs-theme="dark"] .nc-tips-card,
        html.dark-mode .nc-tips-card,
        body.dark-mode .nc-tips-card {
            background: #141c26 !important;
            border-color: #203247 !important;
            color: #cbd5e1 !important;
        }
        .dark-mode .nc-tips-card .text-dark,
        [data-theme="dark"] .nc-tips-card .text-dark,
        [data-bs-theme="dark"] .nc-tips-card .text-dark,
        html.dark-mode .nc-tips-card .text-dark,
        body.dark-mode .nc-tips-card .text-dark,
        .dark-mode .user-mgmt-card .text-dark,
        [data-theme="dark"] .user-mgmt-card .text-dark,
        [data-bs-theme="dark"] .user-mgmt-card .text-dark,
        html.dark-mode .user-mgmt-card .text-dark,
        body.dark-mode .user-mgmt-card .text-dark {
            color: #f1f5f9 !important;
        }
        .dark-mode .user-mgmt-card,
        [data-theme="dark"] .user-mgmt-card,
        [data-bs-theme="dark"] .user-mgmt-card,
        html.dark-mode .user-mgmt-card,
        body.dark-mode .user-mgmt-card {
            background: #141c26 !important;
            border-color: #203247 !important;
        }
    </style>

    @if (method_exists($this, 'alertEvent'))
        <x-custom.job-progress-overlay />
    @endif
</div>
