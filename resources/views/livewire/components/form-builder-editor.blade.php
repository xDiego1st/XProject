<div class="fbs-root {{ $compact ? 'is-compact' : '' }}"
    x-data="formBuilderStudio({ componentId: '{{ $this->getId() }}' })">

    @php
        $nextVersion = ($currentVersionNumber ?? 0) + 1;
        $widthOptions = [
            ['value' => '100', 'label' => 'Penuh (100% / col-12)'],
            ['value' => '75', 'label' => 'Tiga Perempat (75% / col-9)'],
            ['value' => '50', 'label' => 'Setengah (50% / col-6)'],
            ['value' => '33', 'label' => 'Sepertiga (33% / col-4)'],
            ['value' => '25', 'label' => 'Seperempat (25% / col-3)'],
        ];

        $studioTabs = [
            [
                'key' => 'builder',
                'label' => 'Form Builder Editor',
                'icon' => 'ni-edit',
                'theme' => 'primary',
                'iconColor' => 'text-primary',
                'count' => $totalFields,
                'tooltip' => 'Susun bagian (section), pertanyaan, validasi, dan logika kondisional secara langsung',
            ],
            [
                'key' => 'preview',
                'label' => 'Live Preview',
                'icon' => 'ni-eye',
                'theme' => 'emerald',
                'iconColor' => 'text-success',
                'count' => null,
                'tooltip' => 'Uji tampilan dan simulasi pengisian formulir pada layar Desktop, Tablet, & Mobile',
            ],
        ];
        $fieldTypeOptions = $this->fieldTypeSelectOptions;
        $hasAnyLogicOpen = ! empty($openSectionLogic) || ! empty($openAdvancedPanels);
        $cachedAllFieldKeys = $hasAnyLogicOpen ? $this->allFieldKeys : [];
        if ($showVersions) {
            $studioTabs[] = [
                'key' => 'versions',
                'label' => 'Riwayat Versi',
                'icon' => 'ni-history',
                'theme' => 'purple',
                'iconColor' => 'text-purple',
                'count' => $versionsCount,
                'tooltip' => 'Arsip snapshot immutable seluruh versi formulir yang pernah diterbitkan',
            ];
        }
    @endphp

    {{-- Top Navigation Tabs + Compact Status Pills --}}
    <div class="mb-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="badge fbs-stat-pill">
                    <em class="icon ni ni-layers me-1 text-primary"></em>{{ count($sections) }} Bagian
                </span>
                <span class="badge fbs-stat-pill">
                    <em class="icon ni ni-list-thumb me-1 text-info"></em>{{ $totalFields }} Pertanyaan
                </span>
                <span class="badge fbs-stat-pill fbs-pill-safe"
                    data-bs-toggle="tooltip"
                    data-bs-title="Penyimpanan aman non-destruktif berbasis UUID: mengubah nama pertanyaan atau urutan tidak merusak data pengajuan lama">
                    <em class="icon ni ni-shield-check me-1"></em>Non-Destructive Upsert (UUID Safe)
                </span>
            </div>

            <button type="button"
                class="btn btn-xs fbs-guide-toggle rounded-pill px-3"
                @click="toggleGuide()"
                :aria-expanded="showGuide">
                <em class="icon ni ni-help me-1"></em>
                <span x-text="showGuide ? 'Sembunyikan Panduan' : 'Panduan Cepat'">Panduan Cepat</span>
            </button>
        </div>

        <x-custom.tabs.scrollable-nav id="fbsTabs-{{ $this->getId() }}">
            @foreach ($studioTabs as $tab)
                <x-custom.tabs.tab-pill
                    :active="$activeTab === $tab['key']"
                    :icon="$tab['icon']"
                    :icon-color="$tab['iconColor']"
                    :title="$tab['label']"
                    :count="$tab['count']"
                    :theme="$tab['theme']"
                    data-bs-toggle="tooltip"
                    data-bs-placement="bottom"
                    :data-bs-title="$tab['tooltip']"
                    wire:click="setTab('{{ $tab['key'] }}')"
                    wireTarget="setTab('{{ $tab['key'] }}')" />
            @endforeach
        </x-custom.tabs.scrollable-nav>
    </div>

    {{-- Collapsible Quick-Start Guide --}}
    @include('livewire.components.form-builder.quick-guide')

    {{-- TAB 1: MODERN GLOSSY FORM BUILDER EDITOR --}}
    @if ($activeTab === 'builder')
        <div class="card fbs-card fbs-studio-shell">
            <div class="card-inner border-bottom fbs-card-header py-3 px-3 px-md-4">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <h5 class="title mb-0 text-dark d-inline-flex align-items-center gap-2">
                        <span class="fbs-title-orb">
                            <em class="icon ni ni-edit"></em>
                        </span>
                        <span>Form Builder Editor</span>
                        <x-custom.tooltip-hint text="Susun kelompok pertanyaan (Section) dan edit kolom isian langsung di dalam kartu. Buka 'Pengaturan Lanjutan' pada tiap field untuk validasi detail dan logika kondisional." />
                    </h5>
                    @if ($canManage)
                        <button type="button"
                            class="btn btn-sm btn-outline-primary rounded-pill px-3"
                            wire:click="addSection"
                            wire:loading.attr="disabled"
                            wire:target="addSection">
                            <span wire:loading.remove wire:target="addSection"><em class="icon ni ni-plus me-1"></em>Tambah Section</span>
                            <span wire:loading wire:target="addSection" style="display: none;"><span class="spinner-border spinner-border-sm me-1"></span>Menambah...</span>
                        </button>
                    @endif
                </div>
            </div>

            <div class="card-inner p-3 p-md-4">
                <form wire:submit.prevent="saveDraftSchema">
                    {{-- Form Metadata --}}
                    @if ($showMetadata)
                        <div class="row g-3 mb-4 p-3 fbs-subpanel rounded-3 border">
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark mb-1">Judul Formulir <span class="text-danger">*</span></label>
                                <input type="text"
                                    class="form-control @error('formName') is-invalid @enderror"
                                    wire:model="formName"
                                    placeholder="Nama Formulir"
                                    @disabled(! $canManage)
                                    required>
                                @error('formName')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark mb-1">Deskripsi Formulir</label>
                                <input type="text"
                                    class="form-control @error('formDescription') is-invalid @enderror"
                                    wire:model="formDescription"
                                    placeholder="Deskripsi peruntukan form"
                                    @disabled(! $canManage)>
                                @error('formDescription')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    @endif

                    {{-- Accordion Sections (Full-Width, Drag & Drop + Move Up/Down) --}}
                    <div class="accordion fbs-sections-canvas" data-fbs-canvas="true" id="fbsAccordionSections-{{ $this->getId() }}">
                        @forelse ($sections as $sIdx => $section)
                            @php
                                $secKey = $section['temp_key'] ?? 'sec_'.$sIdx;
                                $secTitle = $section['title'] ?: 'Bagian ' . ($sIdx + 1);
                                $secFieldCount = count($section['fields'] ?? []);
                                $secCondCount = count($section['custom_conditions'] ?? []);
                                $isSecLogicOpen = ! empty($openSectionLogic[$secKey]);
                            @endphp
                            <div class="card fbs-card fbs-section-card mb-4"
                                draggable="{{ $canManage ? 'true' : 'false' }}"
                                data-section-key="{{ $secKey }}"
                                wire:key="fbs-sec-{{ $secKey }}">

                                {{-- Section Header (Modern Glossy Theme-Adaptive) --}}
                                <div class="card-header border-bottom fbs-section-header d-flex align-items-center justify-content-between p-3 px-md-4 flex-wrap gap-2">
                                    <div class="d-flex align-items-center gap-2 flex-grow-1 min-w-0">
                                        @if ($canManage)
                                            <span class="fbs-drag-handle text-muted" title="Seret untuk mengurutkan section">
                                                <em class="icon ni ni-move fs-5"></em>
                                            </span>
                                        @endif
                                        <button type="button"
                                            class="btn btn-xs btn-icon fbs-collapse-btn"
                                            data-bs-toggle="collapse"
                                            data-bs-target="#fbsCollapseSec-{{ $this->getId() }}-{{ $sIdx }}"
                                            aria-expanded="true"
                                            title="Buka/Tutup bagian ini">
                                            <em class="icon ni ni-chevron-down"></em>
                                        </button>
                                        <span class="fbs-section-orb">{{ $sIdx + 1 }}</span>
                                        <div class="form-control-wrap flex-grow-1 min-w-0">
                                            <input type="text"
                                                class="form-control form-control-lg border-0 bg-transparent text-dark fw-bold fbs-section-title-input px-1"
                                                wire:model="sections.{{ $sIdx }}.title"
                                                placeholder="Judul Section (misal: Data Pemohon)"
                                                @disabled(! $canManage)
                                                required>
                                        </div>
                                    </div>

                                    <div class="d-flex align-items-center flex-wrap gap-2">
                                        <div class="custom-control custom-checkbox d-inline-flex align-items-center gap-1 me-1">
                                            <input type="checkbox" class="custom-control-input"
                                                id="fbs-rep-sec-{{ $this->getId() }}-{{ $sIdx }}"
                                                wire:model="sections.{{ $sIdx }}.is_repeatable"
                                                @disabled(! $canManage)>
                                            <label class="custom-control-label fw-semibold text-soft small"
                                                for="fbs-rep-sec-{{ $this->getId() }}-{{ $sIdx }}">Repeatable</label>
                                            <x-custom.tooltip-hint text="Centang jika pemohon boleh mengisi bagian ini lebih dari satu kali (berulang), misalnya daftar anggota keluarga atau rincian barang." />
                                        </div>

                                        <button type="button"
                                            class="btn btn-xs rounded-pill px-2.5 {{ ($secCondCount > 0 || $isSecLogicOpen) ? 'btn-warning' : 'btn-outline-secondary' }}"
                                            wire:click="toggleSectionLogic('{{ $secKey }}')"
                                            wire:loading.attr="disabled"
                                            wire:target="toggleSectionLogic('{{ $secKey }}')"
                                            title="Atur logika tampil kondisional untuk seluruh section ini">
                                            <span wire:loading.remove wire:target="toggleSectionLogic('{{ $secKey }}')">
                                                <em class="icon ni ni-branch me-1"></em>Kondisi
                                                @if ($secCondCount > 0)
                                                    <span class="ms-1 fw-bold">({{ $secCondCount }})</span>
                                                @endif
                                            </span>
                                            <span wire:loading wire:target="toggleSectionLogic('{{ $secKey }}')" style="display: none;">
                                                <span class="spinner-border spinner-border-sm me-1"></span>Memuat...
                                            </span>
                                        </button>

                                        @if ($canManage)
                                            <div class="d-inline-flex align-items-center gap-1">
                                                <button type="button" class="btn btn-xs btn-icon fbs-icon-btn"
                                                    wire:click="duplicateSection({{ $sIdx }})"
                                                    wire:loading.attr="disabled"
                                                    wire:target="duplicateSection({{ $sIdx }})"
                                                    title="Duplikasi section">
                                                    <span wire:loading.remove wire:target="duplicateSection({{ $sIdx }})"><em class="icon ni ni-copy"></em></span>
                                                    <span wire:loading wire:target="duplicateSection({{ $sIdx }})" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                </button>
                                                <button type="button" class="btn btn-xs btn-icon fbs-icon-btn"
                                                    wire:click="moveSection({{ $sIdx }}, -1)"
                                                    wire:loading.attr="disabled"
                                                    wire:target="moveSection({{ $sIdx }}, -1)"
                                                    title="Naikkan section" @disabled($sIdx === 0)>
                                                    <span wire:loading.remove wire:target="moveSection({{ $sIdx }}, -1)"><em class="icon ni ni-chevron-up"></em></span>
                                                    <span wire:loading wire:target="moveSection({{ $sIdx }}, -1)" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                </button>
                                                <button type="button" class="btn btn-xs btn-icon fbs-icon-btn"
                                                    wire:click="moveSection({{ $sIdx }}, 1)"
                                                    wire:loading.attr="disabled"
                                                    wire:target="moveSection({{ $sIdx }}, 1)"
                                                    title="Turunkan section" @disabled($sIdx === count($sections) - 1)>
                                                    <span wire:loading.remove wire:target="moveSection({{ $sIdx }}, 1)"><em class="icon ni ni-chevron-down"></em></span>
                                                    <span wire:loading wire:target="moveSection({{ $sIdx }}, 1)" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                </button>
                                                <button type="button"
                                                    class="btn btn-icon btn-xs btn-outline-danger rounded-circle"
                                                    wire:loading.attr="disabled"
                                                    wire:target="removeSection({{ $sIdx }})"
                                                    title="Hapus section ini beserta seluruh pertanyaannya"
                                                    @click.prevent="$confirmAction($wire, 'removeSection', {{ $sIdx }}, 'Hapus bagian &quot;{{ addslashes($secTitle) }}&quot; beserta seluruh {{ $secFieldCount }} pertanyaan di dalamnya?', true)">
                                                    <span wire:loading.remove wire:target="removeSection({{ $sIdx }})"><em class="icon ni ni-trash"></em></span>
                                                    <span wire:loading wire:target="removeSection({{ $sIdx }})" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                </button>
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                {{-- Section Body --}}
                                <div id="fbsCollapseSec-{{ $this->getId() }}-{{ $sIdx }}" class="collapse show" wire:ignore.self>
                                    <div class="card-inner p-3 p-md-4 fbs-subpanel">
                                        <div class="mb-3">
                                            <input type="text"
                                                class="form-control form-control-sm fbs-input-surface"
                                                wire:model="sections.{{ $sIdx }}.description"
                                                placeholder="Deskripsi / Catatan Petunjuk Section (opsional)..."
                                                @disabled(! $canManage)>
                                        </div>

                                        {{-- Lazy-Mounted Section Conditional Logic (0 DOM when closed) --}}
                                        @if ($isSecLogicOpen)
                                            <div class="mb-3">
                                                @include('livewire.components.form-builder.conditional-logic-editor', [
                                                    'targetPath' => "section:{$sIdx}",
                                                    'conditions' => $section['custom_conditions'] ?? [],
                                                    'fieldKeys' => $cachedAllFieldKeys,
                                                    'canManage' => $canManage,
                                                    'modelPrefix' => "sections.{$sIdx}.custom_conditions",
                                                ])
                                            </div>
                                        @endif

                                        {{-- Recursive Field Cards List --}}
                                        <div class="fbs-fields-list" data-section-index="{{ $sIdx }}">
                                            @forelse ($section['fields'] ?? [] as $fIdx => $field)
                                                @include('livewire.components.form-builder.canvas-field-node', [
                                                    'field' => $field,
                                                    'path' => "{$sIdx}.fields.{$fIdx}",
                                                    'sectionIndex' => $sIdx,
                                                    'fieldIndex' => $fIdx,
                                                    'siblingCount' => count($section['fields'] ?? []),
                                                    'level' => 0,
                                                    'canManage' => $canManage,
                                                    'widthOptions' => $widthOptions,
                                                    'fieldTypeOptions' => $fieldTypeOptions,
                                                    'cachedAllFieldKeys' => $cachedAllFieldKeys,
                                                ])
                                            @empty
                                                <div class="text-center text-muted p-4 fbs-empty-dropzone rounded-3 mb-3">
                                                    <em class="icon ni ni-layout-alt fs-2 opacity-50 d-block mb-1"></em>
                                                    <span class="small">Belum ada pertanyaan di section ini. Klik tombol di bawah untuk menambahkan field pertama.</span>
                                                </div>
                                            @endforelse
                                        </div>

                                        {{-- Quick Add Field Controls --}}
                                        @if ($canManage)
                                            <div class="d-flex flex-wrap align-items-center justify-content-center gap-2 mt-3 pt-2">
                                                <button type="button"
                                                    class="btn btn-sm btn-primary btn-dim rounded-pill px-3"
                                                    wire:click="addField({{ $sIdx }}, 'text')"
                                                    wire:loading.attr="disabled"
                                                    wire:target="addField({{ $sIdx }}, 'text')">
                                                    <span wire:loading.remove wire:target="addField({{ $sIdx }}, 'text')"><em class="icon ni ni-plus me-1"></em>Tambah Field</span>
                                                    <span wire:loading wire:target="addField({{ $sIdx }}, 'text')" style="display: none;"><span class="spinner-border spinner-border-sm me-1"></span>Menambah...</span>
                                                </button>
                                                <button type="button"
                                                    class="btn btn-xs btn-outline-secondary rounded-pill px-2.5"
                                                    wire:click="addField({{ $sIdx }}, 'select')"
                                                    wire:loading.attr="disabled"
                                                    wire:target="addField({{ $sIdx }}, 'select')">
                                                    <span wire:loading.remove wire:target="addField({{ $sIdx }}, 'select')"><em class="icon ni ni-chevron-down-c me-1"></em>+ Pilihan</span>
                                                    <span wire:loading wire:target="addField({{ $sIdx }}, 'select')" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                </button>
                                                <button type="button"
                                                    class="btn btn-xs btn-outline-secondary rounded-pill px-2.5"
                                                    wire:click="addField({{ $sIdx }}, 'date')"
                                                    wire:loading.attr="disabled"
                                                    wire:target="addField({{ $sIdx }}, 'date')">
                                                    <span wire:loading.remove wire:target="addField({{ $sIdx }}, 'date')"><em class="icon ni ni-calendar me-1"></em>+ Tanggal</span>
                                                    <span wire:loading wire:target="addField({{ $sIdx }}, 'date')" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                </button>
                                                <button type="button"
                                                    class="btn btn-xs btn-outline-secondary rounded-pill px-2.5"
                                                    wire:click="addField({{ $sIdx }}, 'file')"
                                                    wire:loading.attr="disabled"
                                                    wire:target="addField({{ $sIdx }}, 'file')">
                                                    <span wire:loading.remove wire:target="addField({{ $sIdx }}, 'file')"><em class="icon ni ni-clip-v me-1"></em>+ Upload File</span>
                                                    <span wire:loading wire:target="addField({{ $sIdx }}, 'file')" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                </button>
                                                <button type="button"
                                                    class="btn btn-xs btn-outline-secondary rounded-pill px-2.5"
                                                    wire:click="addField({{ $sIdx }}, 'repeater')"
                                                    wire:loading.attr="disabled"
                                                    wire:target="addField({{ $sIdx }}, 'repeater')">
                                                    <span wire:loading.remove wire:target="addField({{ $sIdx }}, 'repeater')"><em class="icon ni ni-layers me-1"></em>+ Nested / Repeater</span>
                                                    <span wire:loading wire:target="addField({{ $sIdx }}, 'repeater')" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                </button>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="text-center text-muted p-5 fbs-subpanel rounded-3 border mb-4">
                                <em class="icon ni ni-inbox fs-1 mb-2 d-block opacity-50"></em>
                                <h5 class="text-dark">Belum ada Section</h5>
                                <p class="small mb-0">Silakan tambah section untuk memulai membuat formulir.</p>
                            </div>
                        @endforelse
                    </div>

                    @if ($canManage)
                        <div class="text-center mt-4">
                            <button type="button"
                                class="btn btn-outline-primary rounded-pill px-4"
                                wire:click="addSection"
                                wire:loading.attr="disabled"
                                wire:target="addSection">
                                <span wire:loading.remove wire:target="addSection">
                                    <em class="icon ni ni-plus-c me-1"></em>Tambah Section Baru
                                </span>
                                <span wire:loading wire:target="addSection" style="display: none;">
                                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Menambahkan...
                                </span>
                            </button>
                        </div>
                    @endif

                    @if ($showActionBar && ($canManage || $canPublish))
                        <div class="mt-4 pt-4 border-top d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center justify-content-end gap-2">
                            @if ($canManage)
                                <button type="submit"
                                    class="btn btn-primary btn-lg rounded-3 flex-grow-1 flex-sm-grow-0 px-4"
                                    wire:loading.attr="disabled"
                                    wire:target="saveDraftSchema">
                                    <span wire:loading.remove wire:target="saveDraftSchema">
                                        <em class="icon ni ni-save me-1"></em>{{ $saveButtonLabel }}
                                    </span>
                                    <span wire:loading wire:target="saveDraftSchema" style="display: none;">
                                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Menyimpan Skema...
                                    </span>
                                </button>
                            @endif

                            @if ($canPublish && $showVersions)
                                <button type="button"
                                    class="btn btn-outline-success btn-lg rounded-3 px-4"
                                    wire:loading.attr="disabled"
                                    wire:target="publishNewVersion"
                                    @click.prevent="$confirmAction($wire, 'publishNewVersion', null, 'Publikasikan rancangan ini sebagai versi resmi v{{ $nextVersion }}? Versi yang dipublikasikan bersifat permanen (immutable).', false)">
                                    <span wire:loading.remove wire:target="publishNewVersion">
                                        <em class="icon ni ni-upload-cloud me-1"></em>Publikasikan Versi v{{ $nextVersion }}
                                    </span>
                                    <span wire:loading wire:target="publishNewVersion" style="display: none;">
                                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Mempublikasikan...
                                    </span>
                                </button>
                            @endif
                        </div>
                    @endif
                </form>
            </div>
        </div>

    {{-- TAB 2: INTERACTIVE LIVE PREVIEW --}}
    @elseif ($activeTab === 'preview')
        @include('livewire.components.form-builder.live-preview', [
            'previewData' => $previewData,
        ])

    {{-- TAB 3: VERSIONS HISTORY --}}
    @elseif ($activeTab === 'versions' && $showVersions)
        @include('livewire.components.form-builder.versions-history', [
            'currentVersionNumber' => $currentVersionNumber,
        ])
    @endif

    {{-- Modal Snapshot Versi (Dual-Theme Standard) --}}
    @if ($showVersions)
        <div class="modal fade" id="versionSnapshotModal" tabindex="-1" aria-hidden="true" wire:ignore.self>
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-dialog-bottom-sheet">
                <div class="modal-content fbs-modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                    <div class="modal-header fbs-modal-header border-bottom px-4 py-3">
                        <h5 class="modal-title fw-bold text-dark d-inline-flex align-items-center gap-2">
                            <em class="icon ni ni-code text-primary"></em>
                            <span>Snapshot Skema Versi v{{ $inspectingVersionNumber }}</span>
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body fbs-modal-body p-4">
                        <pre class="p-3 rounded-3 border small mb-0 fbs-json-pre">{{ json_encode($inspectingVersionSnapshot ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                    </div>
                    <div class="modal-footer fbs-modal-footer border-top px-4 py-3">
                        <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
