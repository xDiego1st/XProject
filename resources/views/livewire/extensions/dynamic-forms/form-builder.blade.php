<div class="container-fluid" wire:init="loadDataInit">
    <div class="nk-content-inner">
        <div class="nk-content-body">
            @php
                $indexUrl = Route::has('admin.forms.index') ? route('admin.forms.index') : null;
                $submissionsUrl = Route::has('admin.forms.submissions') ? route('admin.forms.submissions', $formId) : null;
                $reportUrl = Route::has('admin.forms.report') ? route('admin.forms.report', $formId) : null;
                $nextVersion = ($currentVersionNumber ?? 0) + 1;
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
                            wireClick="requestSaveDraft"
                            wireTarget="requestSaveDraft"
                            loadingLabel="Menyimpan..." />
                    @endif
                    @if ($canPublish)
                        <button type="button"
                            class="btn btn-primary btn-sm exec-header-btn d-inline-flex align-items-center gap-1.5 rounded-pill px-3"
                            wire:loading.attr="disabled"
                            wire:target="requestPublishVersion"
                            data-bs-toggle="tooltip"
                            data-bs-title="Terbitkan rancangan terbaru menjadi versi resmi v{{ $nextVersion }} agar langsung digunakan pada pengisian baru"
                            @click.prevent="$confirmAction($wire, 'requestPublishVersion', null, 'Publikasikan rancangan ini sebagai versi resmi v{{ $nextVersion }}? Versi yang dipublikasikan bersifat permanen (immutable).', false)">
                            <span wire:loading.remove wire:target="requestPublishVersion">
                                <em class="icon ni ni-upload-cloud me-1"></em>
                                <span class="d-none d-sm-inline">Publikasikan v{{ $nextVersion }}</span>
                            </span>
                            <span wire:loading wire:target="requestPublishVersion" style="display: none;">
                                <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                                <span class="d-none d-sm-inline">Mempublikasikan...</span>
                            </span>
                        </button>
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

            @if (! $readyToLoad)
                <x-custom.shimmer.cards-grid :count="2" />
            @else
                <livewire:components.form-builder-editor
                    :form-id="$formId"
                    :can-manage="$canManage"
                    :can-publish="$canPublish"
                    :show-versions="true"
                    :show-metadata="true"
                    :show-action-bar="false"
                    context="studio"
                    :key="'studio-builder-' . $formId" />
            @endif
        </div>
    </div>
</div>
