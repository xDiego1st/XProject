<div wire:init="loadDataInit">
    <div class="nk-content">
        <div class="container-fluid">
            <div class="nk-content-inner">
                <div class="nk-content-body">
                    <x-custom.table.executive-header
                        theme="indigo"
                        title="Outbound Webhooks & Integration Hub"
                        badge="EVENT-DRIVEN HMAC WEBHOOKS"
                        icon="ni-share-alt"
                        tooltip="Integrasikan sistem eksternal melalui outbound webhook bertanda tangan HMAC-SHA-256, proteksi SSRF, retry eksponensial, dan circuit breaker otomatis."
                        description="Kelola endpoint langganan event, rotasi signing secret (Sudo Mode), pantau riwayat pengiriman, dan lakukan replay manual secara aman.">
                        <x-slot:actions>
                            @if ($canManage)
                                <x-custom.table.header-action-button
                                    wire-click="openCreateModal"
                                    wire-target="openCreateModal"
                                    variant="primary"
                                    icon="ni-plus"
                                    label="Tambah Endpoint"
                                    tooltip="Daftarkan endpoint webhook eksternal baru" />
                            @endif
                        </x-slot:actions>
                    </x-custom.table.executive-header>

                    @if ($revealedSecret)
                        <div class="alert alert-warning border rounded-4 d-flex align-items-center justify-content-between gap-3 mb-4" role="alert">
                            <div class="min-w-0">
                                <div class="fw-bold small"><em class="icon ni ni-lock-alt me-1"></em>Signing Secret (Hanya Tampil Sekali)</div>
                                <code class="d-block mt-1 user-select-all text-break">{{ $revealedSecret }}</code>
                                <div class="small text-muted mt-1">Gunakan secret ini untuk memverifikasi header <code>X-Webhook-Signature</code> (HMAC-SHA-256).</div>
                            </div>
                            <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill flex-shrink-0" wire:click="dismissRevealedSecret">
                                Saya Sudah Simpan
                            </button>
                        </div>
                    @endif

                    <x-custom.tabs.scrollable-nav id="webhookTabs" card-class="mb-4">
                        <x-custom.tabs.tab-pill
                            :active="$activeTab === 'endpoints'"
                            icon="ni-share-alt"
                            title="Webhook Endpoints"
                            theme="indigo"
                            wire:click="setTab('endpoints')"
                            wireTarget="setTab('endpoints')" />
                        <x-custom.tabs.tab-pill
                            :active="$activeTab === 'deliveries'"
                            icon="ni-activity-round"
                            icon-color="text-info"
                            title="Riwayat Delivery & Replay"
                            theme="cyan"
                            wire:click="setTab('deliveries')"
                            wireTarget="setTab('deliveries')" />
                    </x-custom.tabs.scrollable-nav>

                    @if (! $readyToLoad)
                        <x-custom.shimmer.metric-cards :count="4" />
                        <x-custom.shimmer.table :rows="5" :cols="6" />
                    @else
                        <div class="row g-3 mb-4">
                            <div class="col-6 col-md-3">
                                <x-custom.cards.metric-card title="Total Endpoints" :value="number_format($stats['endpoints'])" subtitle="Receiver terdaftar" theme="indigo" icon="ni-share-alt" />
                            </div>
                            <div class="col-6 col-md-3">
                                <x-custom.cards.metric-card title="Endpoint Aktif" :value="number_format($stats['active'])" subtitle="Siap menerima event" theme="emerald" icon="ni-check-circle" />
                            </div>
                            <div class="col-6 col-md-3">
                                <x-custom.cards.metric-card title="Terkirim (2xx)" :value="number_format($stats['delivered'])" subtitle="Delivery berhasil" theme="cyan" icon="ni-send" />
                            </div>
                            <div class="col-6 col-md-3">
                                <x-custom.cards.metric-card title="Gagal Permanen" :value="number_format($stats['failed'])" subtitle="Dapat di-replay manual" theme="rose" icon="ni-alert-fill" />
                            </div>
                        </div>

                        @if ($activeTab === 'endpoints')
                            <x-custom.table.card>
                                <x-custom.table.toolbar
                                    :show-search="true"
                                    search-model="search"
                                    search-placeholder="Cari nama atau URL endpoint..."
                                    :show-filter="false"
                                    :show-display="true"
                                    :per-page="$perPage"
                                    :show-options="$show"
                                    :show-order="false" />

                                <div class="p-0 card-inner table-responsive">
                                    <table class="table table-hover align-middle mb-0" style="min-width: 820px;">
                                        <thead class="user-table-head table-light text-muted small text-uppercase">
                                            <tr>
                                                <th class="ps-4">Endpoint &amp; URL</th>
                                                <th>Events</th>
                                                <th class="text-center">Status &amp; Circuit Breaker</th>
                                                <th class="text-center">Deliveries</th>
                                                <th class="text-end pe-4">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($records as $ep)
                                                <tr wire:key="wh-ep-{{ $ep->id }}">
                                                    <td class="ps-4" style="max-width: 300px;">
                                                        <div class="fw-bold text-dark">{{ $ep->name }}</div>
                                                        <div class="small font-monospace text-muted text-truncate" title="{{ $ep->url }}">{{ $ep->url }}</div>
                                                    </td>
                                                    <td>
                                                        <div class="d-flex flex-wrap gap-1">
                                                            @foreach ((array) ($ep->events ?? []) as $evt)
                                                                <code class="px-2 py-0.5 rounded bg-light border small">{{ $evt }}</code>
                                                            @endforeach
                                                        </div>
                                                    </td>
                                                    <td class="text-center">
                                                        @if ($ep->is_active)
                                                            <x-custom.badge.live-status status="emerald" :pulse="true" size="xs" label="Aktif" />
                                                        @elseif ($ep->disabled_reason)
                                                            <x-custom.badge.live-status status="rose" :pulse="false" size="xs" label="Circuit Open" />
                                                            <div class="small text-danger mt-1">{{ \Illuminate\Support\Str::limit($ep->disabled_reason, 45) }}</div>
                                                        @else
                                                            <x-custom.badge.live-status status="slate" :pulse="false" size="xs" label="Non-Aktif" />
                                                        @endif
                                                    </td>
                                                    <td class="text-center fw-semibold">{{ number_format((int) $ep->deliveries_count) }}</td>
                                                    <td class="text-end pe-4">
                                                        @if ($canManage)
                                                            <div class="d-inline-flex gap-1">
                                                                <button type="button" class="btn btn-xs btn-outline-info rounded-pill px-2"
                                                                    wire:click="sendPing({{ $ep->id }})" wire:loading.attr="disabled" wire:target="sendPing({{ $ep->id }})">
                                                                    Ping
                                                                </button>
                                                                <button type="button" class="btn btn-xs btn-outline-warning rounded-pill px-2"
                                                                    wire:click="openRotateModal({{ $ep->id }})" wire:loading.attr="disabled" wire:target="openRotateModal({{ $ep->id }})">
                                                                    Rotasi
                                                                </button>
                                                                <button type="button" class="btn btn-xs btn-icon btn-outline-primary rounded-circle"
                                                                    wire:click="openEditModal({{ $ep->id }})" wire:loading.attr="disabled" wire:target="openEditModal({{ $ep->id }})">
                                                                    <em class="icon ni ni-edit"></em>
                                                                </button>
                                                                <button type="button" class="btn btn-xs btn-icon btn-outline-danger rounded-circle"
                                                                    wire:click="deleteEndpoint({{ $ep->id }})"
                                                                    wire:confirm="Hapus endpoint webhook '{{ $ep->name }}'?"
                                                                    wire:loading.attr="disabled" wire:target="deleteEndpoint({{ $ep->id }})">
                                                                    <em class="icon ni ni-trash"></em>
                                                                </button>
                                                            </div>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @empty
                                                <x-custom.table.empty-state colspan="5" icon="ni-share-alt" title="Belum ada Webhook Endpoint" description="Daftarkan endpoint eksternal pertama untuk mulai menerima notifikasi event secara real-time." />
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                                <x-custom.table.pagination :paginator="$records" />
                            </x-custom.table.card>
                        @else
                            <x-custom.table.card>
                                <div class="p-0 card-inner table-responsive">
                                    <table class="table table-hover align-middle mb-0" style="min-width: 820px;">
                                        <thead class="user-table-head table-light text-muted small text-uppercase">
                                            <tr>
                                                <th class="ps-4">Event &amp; UUID</th>
                                                <th>Endpoint</th>
                                                <th class="text-center">Status &amp; HTTP</th>
                                                <th class="text-center">Latensi / Attempt</th>
                                                <th class="text-end pe-4">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($records as $del)
                                                @php
                                                    $stColor = match ($del->status) {
                                                        'delivered' => 'emerald',
                                                        'retrying' => 'amber',
                                                        'failed' => 'rose',
                                                        default => 'indigo',
                                                    };
                                                @endphp
                                                <tr wire:key="wh-del-{{ $del->id }}">
                                                    <td class="ps-4">
                                                        <div class="fw-bold font-monospace small text-dark">{{ $del->event }}</div>
                                                        <div class="small text-muted font-monospace">{{ $del->delivery_uuid }}</div>
                                                    </td>
                                                    <td class="small">{{ $del->endpoint?->name ?? 'Deleted Endpoint' }}</td>
                                                    <td class="text-center">
                                                        <x-custom.badge.live-status :status="$stColor" :pulse="false" size="xs" :label="strtoupper($del->status).($del->response_status ? ' ('.$del->response_status.')' : '')" />
                                                        @if ($del->error_message)
                                                            <div class="small text-danger mt-1 text-truncate" style="max-width: 220px;" title="{{ $del->error_message }}">{{ $del->error_message }}</div>
                                                        @endif
                                                    </td>
                                                    <td class="text-center small text-muted">
                                                        {{ $del->duration_ms !== null ? $del->duration_ms.' ms' : '—' }} • #{{ $del->attempts }}
                                                    </td>
                                                    <td class="text-end pe-4">
                                                        @if ($canManage && $del->endpoint)
                                                            <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-2.5"
                                                                wire:click="replayDelivery({{ $del->id }})"
                                                                wire:loading.attr="disabled"
                                                                wire:target="replayDelivery({{ $del->id }})">
                                                                <span wire:loading.remove wire:target="replayDelivery({{ $del->id }})"><em class="icon ni ni-reload me-1"></em>Replay</span>
                                                                <span wire:loading wire:target="replayDelivery({{ $del->id }})" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                            </button>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @empty
                                                <x-custom.table.empty-state colspan="5" icon="ni-activity-round" title="Belum ada riwayat delivery" description="Log pengiriman webhook akan muncul otomatis ketika event dikirim atau tombol Ping ditekan." />
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                                <x-custom.table.pagination :paginator="$records" />
                            </x-custom.table.card>
                        @endif
                    @endif

                    @if ($showEndpointModal)
                        <div class="modal fade show d-block" id="modalWebhookEndpoint" tabindex="-1" role="dialog" style="background: rgba(15, 23, 42, 0.65); z-index: 1055;">
                            <div class="modal-dialog modal-lg modal-dialog-centered">
                                <div class="modal-content border-0 shadow-lg rounded-4">
                                    <div class="modal-header border-bottom">
                                        <h5 class="modal-title fw-bold">{{ $editingId ? 'Ubah Webhook Endpoint' : 'Tambah Webhook Endpoint' }}</h5>
                                        <button type="button" class="btn-close" wire:click="closeEndpointModal"></button>
                                    </div>
                                    <form wire:submit.prevent="saveEndpoint">
                                        <div class="modal-body">
                                            <div class="row g-3">
                                                <div class="col-md-5">
                                                    <label class="form-label fw-semibold">Nama Integrasi <span class="text-danger">*</span></label>
                                                    <input type="text" class="form-control @error('name') is-invalid @enderror" wire:model.defer="name" required>
                                                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                                </div>
                                                <div class="col-md-7">
                                                    <label class="form-label fw-semibold">URL Target (HTTPS Publik) <span class="text-danger">*</span></label>
                                                    <input type="url" class="form-control @error('url') is-invalid @enderror" wire:model.defer="url" placeholder="https://api.partner.com/webhooks" required>
                                                    @error('url') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                                </div>
                                                <div class="col-12">
                                                    <label class="form-label fw-semibold">Langganan Event <span class="text-danger">*</span></label>
                                                    <div wire:ignore wire:key="wh-events-{{ $this->getId() }}">
                                                        <select id="whEventsSelect_{{ $this->getId() }}"
                                                            class="form-select js-select2" multiple
                                                            data-search="on"
                                                            data-dropdown-parent="#modalWebhookEndpoint"
                                                            wire:model="events"
                                                            data-csp-selectbox-id="whEventsSelect_{{ $this->getId() }}"
                                                            data-csp-selectbox-model="events">
                                                            @foreach ($availableEvents as $evKey => $evLabel)
                                                                <option value="{{ $evKey }}">{{ $evLabel }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    @error('events') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label fw-semibold">Timeout (detik)</label>
                                                    <input type="number" class="form-control" wire:model.defer="timeoutSeconds" min="2" max="30">
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label fw-semibold">Maks. Retry</label>
                                                    <input type="number" class="form-control" wire:model.defer="maxRetries" min="1" max="10">
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label fw-semibold">Ambang Circuit Breaker</label>
                                                    <input type="number" class="form-control" wire:model.defer="circuitBreakerThreshold" min="3" max="50">
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-check form-switch">
                                                        <input class="form-check-input" type="checkbox" id="whIsActive" wire:model="isActive">
                                                        <label class="form-check-label" for="whIsActive">Aktifkan Endpoint (reset circuit breaker bila diaktifkan)</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-top">
                                            <button type="button" class="btn btn-light" wire:click="closeEndpointModal">Batal</button>
                                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="saveEndpoint">
                                                <span wire:loading.remove wire:target="saveEndpoint">Simpan Endpoint</span>
                                                <span wire:loading wire:target="saveEndpoint" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($showRotateModal)
                        <div class="modal fade show d-block" tabindex="-1" role="dialog" style="background: rgba(15, 23, 42, 0.65); z-index: 1055;">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content border-0 shadow-lg rounded-4">
                                    <div class="modal-header border-bottom">
                                        <h5 class="modal-title fw-bold">Rotasi Signing Secret (Sudo Mode)</h5>
                                        <button type="button" class="btn-close" wire:click="closeRotateModal"></button>
                                    </div>
                                    <form wire:submit.prevent="confirmRotateSecret">
                                        <div class="modal-body">
                                            <p class="small text-muted">Rotasi secret akan langsung membatalkan secret lama. Pastikan Anda siap memperbarui receiver eksternal.</p>
                                            @if (! $sudoActive)
                                                <div class="mb-0">
                                                    <label class="form-label fw-semibold">Konfirmasi Kata Sandi Anda <span class="text-danger">*</span></label>
                                                    <input type="password" class="form-control @error('sudoPassword') is-invalid @enderror" wire:model.defer="sudoPassword" required>
                                                    @error('sudoPassword') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                                </div>
                                            @else
                                                <div class="alert alert-success small mb-0">Sudo Mode aktif — Anda dapat langsung merotasi secret.</div>
                                            @endif
                                        </div>
                                        <div class="modal-footer border-top">
                                            <button type="button" class="btn btn-light" wire:click="closeRotateModal">Batal</button>
                                            <button type="submit" class="btn btn-warning" wire:loading.attr="disabled" wire:target="confirmRotateSecret">
                                                <span wire:loading.remove wire:target="confirmRotateSecret">Rotasi Sekarang</span>
                                                <span wire:loading wire:target="confirmRotateSecret" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
