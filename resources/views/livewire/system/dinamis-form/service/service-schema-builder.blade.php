<div wire:init="loadDataInit">
    @php
        $tipeFieldOptions = [
            ['value' => 'text', 'label' => 'Teks Pendek (Text)'],
            ['value' => 'textarea', 'label' => 'Teks Panjang (Textarea)'],
            ['value' => 'number', 'label' => 'Angka (Number)'],
            ['value' => 'email', 'label' => 'Email'],
            ['value' => 'phone', 'label' => 'Nomor Telepon'],
            ['value' => 'date', 'label' => 'Tanggal (Date)'],
            ['value' => 'datetime', 'label' => 'Tanggal & Waktu (DateTime)'],
            ['value' => 'select2', 'label' => 'Pilihan Dropdown (Select2)'],
            ['value' => 'multi_select', 'label' => 'Pilihan Jamak Dropdown'],
            ['value' => 'checkbox', 'label' => 'Pilihan Jamak (Checkbox)'],
            ['value' => 'toggle', 'label' => 'Sakelar Ya/Tidak (Toggle)'],
            ['value' => 'json', 'label' => 'Repeater / Sub-Data (Nested/JSON)'],
            ['value' => 'file', 'label' => 'Upload File / Dokumen'],
            ['value' => 'photo', 'label' => 'Foto Kamera / Bukti Foto'],
            ['value' => 'map', 'label' => 'Titik Koordinat Peta (Map)'],
        ];

        $lebarKolomOptions = [
            ['value' => 'col-md-12 mb-3', 'label' => 'Penuh (col-12)'],
            ['value' => 'col-md-6 mb-3', 'label' => 'Setengah (col-6)'],
            ['value' => 'col-md-4 mb-3', 'label' => 'Sepertiga (col-4)'],
            ['value' => 'col-md-3 mb-3', 'label' => 'Seperempat (col-3)'],
        ];

        $formSelectOptions = [
            ['value' => '', 'label' => '-- Buat Form Baru Khusus Layanan Ini --'],
        ];
        foreach ($allForms as $formItem) {
            $formSelectOptions[] = [
                'value' => (string) $formItem->id,
                'label' => $formItem->name.' (slug: '.$formItem->slug.')',
            ];
        }
    @endphp

    <x-custom.table.executive-header
        theme="blue"
        :title="'Form Builder: ' . $service->name"
        statusLabel="Perancang Formulir Layanan"
        :badge="$isInherited ? 'Mewarisi Form Induk' : 'Form Mandiri'"
        icon="ni-layout-alt"
        tooltip="Rancang daftar pertanyaan dan kolom isian yang akan ditampilkan kepada pemohon saat mendaftar layanan ini."
        description="Atur tautan formulir, bagian (section), serta field bertingkat (nested) dengan penyimpanan aman berbasis kode pengenal tetap (UUID).">
        <x-slot:actions>
            <x-custom.table.header-action-button
                icon="ni-arrow-left"
                label="Kembali"
                tooltip="Kembali ke halaman daftar Manajemen Katalog Layanan"
                variant="ghost"
                :href="route('admin.forms.services.index')" />

            <x-custom.table.header-action-button
                icon="ni-setting-alt"
                label="Pengaturan Status & SOP"
                tooltip="Atur tahapan verifikasi dan status penyelesaian untuk layanan ini"
                variant="primary"
                :href="route('admin.forms.services.status.service', $service->id)" />
        </x-slot:actions>

        @if (! empty($standaloneBuilderUrl))
            <x-slot:moreActions>
                <x-custom.table.header-more-item
                    icon="ni-external"
                    iconClass="text-info"
                    label="Buka Form Builder Studio"
                    :href="$standaloneBuilderUrl"
                    data-bs-toggle="tooltip"
                    data-bs-placement="left"
                    data-bs-title="Buka editor lengkap dengan katalog validasi lanjutan, logika kondisional, dan riwayat versi" />
            </x-slot:moreActions>
        @endif
    </x-custom.table.executive-header>

    @if (! $readyToLoad)
        <x-custom.shimmer.cards-grid :count="2" />
    @else
    <div class="nk-block">
        @if ($isInherited)
            <div class="alert alert-info alert-icon">
                <em class="icon ni ni-info"></em> <strong>Form Mewarisi (Inherited)!</strong>
                Layanan ini sedang mengambil struktur form bawaan dari layanan induknya (<strong>{{ $parentName }}</strong>).
                Jika Anda melakukan perubahan dan menyimpannya di sini, layanan ini akan memiliki form khusus sendiri.
            </div>
        @endif

        @if (! $isInherited && $service->parent)
            <div class="alert alert-warning alert-icon d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
                <div>
                    <em class="icon ni ni-alert-circle"></em> <strong>Form Mandiri.</strong>
                    Layanan ini menggunakan form sendiri (tidak mewarisi dari induk).
                </div>
                @if ($canManage)
                    <button type="button"
                        class="btn btn-sm btn-outline-warning d-inline-flex align-items-center gap-1"
                        wire:click="resetInheritance"
                        wire:confirm="Apakah Anda yakin ingin menghapus form khusus ini dan kembali mewarisi form dari induknya?"
                        wire:loading.attr="disabled"
                        wire:target="resetInheritance">
                        <span wire:loading.remove wire:target="resetInheritance">Gunakan Form Induk (Reset)</span>
                        <span wire:loading wire:target="resetInheritance" style="display: none;">
                            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Mereset...
                        </span>
                    </button>
                @endif
            </div>
        @endif

        {{-- Quick Form Picker --}}
        <div class="card card-bordered schema-card-surface mb-4">
            <div class="card-inner py-3 schema-panel-soft">
                <div class="row g-3 align-items-center">
                    <div class="col-md-4">
                        <label class="form-label text-dark fw-bold mb-0 d-inline-flex align-items-center gap-1">
                            <span>Pilih Form Bawaan / Template:</span>
                            <x-custom.tooltip-hint text="Gunakan ulang formulir yang sudah pernah dibuat di Studio, atau pilih opsi buat baru agar layanan ini punya formulir khusus sendiri." />
                        </label>
                        <span class="fs-12px text-soft d-block">Tautkan layanan ke salah satu form terdaftar di studio</span>
                    </div>
                    <div class="col-md-8">
                        <x-custom.forms.select2
                            model="selectedFormId"
                            label="Form Bawaan / Template"
                            :data="$formSelectOptions" />
                        @if ($isUnlinked && empty($sections))
                            <div class="text-warning fs-12px mt-1 fw-semibold">
                                <em class="icon ni ni-info-fill me-1"></em>Tautan form dilepas. Klik <strong>Simpan</strong> untuk melepas form dari layanan, atau tambah seksi baru untuk membuat form mandiri.
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Live Preview Collapse --}}
        <div class="card card-bordered schema-card-surface mb-4">
            <div class="card-inner-group">
                <div class="card-inner card-inner-sm schema-panel-soft" style="cursor: pointer;" data-bs-toggle="collapse"
                    data-bs-target="#collapsePreview">
                    <div class="d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 text-primary d-inline-flex align-items-center gap-1.5">
                            <em class="icon ni ni-eye"></em>
                            <span>Live Preview Form (Dinamis Form Engine)</span>
                            <x-custom.tooltip-hint text="Contoh tampilan nyata formulir sebagaimana yang akan dilihat dan diisi oleh pemohon layanan." />
                        </h6>
                        <em class="icon ni ni-chevron-down"></em>
                    </div>
                </div>
                <div id="collapsePreview" class="collapse show" wire:ignore.self>
                    <div class="card-inner schema-panel-soft">
                        @php
                            $previewData = $this->getPreviewData();
                        @endphp

                        @if (empty($previewData['fields']))
                            <div class="text-center text-muted p-4">
                                <em class="icon ni ni-layout-alt fs-1 mb-2"></em>
                                <p>Tambahkan pertanyaan di form builder untuk melihat <strong>Live Preview</strong> di sini.</p>
                            </div>
                        @else
                            <div class="schema-preview-box p-3 rounded border shadow-sm">
                                <x-custom.forms.dinamis-form
                                    :fields="$previewData['fields']"
                                    :field-details="$previewData['details']"
                                    :formdata="$previewData['data']"
                                    :ids="[]"
                                    :locked-hide="[]"
                                    :locked-disable="[]" />
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Form Builder Editor --}}
        <div class="card card-bordered schema-card-surface">
            <div class="card-inner border-bottom schema-panel-soft">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <h5 class="title mb-0 text-dark d-inline-flex align-items-center gap-1.5">
                        <em class="icon ni ni-edit"></em>
                        <span>Form Builder Editor (Sections &amp; Nested Fields)</span>
                        <x-custom.tooltip-hint text="Susun kelompok pertanyaan (Section) dan tambahkan kolom isian yang dibutuhkan. Anda dapat membuat sub-data berulang sesuai kebutuhan." />
                    </h5>
                    <span class="badge bg-info-dim text-info rounded-pill px-2.5 py-1 fs-11px d-inline-flex align-items-center gap-1"
                        data-bs-toggle="tooltip"
                        data-bs-title="Penyimpanan aman: mengubah nama pertanyaan atau menggeser urutan tidak akan menghapus maupun merusak data pengajuan lama">
                        <em class="icon ni ni-shield-check"></em>
                        <span>Non-Destructive Upsert (UUID Preserved)</span>
                    </span>
                </div>
            </div>
            <div class="card-inner">
                <form wire:submit.prevent="saveSchema">
                    {{-- Form Metadata --}}
                    <div class="row g-3 mb-4 p-3 schema-panel-soft rounded border">
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark">Judul Formulir</label>
                            <input type="text" class="form-control" wire:model="formTitle" placeholder="Nama Formulir" @required(! empty($selectedFormId) || ! empty($sections))>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark">Deskripsi Formulir</label>
                            <input type="text" class="form-control" wire:model="formDescription" placeholder="Deskripsi peruntukan form">
                        </div>
                    </div>

                    {{-- Accordion Sections --}}
                    <div class="accordion" id="accordionSections">
                        @forelse ($sections as $sIdx => $section)
                            <div class="card card-bordered schema-card-surface mb-4 shadow-sm"
                                wire:key="section-{{ $section['id'] ?? $sIdx }}">
                                {{-- Section Header --}}
                                <div class="card-header border-bottom bg-primary-dim d-flex align-items-center justify-content-between p-3 flex-wrap gap-2"
                                    style="border-top-left-radius: 4px; border-top-right-radius: 4px;">
                                    <div class="d-flex align-items-center gap-3 flex-grow-1">
                                        <div class="cursor-pointer text-primary" data-bs-toggle="collapse"
                                            data-bs-target="#collapseSection{{ $sIdx }}">
                                            <em class="icon ni ni-chevron-down fs-4"></em>
                                        </div>
                                        <div class="form-control-wrap w-100">
                                            <div class="form-icon form-icon-left text-primary">
                                                <em class="icon ni ni-layers"></em>
                                            </div>
                                            <input type="text"
                                                class="form-control form-control-lg border-0 bg-transparent text-primary fw-bold"
                                                wire:model.live.debounce.500ms="sections.{{ $sIdx }}.title"
                                                placeholder="Judul Section (misal: Data Keluarga)" style="box-shadow: none;"
                                                required>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="custom-control custom-checkbox d-inline-flex align-items-center gap-1">
                                            <input type="checkbox" class="custom-control-input"
                                                id="rep-sec-{{ $sIdx }}"
                                                wire:model.live="sections.{{ $sIdx }}.is_repeatable">
                                            <label class="custom-control-label fw-bold text-soft"
                                                for="rep-sec-{{ $sIdx }}">Section Repeatable</label>
                                            <x-custom.tooltip-hint text="Centang jika pemohon boleh mengisi bagian ini lebih dari satu kali (berulang), misalnya daftar anggota keluarga atau rincian barang." />
                                        </div>
                                        @if ($canManage)
                                            <button type="button"
                                                class="btn btn-icon btn-xs btn-outline-danger rounded-circle"
                                                wire:click="removeSection({{ $sIdx }})"
                                                wire:loading.attr="disabled"
                                                wire:target="removeSection({{ $sIdx }})"
                                                data-bs-toggle="tooltip"
                                                data-bs-title="Hapus kelompok bagian ini beserta seluruh pertanyaan di dalamnya">
                                                <span wire:loading.remove wire:target="removeSection({{ $sIdx }})">
                                                    <em class="icon ni ni-trash"></em>
                                                </span>
                                                <span wire:loading wire:target="removeSection({{ $sIdx }})" style="display: none;">
                                                    <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                                </span>
                                            </button>
                                        @endif
                                    </div>
                                </div>

                                {{-- Section Body --}}
                                <div id="collapseSection{{ $sIdx }}" class="collapse show" wire:ignore.self>
                                    <div class="card-inner p-4 schema-panel-soft">
                                        <div class="mb-3">
                                            <input type="text" class="form-control form-control-sm schema-input-surface"
                                                wire:model.live.debounce.500ms="sections.{{ $sIdx }}.description"
                                                placeholder="Deskripsi / Catatan Petunjuk Section...">
                                        </div>

                                        @forelse ($section['fields'] as $fIdx => $field)
                                            @include('livewire.system.dinamis-form.service.partials.schema-field-item', [
                                                'field' => $field,
                                                'path' => "{$sIdx}.fields.{$fIdx}",
                                                'level' => 0,
                                                'tipeFieldOptions' => $tipeFieldOptions,
                                                'lebarKolomOptions' => $lebarKolomOptions,
                                            ])
                                        @empty
                                            <div class="text-center text-muted p-4">
                                                <em>Belum ada pertanyaan di section ini.</em>
                                            </div>
                                        @endforelse

                                        @if ($canManage)
                                            <div class="text-center mt-3">
                                                <button type="button"
                                                    class="btn btn-sm btn-primary btn-dim d-inline-flex align-items-center gap-1"
                                                    wire:click="addField({{ $sIdx }})"
                                                    wire:loading.attr="disabled"
                                                    wire:target="addField({{ $sIdx }})"
                                                    data-bs-toggle="tooltip"
                                                    data-bs-title="Tambahkan kolom pertanyaan baru ke dalam bagian ini">
                                                    <span wire:loading.remove wire:target="addField({{ $sIdx }})">
                                                        <em class="icon ni ni-plus me-1"></em>Tambah Field
                                                    </span>
                                                    <span wire:loading wire:target="addField({{ $sIdx }})" style="display: none;">
                                                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Menambahkan...
                                                    </span>
                                                </button>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="text-center text-muted p-5 schema-panel-soft rounded border mb-4">
                                <em class="icon ni ni-inbox fs-1 mb-2"></em>
                                <h5>Belum ada Section</h5>
                                <p>Silakan tambah section untuk memulai membuat form.</p>
                            </div>
                        @endforelse
                    </div>

                    @if ($canManage)
                        <div class="row mt-4">
                            <div class="col-12 text-center">
                                <button type="button"
                                    class="btn btn-outline-primary btn-lg d-inline-flex align-items-center gap-1"
                                    wire:click="addSection"
                                    wire:loading.attr="disabled"
                                    wire:target="addSection"
                                    data-bs-toggle="tooltip"
                                    data-bs-title="Buat kelompok bagian baru untuk memisahkan topik pertanyaan agar formulir lebih rapi">
                                    <span wire:loading.remove wire:target="addSection">
                                        <em class="icon ni ni-plus-c me-1"></em>Tambah Section Baru
                                    </span>
                                    <span wire:loading wire:target="addSection" style="display: none;">
                                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Menambahkan...
                                    </span>
                                </button>
                            </div>
                        </div>

                        <div class="form-group mt-5">
                            <button type="submit"
                                wire:loading.attr="disabled"
                                wire:target="saveSchema"
                                data-bs-toggle="tooltip"
                                data-bs-title="Simpan seluruh susunan bagian dan pertanyaan formulir layanan ini"
                                class="btn btn-primary btn-lg btn-block d-flex align-items-center justify-content-center gap-2">
                                <span wire:loading.remove wire:target="saveSchema">
                                    <em class="icon ni ni-save me-1"></em>Simpan Schema Form Layanan
                                </span>
                                <span wire:loading wire:target="saveSchema" style="display: none;">
                                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Menyimpan Skema...
                                </span>
                            </button>
                        </div>
                    @endif
                </form>
            </div>
        </div>
    </div>
    @endif

    <style>
        .schema-card-surface,
        .schema-preview-box,
        .schema-field-card,
        .schema-input-surface {
            background-color: #ffffff;
        }
        .schema-panel-soft {
            background-color: #f8fafc;
        }
        .schema-nested-box {
            background-color: #f8fafc;
            border-color: #cbd5e1 !important;
        }
        .schema-header-btn {
            background-color: #ffffff;
        }

        /* 5 Quad-Ancestor Dark Mode Compliance */
        .dark-mode .schema-card-surface,
        [data-theme="dark"] .schema-card-surface,
        [data-bs-theme="dark"] .schema-card-surface,
        html.dark-mode .schema-card-surface,
        body.dark-mode .schema-card-surface,
        .dark-mode .schema-preview-box,
        [data-theme="dark"] .schema-preview-box,
        [data-bs-theme="dark"] .schema-preview-box,
        html.dark-mode .schema-preview-box,
        body.dark-mode .schema-preview-box,
        .dark-mode .schema-field-card,
        [data-theme="dark"] .schema-field-card,
        [data-bs-theme="dark"] .schema-field-card,
        html.dark-mode .schema-field-card,
        body.dark-mode .schema-field-card {
            background-color: #141c26 !important;
            border-color: #203247 !important;
            color: #cbd5e1 !important;
        }

        .dark-mode .schema-panel-soft,
        [data-theme="dark"] .schema-panel-soft,
        [data-bs-theme="dark"] .schema-panel-soft,
        html.dark-mode .schema-panel-soft,
        body.dark-mode .schema-panel-soft,
        .dark-mode .schema-nested-box,
        [data-theme="dark"] .schema-nested-box,
        [data-bs-theme="dark"] .schema-nested-box,
        html.dark-mode .schema-nested-box,
        body.dark-mode .schema-nested-box {
            background-color: #182230 !important;
            border-color: #253347 !important;
            color: #cbd5e1 !important;
        }

        .dark-mode .schema-input-surface,
        [data-theme="dark"] .schema-input-surface,
        [data-bs-theme="dark"] .schema-input-surface,
        html.dark-mode .schema-input-surface,
        body.dark-mode .schema-input-surface,
        .dark-mode .schema-header-btn,
        [data-theme="dark"] .schema-header-btn,
        [data-bs-theme="dark"] .schema-header-btn,
        html.dark-mode .schema-header-btn,
        body.dark-mode .schema-header-btn {
            background-color: #192534 !important;
            border-color: #2b3d52 !important;
            color: #e2e8f0 !important;
        }

        .dark-mode .schema-card-surface .text-dark,
        [data-theme="dark"] .schema-card-surface .text-dark,
        [data-bs-theme="dark"] .schema-card-surface .text-dark,
        html.dark-mode .schema-card-surface .text-dark,
        body.dark-mode .schema-card-surface .text-dark {
            color: #f1f5f9 !important;
        }
    </style>

    @push('scripts')
        <script @nonce src="{{ asset('assets/js/dinamis-form-alpine-v2.js') . '?v=' . filemtime(public_path('assets/js/dinamis-form-alpine-v2.js')) }}" data-navigate-once></script>
    @endpush
</div>
