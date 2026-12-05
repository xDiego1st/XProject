<div wire:init="loadDataInit">
    @php
        $formSelectOptions = [];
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
        :badge="$isInherited ? 'Mewarisi Form Induk' : ($selectedFormId ? 'Form Mandiri' : 'Belum Tertaut')"
        icon="ni-layout-alt"
        tooltip="Rancang daftar pertanyaan, validasi, dan logika kondisional untuk formulir layanan ini menggunakan Form Builder Studio terpadu."
        description="Atur tautan template formulir layanan atau rancang langsung dengan Studio Builder terpadu (UUID Safe, Validasi, Logika Kondisional & Live Preview).">
        <x-slot:actions>
            <x-custom.table.header-action-button
                icon="ni-arrow-left"
                label="Kembali"
                tooltip="Kembali ke halaman daftar Manajemen Katalog Layanan"
                variant="ghost"
                :href="route('admin.forms.services.index')" />

            <x-custom.table.header-action-button
                icon="ni-setting-alt"
                label="Status & SOP"
                tooltip="Atur tahapan verifikasi dan status penyelesaian untuk layanan ini"
                variant="primary"
                :href="route('admin.forms.services.status.service', $service->id)" />
        </x-slot:actions>

        @if (! empty($standaloneBuilderUrl))
            <x-slot:moreActions>
                <x-custom.table.header-more-item
                    icon="ni-external"
                    iconClass="text-info"
                    label="Buka di Halaman Studio Formulir"
                    :href="$standaloneBuilderUrl"
                    wire:navigate
                    data-bs-toggle="tooltip"
                    data-bs-placement="left"
                    data-bs-title="Buka formulir ini di modul Dynamic Forms Studio" />
            </x-slot:moreActions>
        @endif
    </x-custom.table.executive-header>

    @if (! $readyToLoad)
        <x-custom.shimmer.cards-grid :count="2" />
    @else
        <div class="nk-block">
            {{-- Inheritance Banners --}}
            @if ($isInherited)
                <div class="alert alert-info alert-icon mb-3 rounded-3">
                    <em class="icon ni ni-info"></em> <strong>Form Mewarisi (Inherited)!</strong>
                    Layanan ini mengambil struktur form bawaan dari layanan induknya (<strong>{{ $parentName }}</strong>).
                    Jika Anda menyimpan perubahan di bawah, formulir akan otomatis ditautkan ke layanan ini.
                </div>
            @endif

            @if (! $isInherited && $service->parent)
                <div class="alert alert-warning alert-icon d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3 rounded-3">
                    <div>
                        <em class="icon ni ni-alert-circle"></em> <strong>Form Mandiri.</strong>
                        Layanan ini menggunakan form sendiri (tidak mewarisi dari induk).
                    </div>
                    @if ($canManage)
                        <button type="button"
                            class="btn btn-sm btn-outline-warning rounded-pill px-3"
                            wire:loading.attr="disabled"
                            wire:target="resetInheritance"
                            @click.prevent="$confirmAction($wire, 'resetInheritance', null, 'Hapus tautan form khusus ini dan kembalikan layanan untuk mewarisi form dari induknya?', true)">
                            <span wire:loading.remove wire:target="resetInheritance">Gunakan Form Induk (Reset)</span>
                            <span wire:loading wire:target="resetInheritance" style="display: none;">
                                <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Mereset...
                            </span>
                        </button>
                    @endif
                </div>
            @endif

            {{-- Service Template Linker Card --}}
            <div class="card fbs-card border-0 shadow-sm mb-3">
                <div class="card-inner py-3 px-3 px-md-4">
                    <div class="row g-3 align-items-center">
                        <div class="col-md-4">
                            <label class="form-label text-dark fw-bold mb-0 d-inline-flex align-items-center gap-1">
                                <span>Tautan Template Formulir</span>
                                <x-custom.tooltip-hint text="Pilih formulir yang sudah ada di Studio untuk digunakan ulang, atau klik tombol silang (×) untuk melepas tautan / membuat formulir baru khusus layanan ini." />
                            </label>
                            <span class="fs-12px text-muted d-block">Gunakan ulang form terdaftar atau buat baru</span>
                        </div>
                        <div class="col-md-8">
                            <div class="d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center gap-2">
                                <div class="flex-grow-1">
                                    <x-custom.forms.select2
                                        model="selectedFormId"
                                        label="Form Bawaan / Template"
                                        placeholder="Pilih template form atau kosongkan untuk lepas/buat baru..."
                                        :data="$formSelectOptions"
                                        :allow-clear="true"
                                        :disabled="! $canManage" />
                                </div>
                                @if ($canManage && $selectedFormId && (int) $service->form_id !== (int) $selectedFormId)
                                    <button type="button"
                                        class="btn btn-sm btn-primary rounded-pill px-3 flex-shrink-0"
                                        wire:click="linkSelectedTemplate"
                                        wire:loading.attr="disabled"
                                        wire:target="linkSelectedTemplate">
                                        <span wire:loading.remove wire:target="linkSelectedTemplate"><em class="icon ni ni-link me-1"></em>Tautkan Template</span>
                                        <span wire:loading wire:target="linkSelectedTemplate" style="display: none;"><span class="spinner-border spinner-border-sm me-1"></span>Menautkan...</span>
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Unlinked State Action Card --}}
            @if ($isUnlinked && ! $creatingCustomForm)
                <div class="card fbs-card border-0 shadow-sm">
                    <div class="card-inner text-center py-5 px-3">
                        <em class="icon ni ni-unlink fs-1 text-warning d-block mb-2"></em>
                        <h5 class="fw-bold text-dark mb-1">Tautan Formulir Dilepas</h5>
                        <p class="text-muted small mb-4">
                            Pilih apakah Anda ingin menyimpan pelepasan tautan formulir dari layanan ini, atau merancang formulir mandiri baru dari awal.
                        </p>
                        @if ($canManage)
                            <div class="d-flex flex-wrap justify-content-center gap-2">
                                <button type="button"
                                    class="btn btn-outline-danger rounded-pill px-4"
                                    wire:loading.attr="disabled"
                                    wire:target="unlinkFormFromService"
                                    @click.prevent="$confirmAction($wire, 'unlinkFormFromService', null, 'Lepas tautan formulir dari layanan &quot;{{ addslashes($service->name) }}&quot;? Formulir asli di Studio tidak akan dihapus.', true)">
                                    <span wire:loading.remove wire:target="unlinkFormFromService">
                                        <em class="icon ni ni-unlink me-1"></em>Simpan Lepas Tautan
                                    </span>
                                    <span wire:loading wire:target="unlinkFormFromService" style="display: none;">
                                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Menyimpan...
                                    </span>
                                </button>
                                <button type="button"
                                    class="btn btn-primary rounded-pill px-4"
                                    wire:click="startNewCustomForm"
                                    wire:loading.attr="disabled"
                                    wire:target="startNewCustomForm">
                                    <span wire:loading.remove wire:target="startNewCustomForm">
                                        <em class="icon ni ni-plus-circle me-1"></em>Buat Form Baru Khusus Layanan Ini
                                    </span>
                                    <span wire:loading wire:target="startNewCustomForm" style="display: none;">
                                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Menyiapkan...
                                    </span>
                                </button>
                            </div>
                        @endif
                    </div>
                </div>
            @else
                {{-- Unified Reusable Form Builder Editor Component --}}
                <livewire:components.form-builder-editor
                    :form-id="$selectedFormId"
                    :initial-name="'Formulir ' . $service->name"
                    :initial-description="'Formulir pengajuan layanan ' . $service->name"
                    :can-manage="$canManage"
                    :can-publish="$canPublish"
                    :show-versions="(bool) $selectedFormId"
                    :show-metadata="true"
                    :show-action-bar="true"
                    context="service"
                    save-button-label="Simpan Schema Form Layanan"
                    :key="'service-builder-' . ($selectedFormId ?? 'new')" />
            @endif
        </div>
    @endif
</div>
