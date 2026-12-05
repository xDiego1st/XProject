<div>
    @if ($isOpen)
        <div class="modal fade show service-catalog-modal-backdrop" id="serviceCatalogFormModal" tabindex="-1"
            style="display: block;">
            <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
                <div class="modal-content service-catalog-modal-content shadow-lg border-0 rounded-4 overflow-hidden">
                    <div class="modal-header border-bottom px-4 py-3">
                        <h5 class="modal-title d-flex align-items-center fw-bold text-dark">
                            <em class="icon ni ni-{{ $serviceId ? 'edit' : 'plus-circle' }} me-2 text-primary fs-3"></em>
                            {{ $serviceId ? 'Edit Layanan' : 'Tambah Layanan Baru' }}
                        </h5>
                        <button type="button"
                            class="btn-close"
                            aria-label="Tutup"
                            wire:click.prevent="$set('isOpen', false)"
                            wire:loading.attr="disabled"
                            wire:target="isOpen">
                        </button>
                    </div>
                    <div class="modal-body p-4 p-md-5">
                        @if ($hasStandaloneFormsRoute)
                            <div class="alert alert-light border service-form-info-banner d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
                                <div class="small">
                                    <em class="icon ni ni-info text-primary me-1"></em>
                                    Formulir dikelola mandiri di studio formulir. Anda dapat menautkan form yang sudah dibuat di sini.
                                </div>
                                <a href="{{ route('admin.forms.index') }}" class="btn btn-xs btn-outline-primary rounded-pill">
                                    <em class="icon ni ni-external me-1"></em>Buka Form Studio
                                </a>
                            </div>
                        @endif

                        <x-custom.forms.dinamis-form
                            :fields="$schema['fields']"
                            :field-details="$schema['details']"
                            :formdata="$formdata"
                            :ids="$serviceId ? [$serviceId] : []"
                            :locked-hide="[]"
                            :locked-disable="[]" />
                    </div>
                </div>
            </div>
        </div>
    @endif

    <style>
        .service-catalog-modal-backdrop {
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(4px);
            z-index: 1055;
        }
        .service-catalog-modal-content {
            background-color: #ffffff;
        }
        .service-form-info-banner {
            background-color: #f8fafc;
            border-color: #e2e8f0 !important;
            color: #334155;
        }

        .dark-mode .service-catalog-modal-content,
        [data-theme="dark"] .service-catalog-modal-content,
        [data-bs-theme="dark"] .service-catalog-modal-content,
        html.dark-mode .service-catalog-modal-content,
        body.dark-mode .service-catalog-modal-content {
            background-color: #141c26 !important;
            border: 1px solid #203247 !important;
            color: #cbd5e1 !important;
        }

        .dark-mode .service-catalog-modal-content .modal-header,
        [data-theme="dark"] .service-catalog-modal-content .modal-header,
        [data-bs-theme="dark"] .service-catalog-modal-content .modal-header,
        html.dark-mode .service-catalog-modal-content .modal-header,
        body.dark-mode .service-catalog-modal-content .modal-header {
            background-color: #141c26 !important;
            border-color: #203247 !important;
        }

        .dark-mode .service-catalog-modal-content .text-dark,
        [data-theme="dark"] .service-catalog-modal-content .text-dark,
        [data-bs-theme="dark"] .service-catalog-modal-content .text-dark,
        html.dark-mode .service-catalog-modal-content .text-dark,
        body.dark-mode .service-catalog-modal-content .text-dark {
            color: #f1f5f9 !important;
        }

        .dark-mode .service-form-info-banner,
        [data-theme="dark"] .service-form-info-banner,
        [data-bs-theme="dark"] .service-form-info-banner,
        html.dark-mode .service-form-info-banner,
        body.dark-mode .service-form-info-banner {
            background-color: #192534 !important;
            border-color: #2b3d52 !important;
            color: #cbd5e1 !important;
        }
    </style>
</div>
