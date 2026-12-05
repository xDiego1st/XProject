<div class="{{ $embedded ? '' : 'container-fluid' }}">
    @if (! $embedded)
        <div class="nk-content-inner">
            <div class="nk-content-body">
                <x-custom.table.executive-header
                    theme="cyan"
                    title="Notification Template Studio"
                    badge="FR-NOT-002 Multi-Channel"
                    icon="ni-template"
                    tooltip="Ruang penyusunan format pesan otomatis untuk lonceng aplikasi, Email, dan WhatsApp lengkap dengan simulasi data contoh."
                    description="Kelola templat pesan lintas saluran (In-App, Email, WhatsApp, Broadcast) beserta pratinjau data sampel langsung.">
                    <x-slot:actions>
                        <button type="button"
                            class="btn exec-action-btn btn-primary shadow-sm"
                            wire:click="openCreateModal"
                            wire:loading.attr="disabled"
                            wire:target="openCreateModal"
                            data-bs-toggle="tooltip"
                            data-bs-placement="bottom"
                            title="Tambah Template Baru"
                            aria-label="Tambah Template Baru">
                            <span wire:loading.remove wire:target="openCreateModal">
                                <em class="icon ni ni-plus-circle exec-action-icon"></em>
                                <span class="exec-action-label">Tambah Template</span>
                            </span>
                            <span wire:loading wire:target="openCreateModal" style="display: none;">
                                <span class="spinner-border spinner-border-sm"></span>
                                <span class="exec-action-label ms-1">Membuka...</span>
                            </span>
                        </button>
                    </x-slot:actions>
                </x-custom.table.executive-header>
                <x-custom.table.filter-panel-styles />
    @endif

    @if ($showEditor)
        <!-- ═══════════════════════════════════════════════════════════════════ -->
        <!-- STUDIO EDITOR & LIVE MULTI-CHANNEL PREVIEW                          -->
        <!-- ═══════════════════════════════════════════════════════════════════ -->
        <div class="card card-bordered nts-surface-card shadow-sm rounded-4 mt-3" wire:key="nts-editor-panel">
            <div class="card-header nts-sub-surface border-bottom px-4 py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="badge bg-primary text-white rounded-pill px-3 py-1 fw-bold">
                        <em class="icon ni ni-template me-1"></em> {{ $editingTemplateId ? 'Edit Template Multi-Channel' : 'Template Baru Multi-Channel' }}
                    </span>
                    <h5 class="mb-0 fw-bold text-dark">{{ $editingTemplateId ? $editName : 'Konfigurasi Template Notifikasi' }}</h5>
                    @if ($editKey !== '')
                        <code class="nts-code-pill px-2 py-0.5 rounded small">{{ $editKey }}</code>
                    @endif
                </div>
                <button type="button"
                    class="btn btn-sm btn-outline-secondary rounded-pill px-3 d-inline-flex align-items-center gap-1"
                    wire:click="closeEditor"
                    wire:loading.attr="disabled"
                    wire:target="closeEditor">
                    <span wire:loading.remove wire:target="closeEditor">
                        <em class="icon ni ni-arrow-left me-1"></em>Kembali ke Daftar
                    </span>
                    <span wire:loading wire:target="closeEditor" style="display: none;">
                        <span class="spinner-border spinner-border-sm me-1"></span>Menutup...
                    </span>
                </button>
            </div>

            <div class="card-body p-4">
                <div class="row g-4 align-items-start">
                    <!-- Left Pane: Metadata, Channels & Channel Editors -->
                    <div class="col-lg-7">
                        <div class="row g-3 mb-4">
                            <div class="col-md-7">
                                <label class="form-label fw-bold text-dark small mb-1">Nama Template</label>
                                <input type="text" class="form-control rounded-3" wire:model.live.debounce.300ms="editName" placeholder="Contoh: Pembaruan Status Pengajuan">
                                @error('editName') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-5">
                                <label class="form-label fw-bold text-dark small mb-1">Kategori</label>
                                <x-custom.forms.select2
                                    model="editCategory"
                                    label="Kategori"
                                    :data="$editCategoryOptions"
                                    :allow-clear="false"
                                    :required="true"
                                    :is-live="true" />
                                @error('editCategory') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark small mb-1 d-inline-flex align-items-center gap-1">
                                    <span>Template Key (Unik)</span>
                                    <x-custom.tooltip-hint text="Kode pengenal unik yang dipanggil sistem saat memilih templat ini (gunakan huruf kecil, titik, atau garis bawah)." />
                                </label>
                                <input type="text" class="form-control rounded-3 font-monospace" wire:model.live.debounce.300ms="editKey" placeholder="contoh: workflow.status_updated">
                                @error('editKey') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark small mb-1 d-inline-flex align-items-center gap-1">
                                    <span>Trigger Event</span>
                                    <x-custom.tooltip-hint text="Nama kejadian di sistem yang otomatis memicu pengiriman pesan templat ini." />
                                </label>
                                <input type="text" class="form-control rounded-3 font-monospace" wire:model="editTriggerEvent" placeholder="contoh: workflow.transition_executed">
                                @error('editTriggerEvent') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <!-- Channels Selection -->
                        <div class="p-3 rounded-3 nts-sub-surface border mb-4">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                                <span class="fw-bold text-dark small">Saluran Pengiriman Aktif (Channels)</span>
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" id="ntsIsActive" wire:model.live="editIsActive">
                                    <label class="form-check-label small fw-bold text-success" for="ntsIsActive">Template Aktif</label>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap gap-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="ntsChInApp" wire:model.live="channelInApp">
                                    <label class="form-check-label small fw-semibold" for="ntsChInApp">In-App</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="ntsChEmail" wire:model.live="channelEmail">
                                    <label class="form-check-label small fw-semibold" for="ntsChEmail">Email</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="ntsChWa" wire:model.live="channelWhatsapp">
                                    <label class="form-check-label small fw-semibold" for="ntsChWa">WhatsApp</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="ntsChBroadcast" wire:model.live="channelBroadcast">
                                    <label class="form-check-label small fw-semibold" for="ntsChBroadcast">Broadcast (Reverb)</label>
                                </div>
                            </div>
                            @error('channels') <span class="text-danger small d-block mt-1">{{ $message }}</span> @enderror
                        </div>

                        <!-- In-App Fields -->
                        <div class="p-3 rounded-3 nts-channel-box border mb-3">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="fw-bold text-dark small">
                                    <em class="icon ni ni-bell text-primary me-1"></em> Konten Saluran In-App
                                </span>
                                <span class="badge bg-primary-dim text-primary rounded-pill px-2 py-0.5" style="font-size: 10px;">
                                    {{ $channelInApp ? 'Aktif' : 'Opsional' }}
                                </span>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold text-dark mb-1">Judul In-App (<code>in_app_title</code>)</label>
                                <input type="text" class="form-control rounded-3" wire:model.live.debounce.250ms="editInAppTitle" placeholder="Contoh: Status Berkas @{{status}}">
                                @error('editInAppTitle') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold text-dark mb-1">Isi Pesan In-App (<code>in_app_body</code>)</label>
                                <textarea class="form-control rounded-3" rows="3" wire:model.live.debounce.250ms="editInAppBody" placeholder="Halo @{{user_name}}, status @{{reference_number}} adalah @{{status}}."></textarea>
                                @error('editInAppBody') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="form-label small fw-semibold text-dark mb-1">URL Aksi Internal (<code>in_app_url</code>)</label>
                                <input type="text" class="form-control rounded-3 font-monospace" wire:model.live.debounce.250ms="editInAppUrl" placeholder="/dashboard">
                                @error('editInAppUrl') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <!-- Email Fields -->
                        <div class="p-3 rounded-3 nts-channel-box border mb-3">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="fw-bold text-dark small">
                                    <em class="icon ni ni-mail text-danger me-1"></em> Konten Saluran Email
                                </span>
                                <span class="badge bg-danger-dim text-danger rounded-pill px-2 py-0.5" style="font-size: 10px;">
                                    {{ $channelEmail ? 'Aktif' : 'Opsional' }}
                                </span>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold text-dark mb-1">Subjek Email (<code>email_subject</code>)</label>
                                <input type="text" class="form-control rounded-3" wire:model.live.debounce.250ms="editEmailSubject" placeholder="Pembaruan Status @{{reference_number}} — @{{app_name}}">
                                @error('editEmailSubject') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="form-label small fw-semibold text-dark mb-1">Isi Email (<code>email_body</code>)</label>
                                <textarea class="form-control rounded-3" rows="4" wire:model.live.debounce.250ms="editEmailBody" placeholder="Halo @{{user_name}},&#10;&#10;Status dokumen @{{reference_number}} kini @{{status}}."></textarea>
                                @error('editEmailBody') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <!-- WhatsApp Fields -->
                        <div class="p-3 rounded-3 nts-channel-box border mb-3">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                                <span class="fw-bold text-dark small">
                                    <em class="icon ni ni-whatsapp text-success me-1"></em> Konten Saluran WhatsApp
                                </span>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="form-check mb-0">
                                        <input class="form-check-input" type="checkbox" id="ntsWaHeader" wire:model.live="useWaHeader">
                                        <label class="form-check-label small" for="ntsWaHeader">Header Global</label>
                                    </div>
                                    <div class="form-check mb-0">
                                        <input class="form-check-input" type="checkbox" id="ntsWaFooter" wire:model.live="useWaFooter">
                                        <label class="form-check-label small" for="ntsWaFooter">Footer Global</label>
                                    </div>
                                </div>
                            </div>
                            <div>
                                <label class="form-label small fw-semibold text-dark mb-1">Pesan WhatsApp (<code>wa_body</code>)</label>
                                <textarea class="form-control rounded-3 font-monospace small" rows="4" wire:model.live.debounce.250ms="editWaBody" placeholder="*@{{app_name}}*&#10;Halo @{{user_name}}, status @{{reference_number}}: *@{{status}}*"></textarea>
                                @error('editWaBody') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <!-- Quick Placeholder Inserter -->
                        <div class="p-3 rounded-3 nts-sub-surface border">
                            <div class="fw-bold text-dark small mb-2 d-inline-flex align-items-center gap-1">
                                <em class="icon ni ni-tags text-primary"></em>
                                <span>Sisipkan Variabel ke Fokus Saluran ({{ strtoupper($previewTab) }})</span>
                                <x-custom.tooltip-hint text="Klik salah satu variabel di bawah untuk memasukkan teks otomatis (seperti nama penerima atau nomor referensi) ke dalam isi pesan." />
                            </div>
                            @php
                                $targetFieldMap = [
                                    'in_app' => 'editInAppBody',
                                    'email' => 'editEmailBody',
                                    'whatsapp' => 'editWaBody',
                                ];
                                $targetField = $targetFieldMap[$previewTab] ?? 'editInAppBody';
                            @endphp
                            <div class="d-flex flex-wrap gap-1.5">
                                @foreach ($quickPlaceholders as $ph)
                                    <button type="button"
                                        wire:click="insertPlaceholder('{{ $targetField }}', '{{ $ph['token'] }}')"
                                        wire:loading.attr="disabled"
                                        wire:target="insertPlaceholder('{{ $targetField }}', '{{ $ph['token'] }}')"
                                        class="btn btn-xs nts-btn-placeholder border rounded-pill px-2.5 py-1 d-inline-flex align-items-center gap-1"
                                        title="Sisipkan {{ $ph['label'] }}">
                                        <span wire:loading.remove wire:target="insertPlaceholder('{{ $targetField }}', '{{ $ph['token'] }}')">
                                            <code class="text-primary fw-bold">{{ $ph['token'] }}</code>
                                            <span class="text-muted ms-1" style="font-size: 10px;">{{ $ph['label'] }}</span>
                                        </span>
                                        <span wire:loading wire:target="insertPlaceholder('{{ $targetField }}', '{{ $ph['token'] }}')" style="display: none;">
                                            <span class="spinner-border spinner-border-sm"></span>
                                        </span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- Right Pane: Live Neutral Sample-Data Preview -->
                    <div class="col-lg-5">
                        <div class="card border rounded-4 nts-preview-card shadow-sm">
                            <div class="card-header nts-sub-surface border-bottom px-3 py-2.5 d-flex align-items-center justify-content-between">
                                <span class="fw-bold text-dark small">
                                    <em class="icon ni ni-eye text-primary me-1"></em> Pratinjau Data Sampel Langsung
                                </span>
                                <button type="button"
                                    class="btn btn-xs btn-outline-primary rounded-pill px-2.5"
                                    wire:click="refreshPreview"
                                    wire:loading.attr="disabled"
                                    wire:target="refreshPreview">
                                    <span wire:loading.remove wire:target="refreshPreview">
                                        <em class="icon ni ni-reload me-1"></em>Refresh
                                    </span>
                                    <span wire:loading wire:target="refreshPreview" style="display: none;">
                                        <span class="spinner-border spinner-border-sm"></span>
                                    </span>
                                </button>
                            </div>

                            <div class="card-body p-3">
                                <x-custom.tabs.scrollable-nav id="ntsPreviewTabs" card-class="mb-3">
                                    <x-custom.tabs.tab-pill
                                        :active="$previewTab === 'in_app'"
                                        icon="ni-bell"
                                        title="In-App"
                                        theme="primary"
                                        data-bs-toggle="tooltip"
                                        data-bs-placement="bottom"
                                        data-bs-title="Lihat contoh tampilan pada lonceng notifikasi di dalam aplikasi"
                                        wire:click="setPreviewTab('in_app')"
                                        wireTarget="setPreviewTab('in_app')" />
                                    <x-custom.tabs.tab-pill
                                        :active="$previewTab === 'email'"
                                        icon="ni-mail"
                                        icon-color="text-info"
                                        title="Email"
                                        theme="cyan"
                                        data-bs-toggle="tooltip"
                                        data-bs-placement="bottom"
                                        data-bs-title="Lihat contoh tampilan subjek dan isi surat elektronik"
                                        wire:click="setPreviewTab('email')"
                                        wireTarget="setPreviewTab('email')" />
                                    <x-custom.tabs.tab-pill
                                        :active="$previewTab === 'whatsapp'"
                                        icon="ni-whatsapp"
                                        icon-color="text-success"
                                        title="WhatsApp"
                                        theme="emerald"
                                        data-bs-toggle="tooltip"
                                        data-bs-placement="bottom"
                                        data-bs-title="Lihat contoh gelembung percakapan pesan WhatsApp"
                                        wire:click="setPreviewTab('whatsapp')"
                                        wireTarget="setPreviewTab('whatsapp')" />
                                </x-custom.tabs.scrollable-nav>

                                @if ($previewTab === 'in_app')
                                    <div class="p-3 rounded-3 nts-sub-surface border">
                                        <div class="d-flex align-items-start gap-2.5">
                                            <div class="user-avatar sm bg-primary-dim text-primary flex-shrink-0">
                                                <em class="icon ni ni-bell"></em>
                                            </div>
                                            <div class="flex-grow-1">
                                                <div class="fw-bold text-dark mb-1">{{ $previewOutput['title'] ?: '-' }}</div>
                                                <div class="small text-muted mb-2" style="white-space: pre-line;">{{ $previewOutput['body'] ?: '-' }}</div>
                                                <code class="nts-code-pill px-2 py-0.5 rounded small">URL: {{ $previewOutput['action_url'] ?: '#' }}</code>
                                            </div>
                                        </div>
                                    </div>
                                @elseif ($previewTab === 'email')
                                    <div class="p-3 rounded-3 nts-sub-surface border">
                                        <div class="small text-muted mb-1">Kepada: <strong>Budi Santoso &lt;budi.santoso@example.test&gt;</strong></div>
                                        <div class="fw-bold text-dark border-bottom pb-2 mb-2">
                                            Subjek: {{ $previewOutput['email_subject'] ?: '-' }}
                                        </div>
                                        <div class="small text-dark" style="white-space: pre-line; line-height: 1.55;">{{ $previewOutput['email_body'] ?: '-' }}</div>
                                    </div>
                                @else
                                    <div class="rounded-4 overflow-hidden border">
                                        <div class="p-2.5 text-white d-flex align-items-center gap-2" style="background-color: #075e54;">
                                            <div class="user-avatar xs rounded-circle bg-white text-success fw-bold">
                                                <em class="icon ni ni-chat-circle"></em>
                                            </div>
                                            <div>
                                                <div class="fw-bold text-white" style="font-size: 12px;">{{ config('platform.name', 'ProjectStarter') }}</div>
                                                <div class="text-white-50" style="font-size: 10px;">Sampel: Budi Santoso</div>
                                            </div>
                                        </div>
                                        <div class="p-3 nts-wa-preview-body" style="min-height: 180px;">
                                            <div class="p-3 rounded-3 nts-wa-bubble shadow-sm small" style="white-space: pre-line; line-height: 1.45;">
                                                {{ $previewOutput['wa_body'] ?: '-' }}
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                <div class="mt-3 p-2.5 rounded-3 nts-sub-surface border small text-muted">
                                    <em class="icon ni ni-info-i text-primary me-1"></em>
                                    Sampel netral: <code>Budi Santoso</code>, <code>REF-2026-001</code>, <code>Disetujui</code>.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-footer nts-sub-surface border-top px-4 py-3 d-flex justify-content-end gap-2">
                <button type="button"
                    class="btn btn-outline-secondary rounded-pill px-4"
                    wire:click="closeEditor"
                    wire:loading.attr="disabled"
                    wire:target="closeEditor">
                    <span wire:loading.remove wire:target="closeEditor">Batal</span>
                    <span wire:loading wire:target="closeEditor" style="display: none;">
                        <span class="spinner-border spinner-border-sm"></span>
                    </span>
                </button>
                <button type="button"
                    class="btn btn-primary rounded-pill px-4 d-inline-flex align-items-center gap-1"
                    wire:click="saveTemplate"
                    wire:loading.attr="disabled"
                    wire:target="saveTemplate">
                    <span wire:loading.remove wire:target="saveTemplate">
                        <em class="icon ni ni-save me-1"></em>Simpan Template Multi-Channel
                    </span>
                    <span wire:loading wire:target="saveTemplate" style="display: none;">
                        <span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...
                    </span>
                </button>
            </div>
        </div>
    @else
        <!-- ═══════════════════════════════════════════════════════════════════ -->
        <!-- DAFTAR TEMPLATE MULTI-CHANNEL                                       -->
        <!-- ═══════════════════════════════════════════════════════════════════ -->
        <div x-data="{ showFilters: @entangle('showFilters') }" class="{{ $embedded ? 'mt-3' : '' }}">
            <x-custom.table.card>
                <x-custom.table.toolbar
                    :show-search="true"
                    search-model="textSearch"
                    search-placeholder="Cari nama, key, event, atau subjek email..."
                    :show-filter="true"
                    filter-target="showFilters"
                    :filter-active-count="$this->getActiveFilterCount()"
                    :show-display="true"
                    :per-page="$perPage"
                    :show-options="$show"
                    :order="$sortDirection">
                    <x-slot:left>
                        <button type="button"
                            class="btn btn-sm btn-primary rounded-pill px-3 d-inline-flex align-items-center gap-1"
                            wire:click="openCreateModal"
                            wire:loading.attr="disabled"
                            wire:target="openCreateModal">
                            <span wire:loading.remove wire:target="openCreateModal">
                                <em class="icon ni ni-plus-circle me-1"></em>Tambah Template
                            </span>
                            <span wire:loading wire:target="openCreateModal" style="display: none;">
                                <span class="spinner-border spinner-border-sm me-1"></span>Membuka...
                            </span>
                        </button>
                    </x-slot:left>
                </x-custom.table.toolbar>

                <div x-show="showFilters" style="display: none;" x-transition>
                    <x-custom.table.filter-panel :filterFields="$this->filterFields()" title="Filter Template Notifikasi" icon="ni-filter" />
                </div>

                <div class="p-0 card-inner table-responsive nk-tb-scrollable">
                    <table class="table table-hover align-middle mb-0" style="min-width: 820px;">
                        <thead class="user-table-head nts-table-head text-muted small text-uppercase">
                            <tr>
                                <th class="ps-4">Template & Key</th>
                                <th>Kategori</th>
                                <th>Saluran Aktif</th>
                                <th class="text-center">Status</th>
                                <th class="text-end pe-4">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($templates as $tpl)
                                <tr class="user-row-item" wire:key="nts-row-{{ $tpl->id }}">
                                    <td class="ps-4">
                                        <div class="fw-bold text-dark">{{ $tpl->name }}</div>
                                        <code class="nts-code-pill small px-1.5 py-0.5 rounded">{{ $tpl->key }}</code>
                                        @if ($tpl->is_system)
                                            <span class="badge bg-info-dim text-info rounded-pill ms-1" style="font-size: 10px;">Sistem</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark nts-cat-badge rounded-pill px-2.5 py-1">{{ $tpl->category }}</span>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-1">
                                            @foreach ($tpl->resolvedChannels() as $ch)
                                                @if ($ch === 'whatsapp')
                                                    <span class="badge bg-success-dim text-success rounded-pill px-2 py-0.5" style="font-size: 10.5px;">WhatsApp</span>
                                                @elseif ($ch === 'email')
                                                    <span class="badge bg-danger-dim text-danger rounded-pill px-2 py-0.5" style="font-size: 10.5px;">Email</span>
                                                @elseif ($ch === 'broadcast')
                                                    <span class="badge bg-info-dim text-info rounded-pill px-2 py-0.5" style="font-size: 10.5px;">Broadcast</span>
                                                @else
                                                    <span class="badge bg-primary-dim text-primary rounded-pill px-2 py-0.5" style="font-size: 10.5px;">In-App</span>
                                                @endif
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <button type="button"
                                            class="btn btn-xs p-0 border-0 bg-transparent"
                                            wire:click="toggleActive({{ $tpl->id }})"
                                            wire:loading.attr="disabled"
                                            wire:target="toggleActive({{ $tpl->id }})"
                                            title="Ubah Status Aktif">
                                            <span wire:loading.remove wire:target="toggleActive({{ $tpl->id }})">
                                                <x-custom.badge.live-status :status="$tpl->is_active ? 'active' : 'inactive'" :label="$tpl->is_active ? 'Aktif' : 'Nonaktif'" :pulse="false" size="xs" />
                                            </span>
                                            <span wire:loading wire:target="toggleActive({{ $tpl->id }})" style="display: none;">
                                                <span class="spinner-border spinner-border-sm"></span>
                                            </span>
                                        </button>
                                    </td>
                                    <td class="text-end pe-4">
                                        <div class="d-inline-flex align-items-center gap-1">
                                            <button type="button"
                                                class="btn btn-xs btn-icon btn-outline-primary rounded-circle"
                                                wire:click="openEditModal({{ $tpl->id }})"
                                                wire:loading.attr="disabled"
                                                wire:target="openEditModal({{ $tpl->id }})"
                                                data-bs-toggle="tooltip"
                                                data-bs-title="Buka Studio Edit untuk mengubah isi pesan & melihat pratinjau"
                                                title="Studio Edit"
                                                aria-label="Studio Edit">
                                                <span wire:loading.remove wire:target="openEditModal({{ $tpl->id }})">
                                                    <em class="icon ni ni-edit-alt"></em>
                                                </span>
                                                <span wire:loading wire:target="openEditModal({{ $tpl->id }})" style="display: none;">
                                                    <span class="spinner-border spinner-border-sm"></span>
                                                </span>
                                            </button>
                                            @if (! $tpl->is_system)
                                                <button type="button"
                                                    class="btn btn-xs btn-icon btn-outline-danger rounded-circle"
                                                    wire:click="deleteTemplate({{ $tpl->id }})"
                                                    wire:confirm="Hapus template '{{ $tpl->name }}'?"
                                                    wire:loading.attr="disabled"
                                                    wire:target="deleteTemplate({{ $tpl->id }})"
                                                    data-bs-toggle="tooltip"
                                                    data-bs-title="Hapus templat notifikasi kustom ini"
                                                    title="Hapus Template"
                                                    aria-label="Hapus Template">
                                                    <span wire:loading.remove wire:target="deleteTemplate({{ $tpl->id }})"><em class="icon ni ni-trash"></em></span>
                                                    <span wire:loading wire:target="deleteTemplate({{ $tpl->id }})" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <x-custom.table.empty-state colspan="5" icon="ni-template" title="Belum ada template notifikasi" description="Tambahkan template multi-channel baru untuk mulai menyusun pesan In-App, Email, dan WhatsApp." />
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <x-custom.table.pagination :paginator="$templates" />
            </x-custom.table.card>
        </div>
    @endif

    @if (! $embedded)
            </div>
        </div>
    @endif

    <style>
        .nts-surface-card {
            background: #ffffff;
            border-color: #e2e8f0;
        }
        .nts-sub-surface,
        .nts-channel-box,
        .nts-code-pill,
        .nts-btn-placeholder {
            background: #f8fafc;
            border-color: #e2e8f0 !important;
        }
        .nts-wa-preview-body {
            background-color: #efeae2;
        }
        .nts-wa-bubble {
            background-color: #ffffff;
            color: #111b21;
        }
        .badge.nts-cat-badge {
            --bs-badge-color: #334155;
            background-color: #f1f5f9 !important;
            color: #334155 !important;
        }
        .dark-mode .nts-surface-card,
        [data-theme="dark"] .nts-surface-card,
        [data-bs-theme="dark"] .nts-surface-card,
        html.dark-mode .nts-surface-card,
        body.dark-mode .nts-surface-card,
        .dark-mode .nts-preview-card,
        [data-theme="dark"] .nts-preview-card,
        [data-bs-theme="dark"] .nts-preview-card,
        html.dark-mode .nts-preview-card,
        body.dark-mode .nts-preview-card {
            background: #141c26 !important;
            border-color: #203247 !important;
            color: #cbd5e1 !important;
        }
        .dark-mode .nts-sub-surface,
        [data-theme="dark"] .nts-sub-surface,
        [data-bs-theme="dark"] .nts-sub-surface,
        html.dark-mode .nts-sub-surface,
        body.dark-mode .nts-sub-surface,
        .dark-mode .nts-channel-box,
        [data-theme="dark"] .nts-channel-box,
        [data-bs-theme="dark"] .nts-channel-box,
        html.dark-mode .nts-channel-box,
        body.dark-mode .nts-channel-box,
        .dark-mode .nts-code-pill,
        [data-theme="dark"] .nts-code-pill,
        [data-bs-theme="dark"] .nts-code-pill,
        html.dark-mode .nts-code-pill,
        body.dark-mode .nts-code-pill,
        .dark-mode .nts-btn-placeholder,
        [data-theme="dark"] .nts-btn-placeholder,
        [data-bs-theme="dark"] .nts-btn-placeholder,
        html.dark-mode .nts-btn-placeholder,
        body.dark-mode .nts-btn-placeholder {
            background: #192534 !important;
            border-color: #2b3d52 !important;
            color: #e2e8f0 !important;
        }
        .dark-mode .nts-wa-preview-body,
        [data-theme="dark"] .nts-wa-preview-body,
        [data-bs-theme="dark"] .nts-wa-preview-body,
        html.dark-mode .nts-wa-preview-body,
        body.dark-mode .nts-wa-preview-body {
            background-color: #0b141a !important;
        }
        .dark-mode .nts-wa-bubble,
        [data-theme="dark"] .nts-wa-bubble,
        [data-bs-theme="dark"] .nts-wa-bubble,
        html.dark-mode .nts-wa-bubble,
        body.dark-mode .nts-wa-bubble {
            background-color: #1f2c33 !important;
            color: #e2e8f0 !important;
        }
        .dark-mode .nts-surface-card .text-dark,
        [data-theme="dark"] .nts-surface-card .text-dark,
        [data-bs-theme="dark"] .nts-surface-card .text-dark,
        html.dark-mode .nts-surface-card .text-dark,
        body.dark-mode .nts-surface-card .text-dark,
        .dark-mode .nts-preview-card .text-dark,
        [data-theme="dark"] .nts-preview-card .text-dark,
        [data-bs-theme="dark"] .nts-preview-card .text-dark,
        html.dark-mode .nts-preview-card .text-dark,
        body.dark-mode .nts-preview-card .text-dark {
            color: #f1f5f9 !important;
        }
        .dark-mode .badge.nts-cat-badge,
        [data-theme="dark"] .badge.nts-cat-badge,
        [data-bs-theme="dark"] .badge.nts-cat-badge,
        html.dark-mode .badge.nts-cat-badge,
        body.dark-mode .badge.nts-cat-badge {
            --bs-badge-color: #cbd5e1;
            background-color: #1e293b !important;
            color: #cbd5e1 !important;
        }
    </style>
</div>
