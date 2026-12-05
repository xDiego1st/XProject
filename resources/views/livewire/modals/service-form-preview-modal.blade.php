<div>
    <div class="modal fade" id="serviceFormPreviewModal" tabindex="-1" role="dialog" aria-hidden="true" wire:ignore.self>
        <div class="modal-dialog modal-xl modal-dialog-top" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Preview Form: {{ $serviceName }}</h5>
                    <a href="#" class="close" data-bs-dismiss="modal" aria-label="Close">
                        <em class="icon ni ni-cross"></em>
                    </a>
                </div>
                <div class="modal-body">
                    @if(empty($field_details))
                        <div class="alert alert-warning">
                            <em class="icon ni ni-alert-circle"></em> Layanan ini belum memiliki pertanyaan form (baik secara independen maupun bawaan).
                        </div>
                    @else
                        <div class="alert alert-fill alert-info alert-icon mb-3 shadow-sm rounded-3 border-0 py-2 px-3" style="background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%); color: #ffffff;">
                            <em class="icon ni ni-eye-fill fs-5"></em>
                            <div class="alert-text">
                                <h6 class="alert-heading fw-bold mb-1 text-white" style="font-size: 13px;">Mode Pratinjau Formulir Layanan</h6>
                                <p class="mb-0 text-white-50" style="font-size: 12px; line-height: 1.4;">
                                    Tampilan ini merupakan simulasi input bagi pemohon. Seluruh data yang diisi bersifat sementara untuk uji coba dan tidak akan disimpan ke dalam sistem.
                                </p>
                            </div>
                        </div>
                        
                        <x-custom.forms.dinamis-form 
                            :fields="$fields" 
                            :field-details="$field_details" 
                            :formdata="$formdata" 
                            :ids="[]"
                            :locked-hide="[]" 
                            :locked-disable="[]" 
                            :show-submit="false"
                        />
                    @endif
                </div>
                <div class="modal-footer app-modal-footer-surface d-flex justify-content-between align-items-center">
                    <span class="text-muted small"><em class="icon ni ni-shield-check text-success me-1"></em>Mode Pratinjau Aman &bull; Tanpa Penyimpanan Data</span>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <em class="icon ni ni-cross me-1"></em> Tutup Preview
                    </button>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script @nonce>
            document.addEventListener('livewire:initialized', () => {
                window.addEventListener('open-modal', event => {
                    if(event.detail.id === 'serviceFormPreviewModal'){
                        $('#serviceFormPreviewModal').modal('show');
                    }
                });

                // Cleanup stuck backdrop when modal closes
                $('#serviceFormPreviewModal').on('hidden.bs.modal', function () {
                    $('.modal-backdrop').remove();
                    $('body').removeClass('modal-open').css('padding-right', '');
                });

                // Resize map when modal is shown
                $('#serviceFormPreviewModal').on('shown.bs.modal', function () {
                    window.dispatchEvent(new Event('resize'));
                    window.dispatchEvent(new CustomEvent('refreshMapPicker'));
                });
            });
        </script>
        
        <!-- Script for dinamis form & map picker -->
        <script @nonce src="{{ asset('assets/vendor/maplibre/maplibre-gl.js') }}"></script>
        <script @nonce src="{{ asset('assets/vendor/maplibre/map-picker-v2.js') }}?v={{ file_exists(public_path('assets/vendor/maplibre/map-picker-v2.js')) ? filemtime(public_path('assets/vendor/maplibre/map-picker-v2.js')) : '1.0' }}"></script>
        <script @nonce src="{{ asset('assets/js/dinamis-form-alpine-v2.js') }}"></script>
    @endpush
</div>
