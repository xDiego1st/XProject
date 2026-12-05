<div class="container-fluid">
    <div class="nk-content-inner">
        <div class="nk-content-body">

            @php
                $indexUrl = Route::has('admin.forms.index') ? route('admin.forms.index') : null;
                $submissionsUrl = Route::has('admin.forms.submissions') ? route('admin.forms.submissions', $formId) : null;
                $reportUrl = Route::has('admin.forms.report') ? route('admin.forms.report', $formId) : null;
            @endphp

            <x-custom.table.executive-header
                theme="blue"
                :title="$formName ?: 'Form Builder'"
                statusLabel="Perancang Skema & Versi"
                :badge="$currentVersionNumber ? 'Published v' . $currentVersionNumber : 'Draft Schema'"
                icon="ni-layout-alt"
                tooltip="Susun bagian formulir, tambahkan tipe kolom pertanyaan, atur aturan wajib isi (validasi), serta logika tampil otomatis (kondisional)."
                :description="'Slug: ' . $formSlug . ($formDescription ? ' · ' . $formDescription : '')">
                <x-slot:actions>
                    @if ($canManage)
                        <x-custom.table.header-action-button
                            icon="ni-save"
                            label="Simpan Draft Skema"
                            tooltip="Simpan perubahan susunan pertanyaan sebagai draf tanpa memengaruhi versi yang sedang aktif diisi pengguna"
                            variant="outline-primary"
                            wireClick="saveDraftSchema"
                            wireTarget="saveDraftSchema"
                            loadingLabel="Menyimpan..." />
                    @endif
                    @if ($canPublish)
                        <x-custom.table.header-action-button
                            icon="ni-upload-cloud"
                            label="Publikasikan Versi Baru (v{{ ($currentVersionNumber ?? 0) + 1 }})"
                            tooltip="Terbitkan rancangan terbaru menjadi versi resmi agar langsung digunakan pada pengisian baru"
                            variant="primary"
                            wireClick="publishNewVersion"
                            wireTarget="publishNewVersion"
                            loadingLabel="Mempublikasikan..." />
                    @endif
                </x-slot:actions>
                <x-slot:moreActions>
                    @if ($indexUrl)
                        <x-custom.table.header-more-item icon="ni-arrow-left" label="Kembali ke Daftar Formulir" :href="$indexUrl" wire:navigate />
                    @endif
                    @if ($submissionsUrl)
                        <x-custom.table.header-more-item icon="ni-inbox-in" label="Lihat Pengajuan (Submissions)" :href="$submissionsUrl" wire:navigate />
                    @endif
                    @if ($reportUrl)
                        <x-custom.table.header-more-item icon="ni-bar-chart" label="Laporan & Statistik" :href="$reportUrl" wire:navigate />
                    @endif
                </x-slot:moreActions>
            </x-custom.table.executive-header>

            <x-custom.tabs.scrollable-nav id="dynamicFormBuilderTabs">
                @foreach ([
                    ['key' => 'builder', 'label' => 'Schema Builder', 'icon' => 'ni-layout-alt', 'theme' => 'primary', 'iconColor' => 'text-primary', 'count' => null, 'tooltip' => 'Ruang kerja untuk menyusun bagian, menambah pertanyaan, dan mengatur aturan validasi'],
                    ['key' => 'preview', 'label' => 'Live Preview', 'icon' => 'ni-eye', 'theme' => 'emerald', 'iconColor' => 'text-success', 'count' => null, 'tooltip' => 'Uji coba tampilan dan perilaku formulir secara langsung sebagaimana dilihat pengguna'],
                    ['key' => 'versions', 'label' => 'Riwayat Versi', 'icon' => 'ni-history', 'theme' => 'purple', 'iconColor' => 'text-purple', 'count' => $this->versions->count(), 'tooltip' => 'Daftar arsip versi formulir yang pernah diterbitkan beserta waktu publikasinya'],
                ] as $tab)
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

            @if ($activeTab === 'builder')
                @php
                    $activeSectionIndex = 0;
                    if ($selectedTargetPath !== null) {
                        if (str_starts_with($selectedTargetPath, 'section:')) {
                            $activeSectionIndex = (int) substr($selectedTargetPath, 8);
                        } else {
                            $parts = explode('.', $selectedTargetPath);
                            $activeSectionIndex = (int) ($parts[0] ?? 0);
                        }
                    }
                    if (! isset($sections[$activeSectionIndex])) {
                        $activeSectionIndex = 0;
                    }

                    $selectedIsSection = $selectedTargetPath !== null && str_starts_with($selectedTargetPath, 'section:');
                    $selectedSectionIdx = $selectedIsSection ? (int) substr($selectedTargetPath, 8) : null;
                    $selectedSection = ($selectedIsSection && isset($sections[$selectedSectionIdx])) ? $sections[$selectedSectionIdx] : null;
                    $selectedField = (! $selectedIsSection && $selectedTargetPath !== null) ? data_get($sections, $selectedTargetPath) : null;
                @endphp

                {{-- Form Metadata Bar --}}
                <div class="card df-builder-card border-0 shadow-sm mb-3">
                    <div class="card-inner py-3">
                        <div class="row g-3 align-items-end">
                            <div class="col-md-5">
                                <label class="form-label small fw-bold text-dark">Judul Formulir</label>
                                <input type="text" class="form-control" wire:model.live.debounce.400ms="formName" @disabled(! $canManage)>
                            </div>
                            <div class="col-md-7">
                                <label class="form-label small fw-bold text-dark">Deskripsi</label>
                                <input type="text" class="form-control" wire:model.live.debounce.400ms="formDescription" placeholder="Deskripsi singkat formulir..." @disabled(! $canManage)>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-3 align-items-start">
                    {{-- KOLOM 1: Field Catalog Palette (21+ Core & Custom Field Types) --}}
                    <div class="col-lg-3">
                        <div class="card df-builder-card border-0 shadow-sm">
                            <div class="card-header df-builder-card-header border-bottom py-2.5 px-3">
                                <h6 class="mb-0 fw-bold text-dark d-flex align-items-center justify-content-between gap-1">
                                    <span class="d-inline-flex align-items-center gap-1">
                                        <em class="icon ni ni-grid-plus text-primary"></em>
                                        <span>Katalog Field ({{ count($this->availableFieldTypes) }})</span>
                                        <x-custom.tooltip-hint text="Pilih salah satu jenis kolom isian (seperti teks, angka, tanggal, unggah berkas, atau peta) untuk ditambahkan ke bagian yang sedang aktif." />
                                    </span>
                                </h6>
                                <small class="text-muted">Klik untuk menambah ke bagian aktif (#{{ $activeSectionIndex + 1 }})</small>
                            </div>
                            <div class="card-inner p-2.5" style="max-height: 70vh; overflow-y: auto;">
                                <div class="d-grid gap-1.5">
                                    @foreach ($this->availableFieldTypes as $ft)
                                        <button type="button"
                                            class="btn btn-sm btn-outline-light text-start df-palette-btn d-flex align-items-center justify-content-between px-2.5 py-2"
                                            wire:click="addField({{ $activeSectionIndex }}, '{{ $ft['type'] }}')"
                                            wire:loading.attr="disabled"
                                            wire:target="addField({{ $activeSectionIndex }}, '{{ $ft['type'] }}')"
                                            @disabled(! $canManage)>
                                            <span class="text-truncate fw-semibold small">{{ $ft['label'] }}</span>
                                            <span class="ms-2 flex-shrink-0">
                                                <span wire:loading.remove wire:target="addField({{ $activeSectionIndex }}, '{{ $ft['type'] }}')">
                                                    <code style="font-size: 10px;">{{ $ft['type'] }}</code>
                                                </span>
                                                <span wire:loading wire:target="addField({{ $activeSectionIndex }}, '{{ $ft['type'] }}')" style="display: none;">
                                                    <span class="spinner-border spinner-border-sm"></span>
                                                </span>
                                            </span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- KOLOM 2: Drag-and-Drop Canvas Sections & Fields --}}
                    <div class="col-lg-5">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h6 class="mb-0 fw-bold text-dark d-inline-flex align-items-center gap-1">
                                <span>Struktur Bagian &amp; Field</span>
                                <x-custom.tooltip-hint text="Klik pada kartu bagian atau pertanyaan di bawah untuk mengedit detailnya di panel sebelah kanan. Anda juga dapat menyeret kartu untuk mengubah urutan." />
                            </h6>
                            @if ($canManage)
                                <button type="button"
                                    class="btn btn-xs btn-outline-primary rounded-pill px-3"
                                    wire:click="addSection"
                                    wire:loading.attr="disabled"
                                    wire:target="addSection"
                                    data-bs-toggle="tooltip"
                                    data-bs-title="Tambahkan kelompok bagian baru pada formulir ini">
                                    <span wire:loading.remove wire:target="addSection"><em class="icon ni ni-plus me-1"></em>Tambah Bagian</span>
                                    <span wire:loading wire:target="addSection" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                </button>
                            @endif
                        </div>

                        <div id="dfSectionsCanvas" class="d-flex flex-column gap-3">
                            @forelse ($sections as $sIdx => $section)
                                @php
                                    $isSecSelected = $selectedTargetPath === "section:{$sIdx}";
                                @endphp
                                <div class="card df-builder-card df-section-item border {{ $isSecSelected ? 'border-primary shadow' : 'border-0 shadow-sm' }}"
                                    draggable="{{ $canManage ? 'true' : 'false' }}"
                                    data-section-key="{{ $section['temp_key'] ?? 'sec_'.$sIdx }}"
                                    wire:key="builder-sec-{{ $section['temp_key'] ?? $sIdx }}">
                                    <div class="card-header df-builder-card-header border-bottom py-2.5 px-3 d-flex align-items-center justify-content-between gap-2"
                                        style="cursor: pointer;"
                                        wire:click="selectTarget('section:{{ $sIdx }}')">
                                        <div class="d-flex align-items-center gap-2 min-w-0">
                                            <em class="icon ni ni-move text-muted df-drag-handle" title="Seret untuk urutkan bagian"></em>
                                            <div class="min-w-0">
                                                <div class="fw-bold text-dark text-truncate">{{ $section['title'] ?: 'Bagian ' . ($sIdx + 1) }}</div>
                                                <div class="small text-muted">
                                                    {{ count($section['fields'] ?? []) }} field
                                                    @if (! empty($section['is_repeatable']))
                                                        · <span class="badge bg-info-dim text-info rounded-pill" style="font-size: 9.5px;">Repeatable</span>
                                                    @endif
                                                    @if (! empty($section['custom_conditions']))
                                                        · <span class="badge bg-warning-dim text-warning rounded-pill" style="font-size: 9.5px;">Kondisional</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>

                                        @if ($canManage)
                                            <div class="d-flex align-items-center gap-1 flex-shrink-0" @click.stop>
                                                <button type="button" class="btn btn-xs btn-icon btn-outline-secondary"
                                                    wire:click="moveSection({{ $sIdx }}, -1)"
                                                    wire:loading.attr="disabled"
                                                    wire:target="moveSection({{ $sIdx }}, -1)"
                                                    title="Naikkan" @disabled($sIdx === 0)>
                                                    <span wire:loading.remove wire:target="moveSection({{ $sIdx }}, -1)"><em class="icon ni ni-chevron-up"></em></span>
                                                    <span wire:loading wire:target="moveSection({{ $sIdx }}, -1)" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                </button>
                                                <button type="button" class="btn btn-xs btn-icon btn-outline-secondary"
                                                    wire:click="moveSection({{ $sIdx }}, 1)"
                                                    wire:loading.attr="disabled"
                                                    wire:target="moveSection({{ $sIdx }}, 1)"
                                                    title="Turunkan" @disabled($sIdx === count($sections) - 1)>
                                                    <span wire:loading.remove wire:target="moveSection({{ $sIdx }}, 1)"><em class="icon ni ni-chevron-down"></em></span>
                                                    <span wire:loading wire:target="moveSection({{ $sIdx }}, 1)" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                </button>
                                                <button type="button" class="btn btn-xs btn-icon btn-outline-danger"
                                                    wire:confirm="Hapus bagian '{{ $section['title'] }}' beserta seluruh field di dalamnya?"
                                                    wire:click="removeSection({{ $sIdx }})"
                                                    wire:loading.attr="disabled"
                                                    wire:target="removeSection({{ $sIdx }})"
                                                    title="Hapus Bagian">
                                                    <span wire:loading.remove wire:target="removeSection({{ $sIdx }})"><em class="icon ni ni-trash"></em></span>
                                                    <span wire:loading wire:target="removeSection({{ $sIdx }})" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                </button>
                                            </div>
                                        @endif
                                    </div>

                                    <div class="card-inner p-2.5">
                                        <div class="d-flex flex-column gap-2 df-fields-list" data-section-index="{{ $sIdx }}">
                                            @forelse ($section['fields'] ?? [] as $fIdx => $field)
                                                @php
                                                    $fPath = "{$sIdx}.fields.{$fIdx}";
                                                    $isFieldSelected = $selectedTargetPath === $fPath;
                                                    $fType = $field['input_type'] ?? 'text';
                                                    $isRepeaterField = in_array($fType, ['repeater', 'json'], true) || ! empty($field['is_repeatable']);
                                                @endphp
                                                <div class="df-field-item rounded-3 border p-2.5 {{ $isFieldSelected ? 'border-primary df-field-selected' : '' }}"
                                                    draggable="{{ $canManage ? 'true' : 'false' }}"
                                                    data-field-uuid="{{ $field['field_uuid'] ?? '' }}"
                                                    data-section-index="{{ $sIdx }}"
                                                    wire:key="builder-fld-{{ $field['field_uuid'] ?? $fPath }}"
                                                    style="cursor: pointer;"
                                                    wire:click="selectTarget('{{ $fPath }}')">
                                                    <div class="d-flex align-items-center justify-content-between gap-2">
                                                        <div class="d-flex align-items-center gap-2 min-w-0">
                                                            <em class="icon ni ni-menu text-muted df-drag-handle" title="Seret untuk urutkan field"></em>
                                                            <div class="min-w-0">
                                                                <div class="fw-semibold text-dark text-truncate">
                                                                    {{ $field['input_name'] ?: $field['field_key'] }}
                                                                    @if (str_contains((string) ($field['rules'] ?? ''), 'required'))
                                                                        <span class="text-danger">*</span>
                                                                    @endif
                                                                </div>
                                                                <div class="d-flex flex-wrap align-items-center gap-1 mt-0.5">
                                                                    <code class="small" style="font-size: 10.5px;">{{ $field['field_key'] }}</code>
                                                                    <span class="badge bg-primary-dim text-primary rounded-pill" style="font-size: 9.5px;">{{ $fType }}</span>
                                                                    @if (! empty($field['is_sensitive']))
                                                                        <span class="badge bg-danger-dim text-danger rounded-pill" style="font-size: 9.5px;">Sensitif</span>
                                                                    @endif
                                                                    @if (! empty($field['is_searchable']))
                                                                        <span class="badge bg-success-dim text-success rounded-pill" style="font-size: 9.5px;">Searchable</span>
                                                                    @endif
                                                                    @if (! empty($field['custom_conditions']))
                                                                        <span class="badge bg-warning-dim text-warning rounded-pill" style="font-size: 9.5px;">Logic</span>
                                                                    @endif
                                                                </div>
                                                            </div>
                                                        </div>

                                                        @if ($canManage)
                                                            <div class="d-flex align-items-center gap-1 flex-shrink-0" @click.stop>
                                                                @if ($isRepeaterField)
                                                                    <button type="button" class="btn btn-xs btn-outline-primary"
                                                                        wire:click="addChildField('{{ $fPath }}', 'text')"
                                                                        wire:loading.attr="disabled"
                                                                        wire:target="addChildField('{{ $fPath }}', 'text')"
                                                                        title="Tambah Sub-Field">
                                                                        <span wire:loading.remove wire:target="addChildField('{{ $fPath }}', 'text')"><em class="icon ni ni-plus"></em> Sub</span>
                                                                        <span wire:loading wire:target="addChildField('{{ $fPath }}', 'text')" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                                    </button>
                                                                @endif
                                                                <button type="button" class="btn btn-xs btn-icon btn-outline-secondary"
                                                                    wire:click="moveField({{ $sIdx }}, {{ $fIdx }}, -1)"
                                                                    wire:loading.attr="disabled"
                                                                    wire:target="moveField({{ $sIdx }}, {{ $fIdx }}, -1)"
                                                                    @disabled($fIdx === 0)>
                                                                    <span wire:loading.remove wire:target="moveField({{ $sIdx }}, {{ $fIdx }}, -1)"><em class="icon ni ni-chevron-up"></em></span>
                                                                    <span wire:loading wire:target="moveField({{ $sIdx }}, {{ $fIdx }}, -1)" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                                </button>
                                                                <button type="button" class="btn btn-xs btn-icon btn-outline-secondary"
                                                                    wire:click="moveField({{ $sIdx }}, {{ $fIdx }}, 1)"
                                                                    wire:loading.attr="disabled"
                                                                    wire:target="moveField({{ $sIdx }}, {{ $fIdx }}, 1)"
                                                                    @disabled($fIdx === count($section['fields']) - 1)>
                                                                    <span wire:loading.remove wire:target="moveField({{ $sIdx }}, {{ $fIdx }}, 1)"><em class="icon ni ni-chevron-down"></em></span>
                                                                    <span wire:loading wire:target="moveField({{ $sIdx }}, {{ $fIdx }}, 1)" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                                </button>
                                                                <button type="button" class="btn btn-xs btn-icon btn-outline-danger"
                                                                    wire:click="removeFieldByPath('{{ $fPath }}')"
                                                                    wire:loading.attr="disabled"
                                                                    wire:target="removeFieldByPath('{{ $fPath }}')"
                                                                    title="Hapus Field">
                                                                    <span wire:loading.remove wire:target="removeFieldByPath('{{ $fPath }}')"><em class="icon ni ni-trash"></em></span>
                                                                    <span wire:loading wire:target="removeFieldByPath('{{ $fPath }}')" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                                </button>
                                                            </div>
                                                        @endif
                                                    </div>

                                                    @if (! empty($field['children']))
                                                        <div class="mt-2 ps-3 border-start border-2 border-primary-subtle d-flex flex-column gap-1.5" @click.stop>
                                                            @foreach ($field['children'] as $cIdx => $child)
                                                                @php
                                                                    $cPath = "{$fPath}.children.{$cIdx}";
                                                                    $isChildSelected = $selectedTargetPath === $cPath;
                                                                @endphp
                                                                <div class="p-2 rounded border df-child-item d-flex align-items-center justify-content-between gap-2 {{ $isChildSelected ? 'border-primary df-field-selected' : '' }}"
                                                                    wire:key="builder-child-{{ $child['field_uuid'] ?? $cPath }}"
                                                                    wire:click="selectTarget('{{ $cPath }}')">
                                                                    <div class="min-w-0">
                                                                        <div class="small fw-semibold text-dark text-truncate">{{ $child['input_name'] ?: $child['field_key'] }}</div>
                                                                        <code style="font-size: 10px;">{{ $child['field_key'] }} ({{ $child['input_type'] ?? 'text' }})</code>
                                                                    </div>
                                                                    @if ($canManage)
                                                                        <button type="button" class="btn btn-xs btn-icon btn-outline-danger" @click.stop
                                                                            wire:click="removeFieldByPath('{{ $cPath }}')"
                                                                            wire:loading.attr="disabled"
                                                                            wire:target="removeFieldByPath('{{ $cPath }}')">
                                                                            <span wire:loading.remove wire:target="removeFieldByPath('{{ $cPath }}')"><em class="icon ni ni-trash"></em></span>
                                                                            <span wire:loading wire:target="removeFieldByPath('{{ $cPath }}')" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                                        </button>
                                                                    @endif
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                </div>
                                            @empty
                                                <div class="text-center text-muted small py-3">
                                                    Belum ada field. Pilih tipe field di panel kiri untuk menambahkan.
                                                </div>
                                            @endforelse
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="alert df-empty-alert border text-center">Belum ada bagian pada formulir ini.</div>
                            @endforelse
                        </div>
                    </div>

                    {{-- KOLOM 3: Field / Section Inspector + Validation Configurator + Conditional Logic Editor --}}
                    <div class="col-lg-4">
                        <div class="card df-builder-card border-0 shadow-sm">
                            <div class="card-header df-builder-card-header border-bottom py-2.5 px-3">
                                <h6 class="mb-0 fw-bold text-dark">
                                    <em class="icon ni ni-setting text-primary me-1"></em>
                                    @if ($selectedIsSection)
                                        Inspektur Bagian
                                    @elseif ($selectedField)
                                        Inspektur Field
                                    @else
                                        Inspektur Properti
                                    @endif
                                </h6>
                            </div>

                            <div class="card-inner p-3" style="max-height: 75vh; overflow-y: auto;">
                                @if ($selectedIsSection && $selectedSection !== null)
                                    <div class="d-flex flex-column gap-3">
                                        <div>
                                            <label class="form-label small fw-bold text-dark">Judul Bagian</label>
                                            <input type="text" class="form-control" wire:model.live.debounce.400ms="sections.{{ $selectedSectionIdx }}.title" @disabled(! $canManage)>
                                        </div>
                                        <div>
                                            <label class="form-label small fw-bold text-dark">Deskripsi Bagian</label>
                                            <textarea class="form-control" rows="2" wire:model.live.debounce.400ms="sections.{{ $selectedSectionIdx }}.description" @disabled(! $canManage)></textarea>
                                        </div>
                                        <div class="form-check form-switch d-flex align-items-center gap-1.5">
                                            <input class="form-check-input" type="checkbox" id="secRepeatableSwitch" wire:model.live="sections.{{ $selectedSectionIdx }}.is_repeatable" @disabled(! $canManage)>
                                            <label class="form-check-label small fw-semibold" for="secRepeatableSwitch">Bagian Berulang (Repeatable Section)</label>
                                            <x-custom.tooltip-hint text="Aktifkan jika pengisi formulir diperbolehkan menambah baris isian bagian ini berkali-kali, misalnya daftar riwayat pekerjaan atau daftar anggota keluarga." />
                                        </div>

                                        <hr class="my-1">

                                        @include('livewire.extensions.dynamic-forms.partials.conditional-logic-editor', [
                                            'targetPath' => "section:{$selectedSectionIdx}",
                                            'conditions' => $selectedSection['custom_conditions'] ?? [],
                                            'fieldKeys' => $this->allFieldKeys,
                                            'canManage' => $canManage,
                                            'modelPrefix' => "sections.{$selectedSectionIdx}.custom_conditions",
                                        ])
                                    </div>
                                @elseif (is_array($selectedField))
                                    <div class="d-flex flex-column gap-3">
                                        <div>
                                            <label class="form-label small fw-bold text-dark">Label Field</label>
                                            <input type="text" class="form-control" wire:model.live.debounce.300ms="sections.{{ $selectedTargetPath }}.input_name" @disabled(! $canManage)>
                                        </div>

                                        <div class="row g-2">
                                            <div class="col-7">
                                                <label class="form-label small fw-bold text-dark d-inline-flex align-items-center gap-1">
                                                    <span>Field Key</span>
                                                    <x-custom.tooltip-hint text="Nama kode unik tanpa spasi untuk menyimpan jawaban pertanyaan ini di database, contoh: nomor_telepon." />
                                                </label>
                                                <input type="text" class="form-control font-monospace" wire:model.live.debounce.300ms="sections.{{ $selectedTargetPath }}.field_key" @disabled(! $canManage)>
                                            </div>
                                            <div class="col-5">
                                                <label class="form-label small fw-bold text-dark">Tipe Field</label>
                                                <div wire:ignore wire:key="df-fld-type-{{ md5((string) $selectedTargetPath . '|' . ($selectedField['field_uuid'] ?? '')) }}">
                                                    <select class="form-select df-inspector-select2" data-search="on" wire:model.live="sections.{{ $selectedTargetPath }}.input_type" @disabled(! $canManage)>
                                                        @foreach ($this->availableFieldTypes as $ft)
                                                            <option value="{{ $ft['type'] }}">{{ $ft['label'] }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="small text-muted d-inline-flex align-items-center gap-1 flex-wrap">
                                            <span>UUID Stabil: <code class="user-select-all">{{ $selectedField['field_uuid'] ?? '-' }}</code></span>
                                            <x-custom.tooltip-hint text="Kode pengenal permanen agar data jawaban lama tidak hilang atau tertukar meskipun label pertanyaan diganti." />
                                        </div>

                                        <div class="row g-2">
                                            <div class="col-6">
                                                <label class="form-label small fw-bold text-dark">Placeholder</label>
                                                <input type="text" class="form-control form-control-sm" wire:model.live.debounce.300ms="sections.{{ $selectedTargetPath }}.placeholder" @disabled(! $canManage)>
                                            </div>
                                            <div class="col-6">
                                                <label class="form-label small fw-bold text-dark">Lebar Kolom</label>
                                                <div wire:ignore wire:key="df-fld-width-{{ md5((string) $selectedTargetPath . '|' . ($selectedField['field_uuid'] ?? '')) }}">
                                                    <select class="form-select form-select-sm df-inspector-select2" data-search="on" wire:model.live="sections.{{ $selectedTargetPath }}.layout_config.width_percentage" @disabled(! $canManage)>
                                                        <option value="100">100% (Full)</option>
                                                        <option value="75">75% (9 Col)</option>
                                                        <option value="50">50% (Half)</option>
                                                        <option value="33">33% (Third)</option>
                                                        <option value="25">25% (Quarter)</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>

                                        <div>
                                            <label class="form-label small fw-bold text-dark">Keterangan / Petunjuk</label>
                                            <input type="text" class="form-control form-control-sm" wire:model.live.debounce.300ms="sections.{{ $selectedTargetPath }}.input_desc" @disabled(! $canManage)>
                                        </div>

                                        <div class="d-flex flex-wrap gap-3">
                                            <div class="form-check form-switch d-inline-flex align-items-center gap-1.5">
                                                <input class="form-check-input" type="checkbox" id="fldSearchable" wire:model.live="sections.{{ $selectedTargetPath }}.is_searchable" @disabled(! $canManage)>
                                                <label class="form-check-label small" for="fldSearchable">Searchable (Terindeks)</label>
                                                <x-custom.tooltip-hint text="Aktifkan agar isi kolom ini bisa dicari langsung di daftar pengajuan dan dihitung grafiknya pada halaman Laporan." />
                                            </div>
                                            <div class="form-check form-switch d-inline-flex align-items-center gap-1.5">
                                                <input class="form-check-input" type="checkbox" id="fldSensitive" wire:model.live="sections.{{ $selectedTargetPath }}.is_sensitive" @disabled(! $canManage)>
                                                <label class="form-check-label small text-danger fw-semibold" for="fldSensitive">Data Sensitif (Masking &amp; Audit)</label>
                                                <x-custom.tooltip-hint text="Sensor otomatis sebagian teks data pribadi (seperti NIK/No. Rekening) dengan tanda bintang (*) dan catat di log keamanan setiap kali dibuka." />
                                            </div>
                                        </div>

                                        @if (in_array($selectedField['input_type'] ?? '', ['repeater', 'json'], true) || ! empty($selectedField['is_repeatable']))
                                            <div class="row g-2">
                                                <div class="col-6">
                                                    <label class="form-label small fw-bold text-dark d-inline-flex align-items-center gap-1">
                                                        <span>Min Baris</span>
                                                        <x-custom.tooltip-hint text="Jumlah baris minimal yang wajib diisi pada kolom berulang (Repeater) ini." />
                                                    </label>
                                                    <input type="number" min="0" class="form-control form-control-sm" wire:model.live="sections.{{ $selectedTargetPath }}.min_rows" @disabled(! $canManage)>
                                                </div>
                                                <div class="col-6">
                                                    <label class="form-label small fw-bold text-dark d-inline-flex align-items-center gap-1">
                                                        <span>Max Baris</span>
                                                        <x-custom.tooltip-hint text="Batas maksimal baris berulang yang boleh ditambahkan pengisi." />
                                                    </label>
                                                    <input type="number" min="1" class="form-control form-control-sm" wire:model.live="sections.{{ $selectedTargetPath }}.max_rows" @disabled(! $canManage)>
                                                </div>
                                            </div>
                                        @endif

                                        @if (in_array($selectedField['input_type'] ?? '', ['select', 'multi_select', 'radio', 'checkbox'], true))
                                            <div class="border rounded-3 p-2.5 df-subpanel">
                                                <div class="d-flex align-items-center justify-content-between mb-2">
                                                    <span class="small fw-bold text-dark">Daftar Opsi Pilihan</span>
                                                    @if ($canManage)
                                                        <button type="button" class="btn btn-xs btn-outline-primary"
                                                            wire:click="addFieldOption('{{ $selectedTargetPath }}')"
                                                            wire:loading.attr="disabled"
                                                            wire:target="addFieldOption('{{ $selectedTargetPath }}')">
                                                            <span wire:loading.remove wire:target="addFieldOption('{{ $selectedTargetPath }}')"><em class="icon ni ni-plus"></em> Opsi</span>
                                                            <span wire:loading wire:target="addFieldOption('{{ $selectedTargetPath }}')" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                        </button>
                                                    @endif
                                                </div>
                                                @foreach ((array) ($selectedField['options'] ?? []) as $oIdx => $opt)
                                                    @if (is_array($opt) && array_key_exists('label', $opt))
                                                        <div class="row g-1 mb-1.5 align-items-center">
                                                            <div class="col-5">
                                                                <input type="text" class="form-control form-control-xs" placeholder="Label" wire:model.live.debounce.300ms="sections.{{ $selectedTargetPath }}.options.{{ $oIdx }}.label" @disabled(! $canManage)>
                                                            </div>
                                                            <div class="col-5">
                                                                <input type="text" class="form-control form-control-xs font-monospace" placeholder="Value" wire:model.live.debounce.300ms="sections.{{ $selectedTargetPath }}.options.{{ $oIdx }}.value" @disabled(! $canManage)>
                                                            </div>
                                                            <div class="col-2 text-end">
                                                                @if ($canManage)
                                                                    <button type="button" class="btn btn-xs btn-outline-danger"
                                                                        wire:click="removeFieldOption('{{ $selectedTargetPath }}', {{ $oIdx }})"
                                                                        wire:loading.attr="disabled"
                                                                        wire:target="removeFieldOption('{{ $selectedTargetPath }}', {{ $oIdx }})">
                                                                        <span wire:loading.remove wire:target="removeFieldOption('{{ $selectedTargetPath }}', {{ $oIdx }})"><em class="icon ni ni-cross"></em></span>
                                                                        <span wire:loading wire:target="removeFieldOption('{{ $selectedTargetPath }}', {{ $oIdx }})" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                                    </button>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    @endif
                                                @endforeach

                                                <div class="mt-2">
                                                    <label class="form-label small fw-bold text-dark mb-1 d-inline-flex align-items-center gap-1">
                                                        <span>Cascading `depends_on` (Opsional)</span>
                                                        <x-custom.tooltip-hint text="Saring pilihan dropdown ini secara bertingkat mengikuti jawaban pada kolom lain sebelumnya." />
                                                    </label>
                                                    <div wire:ignore wire:key="df-fld-deps-{{ md5((string) $selectedTargetPath . '|' . ($selectedField['field_uuid'] ?? '') . '|' . json_encode($this->allFieldKeys)) }}">
                                                        <select class="form-select form-select-sm df-inspector-select2" data-search="on" wire:model.live="sections.{{ $selectedTargetPath }}.depends_on" @disabled(! $canManage)>
                                                            <option value="">-- Tidak bergantung field lain --</option>
                                                            @foreach ($this->allFieldKeys as $fk)
                                                                @if ($fk['value'] !== ($selectedField['field_key'] ?? ''))
                                                                    <option value="{{ $fk['value'] }}">{{ $fk['label'] }}</option>
                                                                @endif
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                </div>
                                            </div>
                                        @endif

                                        {{-- VALIDATION CONFIGURATOR UI --}}
                                        <div class="border rounded-3 p-2.5 df-subpanel">
                                            <div class="d-flex align-items-center justify-content-between mb-2">
                                                <span class="small fw-bold text-dark d-inline-flex align-items-center gap-1">
                                                    <em class="icon ni ni-shield-check text-success"></em>
                                                    <span>Konfigurator Validasi</span>
                                                    <x-custom.tooltip-hint text="Atur syarat pemeriksaan otomatis (misalnya wajib diisi, harus berupa angka, ukuran berkas maksimal, atau tidak boleh kembar) sebelum formulir dapat dikirim." />
                                                </span>
                                            </div>

                                            <div class="d-flex flex-wrap gap-2 mb-2">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" id="valRequired" wire:model.live="validationEditor.required" @disabled(! $canManage)>
                                                    <label class="form-check-label small fw-semibold" for="valRequired">Required</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" id="valNumeric" wire:model.live="validationEditor.numeric" @disabled(! $canManage)>
                                                    <label class="form-check-label small" for="valNumeric">Numeric</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" id="valInteger" wire:model.live="validationEditor.integer" @disabled(! $canManage)>
                                                    <label class="form-check-label small" for="valInteger">Integer</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" id="valDecimal" wire:model.live="validationEditor.decimal" @disabled(! $canManage)>
                                                    <label class="form-check-label small" for="valDecimal">Decimal</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" id="valEmail" wire:model.live="validationEditor.email" @disabled(! $canManage)>
                                                    <label class="form-check-label small" for="valEmail">Email</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" id="valUrl" wire:model.live="validationEditor.url" @disabled(! $canManage)>
                                                    <label class="form-check-label small" for="valUrl">URL</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" id="valUnique" wire:model.live="validationEditor.unique_in_form" @disabled(! $canManage)>
                                                    <label class="form-check-label small" for="valUnique">Unique in Form</label>
                                                </div>
                                            </div>

                                            <div class="row g-2 mb-2">
                                                <div class="col-4">
                                                    <label class="form-label small mb-0">Min</label>
                                                    <input type="text" class="form-control form-control-xs" wire:model.live.debounce.300ms="validationEditor.min" placeholder="e.g. 3" @disabled(! $canManage)>
                                                </div>
                                                <div class="col-4">
                                                    <label class="form-label small mb-0">Max</label>
                                                    <input type="text" class="form-control form-control-xs" wire:model.live.debounce.300ms="validationEditor.max" placeholder="e.g. 100" @disabled(! $canManage)>
                                                </div>
                                                <div class="col-4">
                                                    <label class="form-label small mb-0">Digits</label>
                                                    <input type="number" class="form-control form-control-xs" wire:model.live.debounce.300ms="validationEditor.digits" placeholder="e.g. 16" @disabled(! $canManage)>
                                                </div>
                                            </div>

                                            <div class="row g-2 mb-2">
                                                <div class="col-6">
                                                    <label class="form-label small mb-0">Date After</label>
                                                    <input type="text" class="form-control form-control-xs" wire:model.live.debounce.300ms="validationEditor.date_after" placeholder="today / YYYY-MM-DD" @disabled(! $canManage)>
                                                </div>
                                                <div class="col-6">
                                                    <label class="form-label small mb-0">Date Before</label>
                                                    <input type="text" class="form-control form-control-xs" wire:model.live.debounce.300ms="validationEditor.date_before" placeholder="today / YYYY-MM-DD" @disabled(! $canManage)>
                                                </div>
                                            </div>

                                            <div class="row g-2 mb-2">
                                                <div class="col-7">
                                                    <label class="form-label small mb-0">MIME Types</label>
                                                    <input type="text" class="form-control form-control-xs" wire:model.live.debounce.300ms="validationEditor.mimes" placeholder="pdf,jpg,png" @disabled(! $canManage)>
                                                </div>
                                                <div class="col-5">
                                                    <label class="form-label small mb-0">Max Size (KB)</label>
                                                    <input type="number" class="form-control form-control-xs" wire:model.live.debounce.300ms="validationEditor.max_size" placeholder="2048" @disabled(! $canManage)>
                                                </div>
                                            </div>

                                            <div class="mb-2">
                                                <label class="form-label small mb-0">Regex Pattern</label>
                                                <input type="text" class="form-control form-control-xs font-monospace" wire:model.live.debounce.300ms="validationEditor.regex" placeholder="/^[A-Z0-9]+$/" @disabled(! $canManage)>
                                            </div>

                                            <div class="mb-2">
                                                <label class="form-label small mb-0">Whitelist `in:` (pisahkan koma)</label>
                                                <input type="text" class="form-control form-control-xs" wire:model.live.debounce.300ms="validationEditor.in_options" placeholder="Ya,Tidak" @disabled(! $canManage)>
                                            </div>

                                            <div>
                                                <label class="form-label small mb-0">Compiled Rules String</label>
                                                <input type="text" class="form-control form-control-xs font-monospace" wire:model.live.debounce.400ms="sections.{{ $selectedTargetPath }}.rules" @disabled(! $canManage)>
                                            </div>
                                        </div>

                                        {{-- CONDITIONAL LOGIC EDITOR UI --}}
                                        @include('livewire.extensions.dynamic-forms.partials.conditional-logic-editor', [
                                            'targetPath' => $selectedTargetPath,
                                            'conditions' => $selectedField['custom_conditions'] ?? [],
                                            'fieldKeys' => $this->allFieldKeys,
                                            'canManage' => $canManage,
                                            'modelPrefix' => "sections.{$selectedTargetPath}.custom_conditions",
                                        ])
                                    </div>
                                @else
                                    <div class="text-center text-muted py-5 small">
                                        Pilih salah satu bagian atau field di canvas tengah untuk mengonfigurasi properti, validasi, dan logika kondisionalnya.
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @elseif ($activeTab === 'preview')
                <div class="card df-builder-card border-0 shadow-sm">
                    <div class="card-inner p-4">
                        @if (empty($previewData['fields']))
                            <div class="text-center text-muted py-5">Tambahkan bagian & field untuk melihat pratinjau langsung.</div>
                        @else
                            <x-custom.forms.dinamis-form
                                :fields="$previewData['fields']"
                                :field-details="$previewData['details']"
                                :formdata="$previewData['data']"
                                :ids="null"
                                :show-submit="false" />
                        @endif
                    </div>
                </div>
            @elseif ($activeTab === 'versions')
                <div class="card df-builder-card border-0 shadow-sm">
                    <div class="p-0 card-inner table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="user-table-head table-light text-muted small text-uppercase">
                                <tr>
                                    <th>
                                        <span class="d-inline-flex align-items-center gap-1">
                                            <span>Versi</span>
                                            <x-custom.tooltip-hint text="Setiap kali dipublikasikan, sistem membekukan salinan skema (Snapshot) agar data pengajuan pada versi tersebut tetap akurat selamanya." />
                                        </span>
                                    </th>
                                    <th>Tanggal Publikasi</th>
                                    <th>Dipublikasikan Oleh</th>
                                    <th>Jumlah Bagian</th>
                                    <th class="text-end pe-4">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($this->versions as $version)
                                    <tr class="user-row-item" wire:key="ver-{{ $version->id }}">
                                        <td>
                                            <span class="badge badge-soft-indigo rounded-pill px-2.5 py-1 fw-bold">v{{ $version->version_number }}</span>
                                            @if ($currentVersionNumber === $version->version_number)
                                                <span class="badge badge-soft-emerald rounded-pill ms-1">Aktif</span>
                                            @endif
                                        </td>
                                        <td>{{ $version->published_at?->format('d M Y H:i') ?? '-' }}</td>
                                        <td>{{ $version->publisher?->name ?? 'Sistem' }}</td>
                                        <td>{{ count($version->schema_snapshot['sections'] ?? []) }} Bagian</td>
                                        <td class="text-end pe-4">
                                            <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-3"
                                                wire:click="inspectVersion({{ $version->id }})"
                                                wire:loading.attr="disabled"
                                                wire:target="inspectVersion({{ $version->id }})"
                                                data-bs-toggle="tooltip"
                                                data-bs-title="Buka rekaman utuh struktur pertanyaan pada edisi versi ini">
                                                <span wire:loading.remove wire:target="inspectVersion({{ $version->id }})"><em class="icon ni ni-code me-1"></em>Lihat Snapshot JSON</span>
                                                <span wire:loading wire:target="inspectVersion({{ $version->id }})" style="display: none;"><span class="spinner-border spinner-border-sm me-1"></span>Memuat...</span>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <x-custom.table.empty-state colspan="5" icon="ni-history" title="Belum ada versi dipublikasikan" description="Klik 'Publikasikan Versi Baru' untuk membuat snapshot skema immutable pertama." />
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

        </div>
    </div>

    <!-- Modal Snapshot Versi -->
    <div class="modal fade" id="versionSnapshotModal" tabindex="-1" aria-hidden="true" wire:ignore.self>
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content df-modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-header df-modal-header border-bottom px-4 py-3">
                    <h5 class="modal-title fw-bold text-dark">Snapshot Skema Versi v{{ $inspectingVersionNumber }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body df-modal-body p-4">
                    <pre class="p-3 rounded-3 border small mb-0 df-json-pre" style="max-height: 60vh; overflow: auto;">{{ json_encode($inspectingVersionSnapshot ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                </div>
                <div class="modal-footer df-modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <style>
        .df-builder-card { background: #ffffff; }
        .df-builder-card-header { background: #f8fafc; }
        .df-subpanel { background: #f8fafc; border-color: #e2e8f0 !important; }
        .df-field-item { background: #ffffff; border-color: #e2e8f0 !important; transition: all 0.15s ease; }
        .df-child-item { background: #f8fafc; border-color: #e2e8f0 !important; }
        .df-empty-alert { background: #f8fafc; border-color: #e2e8f0 !important; color: #64748b; }
        .df-field-selected { background: rgba(79, 70, 229, 0.05) !important; }
        .df-palette-btn { color: #334155 !important; border-color: #e2e8f0 !important; background: #f8fafc !important; }
        .df-palette-btn:hover { border-color: var(--app-primary, #4f46e5) !important; color: var(--app-primary, #4f46e5) !important; }
        .df-json-pre { background: #f8fafc; color: #0f172a; }
        .df-modal-content, .df-modal-body { background: #ffffff; }
        .df-modal-header, .df-modal-footer { background: #f8fafc; }

        .dark-mode .df-builder-card,
        [data-theme="dark"] .df-builder-card,
        [data-bs-theme="dark"] .df-builder-card,
        html.dark-mode .df-builder-card,
        body.dark-mode .df-builder-card,
        .dark-mode .df-field-item,
        [data-theme="dark"] .df-field-item,
        [data-bs-theme="dark"] .df-field-item,
        html.dark-mode .df-field-item,
        body.dark-mode .df-field-item,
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
        .dark-mode .df-builder-card-header,
        [data-theme="dark"] .df-builder-card-header,
        [data-bs-theme="dark"] .df-builder-card-header,
        html.dark-mode .df-builder-card-header,
        body.dark-mode .df-builder-card-header,
        .dark-mode .df-subpanel,
        [data-theme="dark"] .df-subpanel,
        [data-bs-theme="dark"] .df-subpanel,
        html.dark-mode .df-subpanel,
        body.dark-mode .df-subpanel,
        .dark-mode .df-palette-btn,
        [data-theme="dark"] .df-palette-btn,
        [data-bs-theme="dark"] .df-palette-btn,
        html.dark-mode .df-palette-btn,
        body.dark-mode .df-palette-btn,
        .dark-mode .df-json-pre,
        [data-theme="dark"] .df-json-pre,
        [data-bs-theme="dark"] .df-json-pre,
        html.dark-mode .df-json-pre,
        body.dark-mode .df-json-pre,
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
            color: #e2e8f0 !important;
        }
        .dark-mode .df-builder-card .text-dark,
        [data-theme="dark"] .df-builder-card .text-dark,
        [data-bs-theme="dark"] .df-builder-card .text-dark,
        html.dark-mode .df-builder-card .text-dark,
        body.dark-mode .df-builder-card .text-dark,
        .dark-mode .df-modal-content .text-dark,
        [data-theme="dark"] .df-modal-content .text-dark,
        [data-bs-theme="dark"] .df-modal-content .text-dark,
        html.dark-mode .df-modal-content .text-dark,
        body.dark-mode .df-modal-content .text-dark {
            color: #f1f5f9 !important;
        }
        .dark-mode .df-child-item,
        [data-theme="dark"] .df-child-item,
        [data-bs-theme="dark"] .df-child-item,
        html.dark-mode .df-child-item,
        body.dark-mode .df-child-item,
        .dark-mode .df-empty-alert,
        [data-theme="dark"] .df-empty-alert,
        [data-bs-theme="dark"] .df-empty-alert,
        html.dark-mode .df-empty-alert,
        body.dark-mode .df-empty-alert {
            background: #192534 !important;
            border-color: #203247 !important;
            color: #cbd5e1 !important;
        }
        .dark-mode .df-field-selected,
        [data-theme="dark"] .df-field-selected,
        [data-bs-theme="dark"] .df-field-selected,
        html.dark-mode .df-field-selected,
        body.dark-mode .df-field-selected {
            background: rgba(99, 102, 241, 0.16) !important;
            border-color: #6366f1 !important;
        }
    </style>

    <script @nonce>
        document.addEventListener('livewire:init', () => {
            Livewire.on('open-version-snapshot-modal', () => {
                const el = document.getElementById('versionSnapshotModal');
                if (el && typeof bootstrap !== 'undefined') {
                    bootstrap.Modal.getOrCreateInstance(el).show();
                }
            });

            let draggedSectionKey = null;
            let draggedFieldUuid = null;
            let draggedFieldSection = null;

            const bindDragAndDrop = () => {
                const canvas = document.getElementById('dfSectionsCanvas');
                if (!canvas) return;

                canvas.querySelectorAll('.df-section-item').forEach((secEl) => {
                    secEl.addEventListener('dragstart', (e) => {
                        if (e.target !== secEl) return;
                        draggedSectionKey = secEl.getAttribute('data-section-key');
                        e.dataTransfer.effectAllowed = 'move';
                    });
                    secEl.addEventListener('dragover', (e) => {
                        if (draggedSectionKey) e.preventDefault();
                    });
                    secEl.addEventListener('drop', (e) => {
                        if (!draggedSectionKey) return;
                        e.preventDefault();
                        const targetKey = secEl.getAttribute('data-section-key');
                        if (!targetKey || targetKey === draggedSectionKey) return;
                        const items = Array.from(canvas.querySelectorAll(':scope > .df-section-item'));
                        const keys = items.map(el => el.getAttribute('data-section-key')).filter(Boolean);
                        const fromIdx = keys.indexOf(draggedSectionKey);
                        const toIdx = keys.indexOf(targetKey);
                        if (fromIdx > -1 && toIdx > -1) {
                            keys.splice(fromIdx, 1);
                            keys.splice(toIdx, 0, draggedSectionKey);
                            @this.reorderSections(keys);
                        }
                        draggedSectionKey = null;
                    });
                });

                canvas.querySelectorAll('.df-field-item').forEach((fldEl) => {
                    fldEl.addEventListener('dragstart', (e) => {
                        e.stopPropagation();
                        draggedFieldUuid = fldEl.getAttribute('data-field-uuid');
                        draggedFieldSection = fldEl.getAttribute('data-section-index');
                        e.dataTransfer.effectAllowed = 'move';
                    });
                    fldEl.addEventListener('dragover', (e) => {
                        if (draggedFieldUuid && fldEl.getAttribute('data-section-index') === draggedFieldSection) {
                            e.preventDefault();
                        }
                    });
                    fldEl.addEventListener('drop', (e) => {
                        if (!draggedFieldUuid) return;
                        e.stopPropagation();
                        e.preventDefault();
                        const secIdx = fldEl.getAttribute('data-section-index');
                        const targetUuid = fldEl.getAttribute('data-field-uuid');
                        if (secIdx !== draggedFieldSection || !targetUuid || targetUuid === draggedFieldUuid) return;
                        const listEl = canvas.querySelector(`.df-fields-list[data-section-index="${secIdx}"]`);
                        if (!listEl) return;
                        const uuids = Array.from(listEl.querySelectorAll(':scope > .df-field-item')).map(el => el.getAttribute('data-field-uuid')).filter(Boolean);
                        const fromIdx = uuids.indexOf(draggedFieldUuid);
                        const toIdx = uuids.indexOf(targetUuid);
                        if (fromIdx > -1 && toIdx > -1) {
                            uuids.splice(fromIdx, 1);
                            uuids.splice(toIdx, 0, draggedFieldUuid);
                            @this.reorderFields(parseInt(secIdx, 10), uuids);
                        }
                        draggedFieldUuid = null;
                    });
                });
            };

            const initInspectorSelect2 = (attempts = 0) => {
                if (typeof window.jQuery === 'undefined' || typeof window.jQuery.fn.select2 === 'undefined') {
                    if (attempts < 20) {
                        setTimeout(() => initInspectorSelect2(attempts + 1), 150);
                    }
                    return;
                }

                window.jQuery('.df-inspector-select2').each(function () {
                    const $el = window.jQuery(this);
                    if ($el.data('select2')) {
                        return;
                    }
                    $el.select2({
                        width: '100%',
                        dropdownAutoWidth: false,
                        minimumResultsForSearch: 0,
                    }).on('select2:select select2:clear', function () {
                        this.dispatchEvent(new Event('change', { bubbles: true }));
                    });
                });
            };

            initInspectorSelect2();
            bindDragAndDrop();
            Livewire.hook('morphed', () => {
                bindDragAndDrop();
                setTimeout(() => initInspectorSelect2(), 30);
            });
        });
    </script>
</div>
