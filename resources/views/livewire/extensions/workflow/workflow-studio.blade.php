<div wire:init="loadDataInit">
    <div class="nk-content">
        <div class="container-fluid">
            <div class="nk-content-inner">
                <div class="nk-content-body">
                    <x-custom.table.executive-header
                        theme="purple"
                        title="Workflow & Approval Studio"
                        badge="POLYMORPHIC STATE MACHINE"
                        icon="ni-git-branch"
                        tooltip="Rancang alur persetujuan multi-tahap dengan penjaga role/permission, SLA tenggat waktu, catatan penolakan wajib, dan riwayat audit imutabel."
                        description="Kelola definisi state machine polimorfik, pantau instance persetujuan beserta SLA, dan eksekusi transisi status terotorisasi.">
                        <x-slot:actions>
                            @if ($canManage)
                                <x-custom.table.header-action-button
                                    wire-click="openCreateDefinitionModal"
                                    wire-target="openCreateDefinitionModal"
                                    variant="primary"
                                    icon="ni-plus"
                                    label="Buat Workflow"
                                    tooltip="Buat definisi workflow baru" />
                                <x-custom.table.header-action-button
                                    wire-click="seedStandardWorkflow"
                                    wire-target="seedStandardWorkflow"
                                    variant="ghost"
                                    icon="ni-spark"
                                    label="Template Standar"
                                    tooltip="Siapkan template persetujuan 4 tahap (Draft → Peninjauan → Disetujui / Ditolak)" />
                            @endif
                        </x-slot:actions>
                    </x-custom.table.executive-header>

                    <x-custom.tabs.scrollable-nav id="workflowStudioTabs" card-class="mb-4">
                        <x-custom.tabs.tab-pill
                            :active="$activeTab === 'definitions'"
                            icon="ni-git-branch"
                            title="Definisi Workflow"
                            theme="purple"
                            wire:click="setTab('definitions')"
                            wireTarget="setTab('definitions')" />
                        <x-custom.tabs.tab-pill
                            :active="$activeTab === 'instances'"
                            icon="ni-list-check"
                            icon-color="text-primary"
                            title="Instance & Antrean Persetujuan"
                            theme="indigo"
                            wire:click="setTab('instances')"
                            wireTarget="setTab('instances')" />
                    </x-custom.tabs.scrollable-nav>

                    @if (! $readyToLoad)
                        <x-custom.shimmer.metric-cards :count="4" />
                        <x-custom.shimmer.table :rows="5" :cols="6" />
                    @else
                        <div class="row g-3 mb-4">
                            <div class="col-6 col-md-3">
                                <x-custom.cards.metric-card title="Definisi Workflow" :value="number_format($stats['definitions'])" subtitle="Skema state machine aktif" theme="purple" icon="ni-git-branch" />
                            </div>
                            <div class="col-6 col-md-3">
                                <x-custom.cards.metric-card title="Instance Berjalan" :value="number_format($stats['instances'])" subtitle="Subjek terikat workflow" theme="indigo" icon="ni-layers" />
                            </div>
                            <div class="col-6 col-md-3">
                                <x-custom.cards.metric-card title="Melewati SLA" :value="number_format($stats['overdue'])" subtitle="Perlu tindak lanjut segera" theme="amber" icon="ni-clock" />
                            </div>
                            <div class="col-6 col-md-3">
                                <x-custom.cards.metric-card title="Status Ditolak" :value="number_format($stats['rejected'])" subtitle="Menunggu revisi pemohon" theme="rose" icon="ni-cross-circle" />
                            </div>
                        </div>

                        @if ($activeTab === 'definitions')
                            <x-custom.table.card>
                                <x-custom.table.toolbar
                                    :show-search="true"
                                    search-model="search"
                                    search-placeholder="Cari nama atau key workflow..."
                                    :show-filter="false"
                                    :show-display="true"
                                    :per-page="$perPage"
                                    :show-options="$show"
                                    :show-order="false" />

                                <div class="p-0 card-inner table-responsive">
                                    <table class="table table-hover align-middle mb-0" style="min-width: 760px;">
                                        <thead class="user-table-head table-light text-muted small text-uppercase">
                                            <tr>
                                                <th class="ps-4">Nama &amp; Key</th>
                                                <th>Subjek Target</th>
                                                <th class="text-center">Status</th>
                                                <th class="text-center">Transisi</th>
                                                <th class="text-center">Instance</th>
                                                <th class="text-end pe-4">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($records as $def)
                                                <tr wire:key="wf-def-{{ $def->id }}">
                                                    <td class="ps-4">
                                                        <div class="fw-bold text-dark">{{ $def->name }}</div>
                                                        <code class="small text-muted">{{ $def->key }}</code>
                                                    </td>
                                                    <td class="small font-monospace text-muted">{{ class_basename((string) ($def->subject_type ?: 'Polimorfik')) }}</td>
                                                    <td class="text-center"><span class="badge badge-soft-indigo rounded-pill px-2.5">{{ $def->statuses_count }}</span></td>
                                                    <td class="text-center"><span class="badge badge-soft-purple rounded-pill px-2.5">{{ $def->transitions_count }}</span></td>
                                                    <td class="text-center"><span class="fw-semibold">{{ $def->states_count }}</span></td>
                                                    <td class="text-end pe-4">
                                                        <button type="button"
                                                            class="btn btn-xs {{ $selectedDefinitionId === $def->id ? 'btn-primary' : 'btn-outline-primary' }} rounded-pill px-2.5"
                                                            wire:click="selectDefinition({{ $def->id }})"
                                                            wire:loading.attr="disabled"
                                                            wire:target="selectDefinition({{ $def->id }})">
                                                            <span wire:loading.remove wire:target="selectDefinition({{ $def->id }})">
                                                                {{ $selectedDefinitionId === $def->id ? 'Tutup Editor' : 'Kelola Tahapan' }}
                                                            </span>
                                                            <span wire:loading wire:target="selectDefinition({{ $def->id }})" style="display: none;">
                                                                <span class="spinner-border spinner-border-sm"></span>
                                                            </span>
                                                        </button>
                                                    </td>
                                                </tr>
                                            @empty
                                                <x-custom.table.empty-state colspan="6" icon="ni-git-branch" title="Belum ada definisi workflow" description="Klik Template Standar atau Buat Workflow untuk mulai merancang alur persetujuan." />
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                                <x-custom.table.pagination :paginator="$records" />
                            </x-custom.table.card>

                            @if ($selectedDef)
                                <div class="row g-3 mt-3">
                                    <div class="col-lg-6">
                                        <div class="card border-0 shadow-sm rounded-4 h-100">
                                            <div class="card-header border-bottom fw-bold">
                                                <em class="icon ni ni-flag text-primary me-1"></em>Tahapan Status — {{ $selectedDef->name }}
                                            </div>
                                            <div class="card-body">
                                                <div class="d-flex flex-column gap-2 mb-3">
                                                    @forelse ($selectedDef->statuses as $st)
                                                        <div class="d-flex align-items-center justify-content-between p-2 rounded-3 border" wire:key="wf-st-{{ $st->id }}">
                                                            <div>
                                                                <span class="fw-semibold text-dark">{{ $st->label }}</span>
                                                                <code class="ms-1 small text-muted">{{ $st->key }}</code>
                                                                @if ($st->is_initial) <span class="badge badge-soft-indigo ms-1 small">Awal</span> @endif
                                                                @if ($st->is_terminal) <span class="badge badge-soft-emerald ms-1 small">Akhir</span> @endif
                                                            </div>
                                                            <div class="small text-muted">
                                                                {{ $st->sla_hours ? "SLA {$st->sla_hours}j" : 'Tanpa SLA' }}
                                                            </div>
                                                        </div>
                                                    @empty
                                                        <div class="text-muted small">Belum ada status.</div>
                                                    @endforelse
                                                </div>

                                                @if ($canManage)
                                                    <form wire:submit.prevent="addStatus" class="border-top pt-3">
                                                        <div class="row g-2">
                                                            <div class="col-6">
                                                                <input type="text" class="form-control form-control-sm" wire:model.defer="statusLabel" placeholder="Label (mis. Verifikasi)" required>
                                                            </div>
                                                            <div class="col-6">
                                                                <select class="form-select form-select-sm" wire:model="statusCategory">
                                                                    <option value="draft">Draft</option>
                                                                    <option value="in_progress">In Progress</option>
                                                                    <option value="approved">Approved</option>
                                                                    <option value="rejected">Rejected</option>
                                                                    <option value="completed">Completed</option>
                                                                </select>
                                                            </div>
                                                            <div class="col-6">
                                                                <input type="number" class="form-control form-control-sm" wire:model.defer="statusSlaHours" placeholder="SLA (Jam, opsional)" min="1">
                                                            </div>
                                                            <div class="col-6 d-flex align-items-center gap-2 small">
                                                                <label class="form-check-label"><input type="checkbox" class="form-check-input me-1" wire:model="statusIsInitial">Awal</label>
                                                                <label class="form-check-label"><input type="checkbox" class="form-check-input me-1" wire:model="statusIsTerminal">Akhir</label>
                                                            </div>
                                                            <div class="col-12">
                                                                <button type="submit" class="btn btn-sm btn-primary w-100" wire:loading.attr="disabled" wire:target="addStatus">
                                                                    <span wire:loading.remove wire:target="addStatus"><em class="icon ni ni-plus me-1"></em>Tambah Status</span>
                                                                    <span wire:loading wire:target="addStatus" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                                </button>
                                                            </div>
                                                        </div>
                                                    </form>
                                                @endif
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-lg-6">
                                        <div class="card border-0 shadow-sm rounded-4 h-100">
                                            <div class="card-header border-bottom fw-bold">
                                                <em class="icon ni ni-swap text-purple me-1"></em>Aturan Transisi — {{ $selectedDef->name }}
                                            </div>
                                            <div class="card-body">
                                                <div class="d-flex flex-column gap-2 mb-3">
                                                    @forelse ($selectedDef->transitions as $tr)
                                                        <div class="p-2 rounded-3 border d-flex align-items-center justify-content-between" wire:key="wf-tr-{{ $tr->id }}">
                                                            <div>
                                                                <div class="fw-semibold text-dark small">{{ $tr->name }}</div>
                                                                <div class="small text-muted">
                                                                    {{ $tr->fromStatus?->label }} &rarr; {{ $tr->toStatus?->label }}
                                                                </div>
                                                            </div>
                                                            <div class="d-flex gap-1">
                                                                @if ($tr->is_rejection) <x-custom.badge.live-status status="rose" :pulse="false" size="xs" label="Penolakan" /> @endif
                                                                @if ($tr->requires_note) <span class="badge bg-light text-dark border small">Catatan Wajib</span> @endif
                                                            </div>
                                                        </div>
                                                    @empty
                                                        <div class="text-muted small">Belum ada transisi.</div>
                                                    @endforelse
                                                </div>

                                                @if ($canManage && $selectedDef->statuses->count() >= 2)
                                                    <form wire:submit.prevent="addTransition" class="border-top pt-3">
                                                        <div class="row g-2">
                                                            <div class="col-12">
                                                                <input type="text" class="form-control form-control-sm" wire:model.defer="transName" placeholder="Nama aksi transisi (mis. Setujui Tahap 1)" required>
                                                            </div>
                                                            <div class="col-6">
                                                                <select class="form-select form-select-sm" wire:model="transFromStatusId" required>
                                                                    <option value="">Dari Status...</option>
                                                                    @foreach ($selectedDef->statuses as $st)
                                                                        <option value="{{ $st->id }}">{{ $st->label }}</option>
                                                                    @endforeach
                                                                </select>
                                                            </div>
                                                            <div class="col-6">
                                                                <select class="form-select form-select-sm" wire:model="transToStatusId" required>
                                                                    <option value="">Ke Status...</option>
                                                                    @foreach ($selectedDef->statuses as $st)
                                                                        <option value="{{ $st->id }}">{{ $st->label }}</option>
                                                                    @endforeach
                                                                </select>
                                                            </div>
                                                            <div class="col-12 d-flex align-items-center gap-3 small">
                                                                <label class="form-check-label"><input type="checkbox" class="form-check-input me-1" wire:model="transRequiresNote">Wajib Catatan</label>
                                                                <label class="form-check-label"><input type="checkbox" class="form-check-input me-1" wire:model="transIsRejection">Tandai Penolakan</label>
                                                            </div>
                                                            <div class="col-12">
                                                                <button type="submit" class="btn btn-sm btn-primary w-100" wire:loading.attr="disabled" wire:target="addTransition">
                                                                    <span wire:loading.remove wire:target="addTransition"><em class="icon ni ni-plus me-1"></em>Tambah Transisi</span>
                                                                    <span wire:loading wire:target="addTransition" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                                </button>
                                                            </div>
                                                        </div>
                                                    </form>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        @else
                            <x-custom.table.card>
                                <div class="p-0 card-inner table-responsive">
                                    <table class="table table-hover align-middle mb-0" style="min-width: 780px;">
                                        <thead class="user-table-head table-light text-muted small text-uppercase">
                                            <tr>
                                                <th class="ps-4">Subjek &amp; Workflow</th>
                                                <th class="text-center">Status Saat Ini</th>
                                                <th>Tenggat SLA</th>
                                                <th>Pembaruan Terakhir</th>
                                                <th class="text-end pe-4">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($records as $state)
                                                <tr wire:key="wf-state-{{ $state->id }}">
                                                    <td class="ps-4">
                                                        <div class="fw-bold text-dark">{{ class_basename($state->subject_type) }} #{{ $state->subject_id }}</div>
                                                        <div class="small text-muted">{{ $state->definition?->name }}</div>
                                                    </td>
                                                    <td class="text-center">
                                                        <x-custom.badge.live-status :status="$state->currentStatus?->color ?? 'indigo'" :pulse="! ($state->currentStatus?->is_terminal ?? false)" size="xs" :label="$state->currentStatus?->label ?? '-'" />
                                                    </td>
                                                    <td class="small">
                                                        @if ($state->sla_due_at)
                                                            <span class="{{ $state->isOverdue() ? 'text-danger fw-bold' : 'text-muted' }}">
                                                                {{ $state->sla_due_at->translatedFormat('d M Y H:i') }}
                                                                @if ($state->isOverdue()) (Terlambat) @endif
                                                            </span>
                                                        @else
                                                            <span class="text-muted">—</span>
                                                        @endif
                                                    </td>
                                                    <td class="small text-muted">
                                                        {{ $state->updated_at?->diffForHumans() }}
                                                        @if ($state->updater) oleh {{ $state->updater->name }} @endif
                                                    </td>
                                                    <td class="text-end pe-4">
                                                        <div class="d-inline-flex gap-1">
                                                            <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-2"
                                                                wire:click="openHistoryModal({{ $state->id }})"
                                                                wire:loading.attr="disabled"
                                                                wire:target="openHistoryModal({{ $state->id }})">
                                                                Riwayat
                                                            </button>
                                                            @if ($canTransition && ! ($state->currentStatus?->is_terminal ?? false))
                                                                <button type="button" class="btn btn-xs btn-primary rounded-pill px-2.5"
                                                                    wire:click="openTransitionModal({{ $state->id }})"
                                                                    wire:loading.attr="disabled"
                                                                    wire:target="openTransitionModal({{ $state->id }})">
                                                                    Transisi
                                                                </button>
                                                            @endif
                                                        </div>
                                                    </td>
                                                </tr>
                                            @empty
                                                <x-custom.table.empty-state colspan="5" icon="ni-list-check" title="Belum ada instance workflow" description="Instance persetujuan akan tampil di sini saat dokumen atau pengajuan masuk ke alur workflow." />
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                                <x-custom.table.pagination :paginator="$records" />
                            </x-custom.table.card>
                        @endif
                    @endif

                    @if ($showCreateDefinitionModal)
                        <div class="modal fade show d-block" tabindex="-1" role="dialog" style="background: rgba(15, 23, 42, 0.65); z-index: 1055;">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content border-0 shadow-lg rounded-4">
                                    <div class="modal-header border-bottom">
                                        <h5 class="modal-title fw-bold">Buat Definisi Workflow Baru</h5>
                                        <button type="button" class="btn-close" wire:click="closeCreateDefinitionModal"></button>
                                    </div>
                                    <form wire:submit.prevent="createDefinition">
                                        <div class="modal-body">
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold">Nama Workflow <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control @error('defName') is-invalid @enderror" wire:model.defer="defName" required>
                                                @error('defName') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold">Key Unik (snake_case)</label>
                                                <input type="text" class="form-control @error('defKey') is-invalid @enderror" wire:model.defer="defKey" placeholder="Otomatis dari nama jika dikosongkan">
                                                @error('defKey') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold">Deskripsi</label>
                                                <textarea class="form-control" wire:model.defer="defDescription" rows="2"></textarea>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-top">
                                            <button type="button" class="btn btn-light" wire:click="closeCreateDefinitionModal">Batal</button>
                                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="createDefinition">
                                                <span wire:loading.remove wire:target="createDefinition">Simpan Workflow</span>
                                                <span wire:loading wire:target="createDefinition" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($showTransitionModal && $activeState)
                        <div class="modal fade show d-block" tabindex="-1" role="dialog" style="background: rgba(15, 23, 42, 0.65); z-index: 1055;">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content border-0 shadow-lg rounded-4">
                                    <div class="modal-header border-bottom">
                                        <h5 class="modal-title fw-bold">Eksekusi Transisi Status</h5>
                                        <button type="button" class="btn-close" wire:click="closeTransitionModal"></button>
                                    </div>
                                    <form wire:submit.prevent="executeTransition">
                                        <div class="modal-body">
                                            <div class="mb-3 small text-muted">
                                                Status Saat Ini: <strong>{{ $activeState->currentStatus?->label }}</strong>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold">Pilih Transisi <span class="text-danger">*</span></label>
                                                <select class="form-select @error('selectedTransitionId') is-invalid @enderror" wire:model="selectedTransitionId" required>
                                                    <option value="">— Pilih Aksi Transisi —</option>
                                                    @foreach ($availableTransitions as $tr)
                                                        <option value="{{ $tr->id }}">{{ $tr->name }} (&rarr; {{ $tr->toStatus?->label }})</option>
                                                    @endforeach
                                                </select>
                                                @error('selectedTransitionId') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                            </div>
                                            <div class="mb-0">
                                                <label class="form-label fw-semibold">Catatan / Alasan</label>
                                                <textarea class="form-control @error('transitionNote') is-invalid @enderror" wire:model.defer="transitionNote" rows="3" placeholder="Wajib diisi jika transisi bertipe penolakan atau membutuhkan catatan..."></textarea>
                                                @error('transitionNote') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                            </div>
                                        </div>
                                        <div class="modal-footer border-top">
                                            <button type="button" class="btn btn-light" wire:click="closeTransitionModal">Batal</button>
                                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="executeTransition">
                                                <span wire:loading.remove wire:target="executeTransition">Jalankan Transisi</span>
                                                <span wire:loading wire:target="executeTransition" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($showHistoryModal && $historyState)
                        <div class="modal fade show d-block" tabindex="-1" role="dialog" style="background: rgba(15, 23, 42, 0.65); z-index: 1055;">
                            <div class="modal-dialog modal-lg modal-dialog-centered">
                                <div class="modal-content border-0 shadow-lg rounded-4">
                                    <div class="modal-header border-bottom">
                                        <h5 class="modal-title fw-bold">Riwayat Transisi Imutabel — #{{ $historyState->subject_id }}</h5>
                                        <button type="button" class="btn-close" wire:click="closeHistoryModal"></button>
                                    </div>
                                    <div class="modal-body" style="max-height: 60vh; overflow-y: auto;">
                                        @forelse ($historyState->histories as $h)
                                            <div class="p-3 rounded-3 border mb-2" wire:key="wf-hist-{{ $h->id }}">
                                                <div class="d-flex justify-content-between small mb-1">
                                                    <strong>{{ $h->fromStatus?->label ?? 'Mulai' }} &rarr; {{ $h->toStatus?->label }}</strong>
                                                    <span class="text-muted">{{ $h->transitioned_at?->translatedFormat('d M Y H:i') }}</span>
                                                </div>
                                                <div class="small text-muted">Aktor: {{ $h->actor?->name ?? 'Sistem' }}</div>
                                                @if ($h->note)
                                                    <div class="small mt-1">{{ $h->note }}</div>
                                                @endif
                                            </div>
                                        @empty
                                            <div class="text-muted text-center py-3">Belum ada riwayat transisi.</div>
                                        @endforelse
                                    </div>
                                    <div class="modal-footer border-top">
                                        <button type="button" class="btn btn-light" wire:click="closeHistoryModal">Tutup</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
