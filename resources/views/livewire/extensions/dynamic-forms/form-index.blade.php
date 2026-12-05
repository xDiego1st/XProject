<div class="container-fluid" wire:init="loadDataInit">
    <div class="nk-content-inner">
        <div class="nk-content-body">

            <x-custom.table.executive-header
                theme="blue"
                title="Dynamic Forms Studio"
                statusLabel="Studio Formulir Dinamis"
                badge="Extension: Dynamic Forms"
                icon="ni-file-text"
                tooltip="Kelola seluruh daftar formulir digital, mulai dari penyusunan draf, penerbitan versi aktif, hingga pemantauan data pengajuan."
                description="Kelola skema formulir dinamis ber-versi, validasi & logika kondisional, pengajuan, serta pelaporan lintas basis data.">
                @if ($canManage)
                    <x-slot:actions>
                        <span class="d-inline-flex"
                            data-bs-toggle="tooltip"
                            data-bs-placement="bottom"
                            data-bs-title="Buat rancangan formulir baru beserta alamat tautan uniknya">
                            <button type="button"
                                class="btn exec-action-btn btn-primary shadow-sm"
                                data-bs-toggle="modal"
                                data-bs-target="#formMetaModal"
                                aria-label="Buat Formulir Baru"
                                wire:click="resetMetaForm"
                                wire:loading.attr="disabled"
                                wire:target="resetMetaForm">
                                <span wire:loading.remove wire:target="resetMetaForm"><em class="icon ni ni-plus-circle exec-action-icon"></em></span>
                                <span wire:loading wire:target="resetMetaForm" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                <span class="exec-action-label">Buat Formulir</span>
                            </button>
                        </span>
                    </x-slot:actions>
                @endif
            </x-custom.table.executive-header>

            <div class="row g-3 mb-4">
                <x-custom.cards.metric-card title="Total Formulir" :value="$stats['total']" subtitle="Semua skema terdaftar" tooltip="Jumlah seluruh formulir aktif maupun draf yang terdaftar di Studio." theme="primary" icon="ni-file-text" />
                <x-custom.cards.metric-card title="Dipublikasikan" :value="$stats['published']" subtitle="Siap menerima pengajuan" tooltip="Jumlah formulir yang sudah resmi diterbitkan dan dapat diisi oleh pengguna." theme="success" icon="ni-check-circle-fill" />
                <x-custom.cards.metric-card title="Draft" :value="$stats['draft']" subtitle="Dalam penyusunan skema" tooltip="Jumlah formulir yang masih disusun dan belum dibuka untuk pengisian umum." theme="warning" icon="ni-edit-alt" />
                <x-custom.cards.metric-card title="Total Submission" :value="$stats['submissions']" subtitle="Pengajuan final tercatat" tooltip="Akumulasi seluruh data pengajuan yang telah resmi dikirim pada semua formulir." theme="indigo" icon="ni-inbox-in" />
            </div>

            @php
                $tabItems = [
                    ['key' => 'all', 'label' => 'Semua Formulir', 'icon' => 'ni-grid-alt', 'theme' => 'primary', 'iconColor' => 'text-primary', 'tooltip' => 'Tampilkan seluruh formulir aktif, draf, maupun yang diarsipkan'],
                    ['key' => 'published', 'label' => 'Dipublikasikan', 'icon' => 'ni-check-circle', 'theme' => 'emerald', 'iconColor' => 'text-success', 'tooltip' => 'Tampilkan formulir yang sedang aktif menerima pengajuan'],
                    ['key' => 'draft', 'label' => 'Draft', 'icon' => 'ni-edit', 'theme' => 'amber', 'iconColor' => 'text-warning', 'tooltip' => 'Tampilkan rancangan formulir yang belum diterbitkan'],
                    ['key' => 'archived', 'label' => 'Diarsipkan', 'icon' => 'ni-archive', 'theme' => 'purple', 'iconColor' => 'text-purple', 'tooltip' => 'Tampilkan formulir lama yang ditutup pengisiannya namun datanya tetap disimpan'],
                    ['key' => 'trash', 'label' => 'Sampah', 'icon' => 'ni-trash', 'theme' => 'rose', 'iconColor' => 'text-danger', 'tooltip' => 'Tampilkan formulir yang dihapus sementara dan masih dapat dipulihkan'],
                ];
            @endphp

            <x-custom.tabs.scrollable-nav id="dynamicFormsIndexTabs">
                @foreach ($tabItems as $tab)
                    <x-custom.tabs.tab-pill
                        :active="$activeTab === $tab['key']"
                        :icon="$tab['icon']"
                        :icon-color="$tab['iconColor']"
                        :title="$tab['label']"
                        :theme="$tab['theme']"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        :data-bs-title="$tab['tooltip']"
                        wire:click="setTab('{{ $tab['key'] }}')"
                        wireTarget="setTab('{{ $tab['key'] }}')" />
                @endforeach
            </x-custom.tabs.scrollable-nav>

            <x-custom.table.filter-panel-styles />

            <div x-data="{ showFilters: @entangle('showFilters') }">
                <x-custom.table.card :ready="$readyToLoad" :shimmer-rows="6" :shimmer-cols="6" loading-target="setTab, gotoPage, previousPage, nextPage, perPage, order, textSearch, resetFilter">
                    <x-custom.table.toolbar
                        :show-search="true"
                        search-model="textSearch"
                        search-placeholder="Cari nama formulir, slug, atau deskripsi..."
                        :show-filter="true"
                        filter-target="showFilters"
                        :filter-active-count="$this->getActiveFilterCount()"
                        :show-display="true"
                        :per-page="$perPage"
                        :show-options="$show"
                        :order="$order" />

                    <div x-show="showFilters" style="display: none;" x-transition>
                        <x-custom.table.filter-panel :filterFields="$this->filterFields()" title="Filter Formulir" icon="ni-filter" />
                    </div>

                    <div class="p-0 card-inner table-responsive nk-tb-scrollable">
                        <table class="table table-hover align-middle mb-0" style="min-width: 880px;">
                            <thead class="user-table-head table-light text-muted small text-uppercase">
                                <tr>
                                    <th>
                                        <span class="d-inline-flex align-items-center gap-1">
                                            <span>Formulir &amp; Slug</span>
                                            <x-custom.tooltip-hint text="Nama formulir beserta kode alamat tautan unik (Slug URL) untuk mengakses halaman pengisiannya." />
                                        </span>
                                    </th>
                                    <th class="text-center">
                                        <span class="d-inline-flex align-items-center justify-content-center gap-1">
                                            <span>Struktur</span>
                                            <x-custom.tooltip-hint text="Jumlah kelompok bagian (Section) yang menyusun formulir ini." />
                                        </span>
                                    </th>
                                    <th class="text-center">
                                        <span class="d-inline-flex align-items-center justify-content-center gap-1">
                                            <span>Versi Aktif</span>
                                            <x-custom.tooltip-hint text="Nomor edisi struktur formulir yang saat ini sedang resmi dipakai oleh pengisi." />
                                        </span>
                                    </th>
                                    <th class="text-center">
                                        <span class="d-inline-flex align-items-center justify-content-center gap-1">
                                            <span>Status</span>
                                            <x-custom.tooltip-hint text="Draft berarti masih disusun, Dipublikasikan berarti siap diisi, dan Diarsipkan berarti pengisian baru ditutup." />
                                        </span>
                                    </th>
                                    <th class="text-center">
                                        <span class="d-inline-flex align-items-center justify-content-center gap-1">
                                            <span>Submission</span>
                                            <x-custom.tooltip-hint text="Jumlah kiriman jawaban yang telah masuk beserta total riwayat edisi versi formulir." />
                                        </span>
                                    </th>
                                    <th class="text-end pe-4">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if ($forms)
                                    @forelse ($forms as $form)
                                        @php
                                            $builderUrl = Route::has('admin.forms.builder') ? route('admin.forms.builder', $form->id) : null;
                                            $submissionsUrl = Route::has('admin.forms.submissions') ? route('admin.forms.submissions', $form->id) : null;
                                            $reportUrl = Route::has('admin.forms.report') ? route('admin.forms.report', $form->id) : null;
                                            $fillUrl = Route::has('admin.forms.fill') ? route('admin.forms.fill', $form->slug) : null;
                                        @endphp
                                        <tr class="user-row-item" wire:key="form-row-{{ $form->id }}">
                                            <td>
                                                <div class="fw-bold text-dark">{{ $form->name }}</div>
                                                <div class="d-flex align-items-center gap-2 mt-0.5">
                                                    <code class="small text-primary">{{ $form->slug }}</code>
                                                </div>
                                                @if ($form->description)
                                                    <div class="small text-muted text-truncate mt-0.5" style="max-width: 340px;">
                                                        {{ $form->description }}
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                <span class="fw-semibold text-dark">{{ number_format((int) $form->sections_count) }}</span>
                                                <span class="small text-muted">Bagian</span>
                                            </td>
                                            <td class="text-center">
                                                @if ($form->publishedVersion)
                                                    <span class="badge badge-soft-indigo rounded-pill px-2.5 py-1 fw-bold" style="font-size: 11px;">
                                                        v{{ $form->publishedVersion->version_number }}
                                                    </span>
                                                @else
                                                    <span class="small text-muted">Belum rilis</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                @php
                                                    $statusLabel = match ($form->status) {
                                                        'published' => 'Dipublikasikan',
                                                        'archived' => 'Diarsipkan',
                                                        default => 'Draft',
                                                    };
                                                @endphp
                                                <x-custom.badge.live-status :status="$form->status ?: 'draft'" :label="$statusLabel" :pulse="$form->status === 'published'" size="xs" />
                                            </td>
                                            <td class="text-center">
                                                <span class="fw-bold text-dark">{{ number_format((int) $form->submissions_count) }}</span>
                                                <div class="small text-muted">{{ number_format((int) $form->versions_count) }} versi</div>
                                            </td>
                                            <td class="text-end pe-4">
                                                <div class="d-inline-flex align-items-center gap-1 flex-nowrap justify-content-end">
                                                    @if (! $withTrash)
                                                        @php
                                                            $hasSecondaryLinks = (bool) ($reportUrl || ($fillUrl && $form->status === 'published') || ($canPublish && $form->status !== 'archived'));
                                                        @endphp

                                                        @if ($builderUrl)
                                                            <a href="{{ $builderUrl }}"
                                                                wire:navigate
                                                                class="btn btn-xs btn-icon btn-outline-primary rounded-circle"
                                                                data-bs-toggle="tooltip"
                                                                data-bs-title="Buka perancang susunan bagian dan pertanyaan formulir (Schema Builder)"
                                                                aria-label="Buka Schema Builder">
                                                                <em class="icon ni ni-layout-alt"></em>
                                                            </a>
                                                        @endif

                                                        @if ($submissionsUrl)
                                                            <a href="{{ $submissionsUrl }}"
                                                                wire:navigate
                                                                class="btn btn-xs btn-icon btn-outline-info rounded-circle"
                                                                data-bs-toggle="tooltip"
                                                                data-bs-title="Lihat daftar jawaban dan data pengajuan yang masuk"
                                                                aria-label="Daftar Pengajuan">
                                                                <em class="icon ni ni-inbox-in"></em>
                                                            </a>
                                                        @endif

                                                        @if ($hasSecondaryLinks || $canManage)
                                                            <div class="dropdown d-inline-block">
                                                                <button type="button"
                                                                    class="btn btn-xs btn-icon btn-outline-secondary rounded-circle"
                                                                    data-bs-toggle="dropdown"
                                                                    data-bs-display="static"
                                                                    data-tooltip="Menu aksi lainnya (Laporan, Buka Form, Publikasi, Duplikasi, atau Hapus)"
                                                                    data-bs-placement="top"
                                                                    aria-label="Menu Aksi">
                                                                    <em class="icon ni ni-more-v"></em>
                                                                </button>
                                                                <ul class="dropdown-menu dropdown-menu-end df-action-dropdown shadow-sm">
                                                                    @if ($reportUrl)
                                                                        <li>
                                                                            <a href="{{ $reportUrl }}" wire:navigate class="dropdown-item">
                                                                                <em class="icon ni ni-bar-chart me-2 text-info"></em>Laporan &amp; Statistik
                                                                            </a>
                                                                        </li>
                                                                    @endif

                                                                    @if ($fillUrl && $form->status === 'published')
                                                                        <li>
                                                                            <a href="{{ $fillUrl }}" target="_blank" class="dropdown-item">
                                                                                <em class="icon ni ni-external me-2 text-primary"></em>Isi Formulir (Tab Baru)
                                                                            </a>
                                                                        </li>
                                                                    @endif

                                                                    @if ($canPublish && $form->status !== 'archived')
                                                                        <li>
                                                                            <button type="button" class="dropdown-item"
                                                                                wire:click="publishVersion({{ $form->id }})"
                                                                                wire:loading.attr="disabled"
                                                                                wire:target="publishVersion({{ $form->id }})">
                                                                                <span wire:loading.remove wire:target="publishVersion({{ $form->id }})">
                                                                                    <em class="icon ni ni-upload-cloud me-2 text-success"></em>Publikasikan Versi Baru
                                                                                </span>
                                                                                <span wire:loading wire:target="publishVersion({{ $form->id }})" style="display: none;">
                                                                                    <span class="spinner-border spinner-border-sm me-2"></span>Mempublikasikan...
                                                                                </span>
                                                                            </button>
                                                                        </li>
                                                                    @endif

                                                                    @if ($canManage)
                                                                        @if ($hasSecondaryLinks)
                                                                            <li><hr class="dropdown-divider"></li>
                                                                        @endif
                                                                        <li>
                                                                            <button type="button" class="dropdown-item"
                                                                                wire:click="prepareEdit({{ $form->id }})"
                                                                                wire:loading.attr="disabled"
                                                                                wire:target="prepareEdit({{ $form->id }})">
                                                                                <span wire:loading.remove wire:target="prepareEdit({{ $form->id }})"><em class="icon ni ni-edit me-2 text-primary"></em>Ubah Metadata</span>
                                                                                <span wire:loading wire:target="prepareEdit({{ $form->id }})" style="display: none;"><span class="spinner-border spinner-border-sm me-2"></span>Membuka...</span>
                                                                            </button>
                                                                        </li>
                                                                        <li>
                                                                            <button type="button" class="dropdown-item"
                                                                                wire:click="prepareDuplicate({{ $form->id }})"
                                                                                wire:loading.attr="disabled"
                                                                                wire:target="prepareDuplicate({{ $form->id }})">
                                                                                <span wire:loading.remove wire:target="prepareDuplicate({{ $form->id }})"><em class="icon ni ni-copy me-2 text-info"></em>Duplikasi Formulir</span>
                                                                                <span wire:loading wire:target="prepareDuplicate({{ $form->id }})" style="display: none;"><span class="spinner-border spinner-border-sm me-2"></span>Menyiapkan...</span>
                                                                            </button>
                                                                        </li>
                                                                        @if ($form->status !== 'archived')
                                                                            <li>
                                                                                <button type="button" class="dropdown-item"
                                                                                    wire:confirm="Arsipkan formulir '{{ $form->name }}'?"
                                                                                    wire:click="archiveForm({{ $form->id }})"
                                                                                    wire:loading.attr="disabled"
                                                                                    wire:target="archiveForm({{ $form->id }})">
                                                                                    <span wire:loading.remove wire:target="archiveForm({{ $form->id }})"><em class="icon ni ni-archive me-2 text-warning"></em>Arsipkan</span>
                                                                                    <span wire:loading wire:target="archiveForm({{ $form->id }})" style="display: none;"><span class="spinner-border spinner-border-sm me-2"></span>Mengarsipkan...</span>
                                                                                </button>
                                                                            </li>
                                                                        @endif
                                                                        <li><hr class="dropdown-divider"></li>
                                                                        <li>
                                                                            <button type="button" class="dropdown-item text-danger"
                                                                                wire:confirm="Pindahkan formulir '{{ $form->name }}' ke sampah?"
                                                                                wire:click="deleteForm({{ $form->id }})"
                                                                                wire:loading.attr="disabled"
                                                                                wire:target="deleteForm({{ $form->id }})">
                                                                                <span wire:loading.remove wire:target="deleteForm({{ $form->id }})"><em class="icon ni ni-trash me-2"></em>Hapus (Soft Delete)</span>
                                                                                <span wire:loading wire:target="deleteForm({{ $form->id }})" style="display: none;"><span class="spinner-border spinner-border-sm me-2"></span>Menghapus...</span>
                                                                            </button>
                                                                        </li>
                                                                    @endif
                                                                </ul>
                                                            </div>
                                                        @endif
                                                    @else
                                                        @if ($canManage)
                                                            <button type="button"
                                                                class="btn btn-xs btn-outline-success rounded-pill px-2.5"
                                                                wire:click="restoreForm({{ $form->id }})"
                                                                wire:loading.attr="disabled"
                                                                wire:target="restoreForm({{ $form->id }})"
                                                                data-bs-toggle="tooltip"
                                                                data-bs-title="Kembalikan formulir ini dari Tong Sampah ke daftar formulir aktif">
                                                                <span wire:loading.remove wire:target="restoreForm({{ $form->id }})">
                                                                    <em class="icon ni ni-undo me-1"></em>Pulihkan
                                                                </span>
                                                                <span wire:loading wire:target="restoreForm({{ $form->id }})" style="display: none;">
                                                                    <span class="spinner-border spinner-border-sm"></span>
                                                                </span>
                                                            </button>
                                                        @endif
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <x-custom.table.empty-state colspan="6" icon="ni-file-text" title="Belum ada formulir dinamis" description="Klik 'Buat Formulir' untuk merancang skema formulir baru." />
                                    @endforelse
                                @endif
                            </tbody>
                        </table>
                    </div>

                    @if ($forms)
                        <x-custom.table.pagination :paginator="$forms" />
                    @endif
                </x-custom.table.card>
            </div>

        </div>
    </div>

    <!-- Modal Buat / Edit Metadata Formulir -->
    <div class="modal fade" id="formMetaModal" tabindex="-1" aria-labelledby="formMetaModalLabel" aria-hidden="true" wire:ignore.self>
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content df-modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-header df-modal-header border-bottom px-4 py-3">
                    <h5 class="modal-title fw-bold text-dark" id="formMetaModalLabel">
                        <em class="icon ni ni-file-text text-primary me-2"></em>
                        {{ $editingFormId ? 'Ubah Metadata Formulir' : 'Buat Formulir Baru' }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body df-modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-7">
                            <label class="form-label fw-bold text-dark small">Nama Formulir <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" wire:model.live.debounce.300ms="formName" placeholder="Contoh: Formulir Pengajuan Layanan">
                            @error('formName') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                        <div class="col-md-5">
                            <label class="form-label fw-bold text-dark small d-inline-flex align-items-center gap-1">
                                <span>Slug URL <span class="text-danger">*</span></span>
                                <x-custom.tooltip-hint text="Teks pendek berhuruf kecil dengan tanda hubung (-) yang menjadi alamat tautan formulir di browser." />
                            </label>
                            <input type="text" class="form-control" wire:model="formSlug" placeholder="formulir-pengajuan-layanan">
                            @error('formSlug') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                        <div class="col-md-12">
                            <label class="form-label fw-bold text-dark small d-inline-flex align-items-center gap-1">
                                <span>Status Formulir</span>
                                <x-custom.tooltip-hint text="Pilih Draft jika formulir masih dirancang, atau Dipublikasikan agar formulir siap diisi." />
                            </label>
                            <div wire:ignore wire:key="df-meta-status-wrap">
                                <select id="dfMetaStatusSelect" class="form-select" data-search="on" data-placeholder="Pilih Status...">
                                    <option value="draft">Draft (Belum Dipublikasikan)</option>
                                    <option value="published">Dipublikasikan</option>
                                    <option value="archived">Diarsipkan</option>
                                </select>
                            </div>
                            @error('formStatus') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold text-dark small">Deskripsi Formulir</label>
                            <textarea class="form-control" rows="3" wire:model="formDescription" placeholder="Deskripsi singkat fungsi formulir ini..."></textarea>
                            @error('formDescription') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>

                <div class="modal-footer df-modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="button"
                        class="btn btn-primary rounded-pill px-4 d-inline-flex align-items-center gap-1"
                        wire:click="saveForm"
                        wire:loading.attr="disabled"
                        wire:target="saveForm">
                        <span wire:loading.remove wire:target="saveForm">
                            <em class="icon ni ni-save me-1"></em>{{ $editingFormId ? 'Simpan Perubahan' : 'Simpan Formulir' }}
                        </span>
                        <span wire:loading wire:target="saveForm" style="display: none;">
                            <span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Duplikasi Formulir -->
    <div class="modal fade" id="duplicateFormModal" tabindex="-1" aria-labelledby="duplicateFormModalLabel" aria-hidden="true" wire:ignore.self>
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content df-modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-header df-modal-header border-bottom px-4 py-3">
                    <h5 class="modal-title fw-bold text-dark" id="duplicateFormModalLabel">
                        <em class="icon ni ni-copy text-info me-2"></em>Duplikasi Formulir
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body df-modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-bold text-dark small">Nama Formulir Baru <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" wire:model="duplicateName">
                            @error('duplicateName') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold text-dark small">Slug Baru <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" wire:model="duplicateSlug">
                            @error('duplicateSlug') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>

                <div class="modal-footer df-modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="button"
                        class="btn btn-primary rounded-pill px-4 d-inline-flex align-items-center gap-1"
                        wire:click="duplicateForm"
                        wire:loading.attr="disabled"
                        wire:target="duplicateForm">
                        <span wire:loading.remove wire:target="duplicateForm">
                            <em class="icon ni ni-copy me-1"></em>Duplikasi
                        </span>
                        <span wire:loading wire:target="duplicateForm" style="display: none;">
                            <span class="spinner-border spinner-border-sm me-1"></span>Menduplikasi...
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <style>
        .df-modal-header,
        .df-modal-footer {
            background: #f8fafc;
        }
        .df-modal-content,
        .df-modal-body {
            background: #ffffff;
        }
        .df-action-dropdown {
            z-index: 1065 !important;
        }
        .dark-mode .df-modal-content,
        [data-theme="dark"] .df-modal-content,
        [data-bs-theme="dark"] .df-modal-content,
        html.dark-mode .df-modal-content,
        body.dark-mode .df-modal-content,
        .dark-mode .df-modal-body,
        [data-theme="dark"] .df-modal-body,
        [data-bs-theme="dark"] .df-modal-body,
        html.dark-mode .df-modal-body,
        body.dark-mode .df-modal-body {
            background: #141c26 !important;
            border-color: #203247 !important;
            color: #cbd5e1 !important;
        }
        .dark-mode .df-modal-header,
        [data-theme="dark"] .df-modal-header,
        [data-bs-theme="dark"] .df-modal-header,
        html.dark-mode .df-modal-header,
        body.dark-mode .df-modal-header,
        .dark-mode .df-modal-footer,
        [data-theme="dark"] .df-modal-footer,
        [data-bs-theme="dark"] .df-modal-footer,
        html.dark-mode .df-modal-footer,
        body.dark-mode .df-modal-footer {
            background: #192534 !important;
            border-color: #203247 !important;
        }
        .dark-mode .df-modal-content .text-dark,
        [data-theme="dark"] .df-modal-content .text-dark,
        [data-bs-theme="dark"] .df-modal-content .text-dark,
        html.dark-mode .df-modal-content .text-dark,
        body.dark-mode .df-modal-content .text-dark {
            color: #f1f5f9 !important;
        }
        .dark-mode .df-action-dropdown,
        [data-theme="dark"] .df-action-dropdown,
        [data-bs-theme="dark"] .df-action-dropdown,
        html.dark-mode .df-action-dropdown,
        body.dark-mode .df-action-dropdown {
            background: #192534 !important;
            border-color: #203247 !important;
        }
        .dark-mode .df-action-dropdown .dropdown-item,
        [data-theme="dark"] .df-action-dropdown .dropdown-item,
        [data-bs-theme="dark"] .df-action-dropdown .dropdown-item,
        html.dark-mode .df-action-dropdown .dropdown-item,
        body.dark-mode .df-action-dropdown .dropdown-item {
            color: #cbd5e1 !important;
        }
        .dark-mode .df-action-dropdown .dropdown-item:hover,
        [data-theme="dark"] .df-action-dropdown .dropdown-item:hover,
        [data-bs-theme="dark"] .df-action-dropdown .dropdown-item:hover,
        html.dark-mode .df-action-dropdown .dropdown-item:hover,
        body.dark-mode .df-action-dropdown .dropdown-item:hover {
            background: rgba(99, 102, 241, 0.14) !important;
            color: #ffffff !important;
        }
    </style>

    <script @nonce>
        document.addEventListener('livewire:init', () => {
            const initFormMetaSelect2 = (attempts = 0) => {
                if (typeof window.jQuery === 'undefined' || typeof window.jQuery.fn.select2 === 'undefined') {
                    if (attempts < 20) {
                        setTimeout(() => initFormMetaSelect2(attempts + 1), 150);
                    }
                    return;
                }

                const $modal = window.jQuery('#formMetaModal');
                const $el = window.jQuery('#dfMetaStatusSelect');
                if (!$el.length) return;
                if ($el.data('select2')) {
                    $el.select2('destroy');
                }
                $el.select2({
                    dropdownParent: $modal,
                    width: '100%',
                    dropdownAutoWidth: false,
                    minimumResultsForSearch: 0,
                }).on('change', function () {
                    @this.set('formStatus', window.jQuery(this).val() ?? 'draft');
                });
            };

            initFormMetaSelect2();

            const showModal = (id) => {
                const el = document.getElementById(id);
                if (el && typeof bootstrap !== 'undefined') {
                    bootstrap.Modal.getOrCreateInstance(el).show();
                }
            };

            const hideModal = (id) => {
                const el = document.getElementById(id);
                if (el && typeof bootstrap !== 'undefined') {
                    const inst = bootstrap.Modal.getInstance(el);
                    if (inst) inst.hide();
                }
            };

            Livewire.on('sync-form-meta-select2', (payload) => {
                if (typeof window.jQuery !== 'undefined') {
                    const statusVal = payload?.status ?? (Array.isArray(payload) ? payload[0]?.status : 'draft') ?? 'draft';
                    window.jQuery('#dfMetaStatusSelect').val(statusVal).trigger('change.select2');
                }
            });

            Livewire.on('open-form-meta-modal', () => showModal('formMetaModal'));
            Livewire.on('close-form-meta-modal', () => hideModal('formMetaModal'));
            Livewire.on('open-duplicate-form-modal', () => showModal('duplicateFormModal'));
            Livewire.on('close-duplicate-form-modal', () => hideModal('duplicateFormModal'));
        });
    </script>
</div>
