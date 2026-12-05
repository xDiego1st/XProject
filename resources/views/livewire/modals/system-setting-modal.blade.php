<div class="modal fade show system-setting-modal-backdrop" id="systemSettingModal" tabindex="-1" style="display: block;" aria-modal="true" role="dialog" wire:ignore.self>
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content web-settings-modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header web-settings-modal-header border-bottom">
                <h5 class="modal-title fw-bold mb-0">{{ $settingId ? 'Edit Setting' : 'Tambah Setting' }}</h5>
                <button type="button" class="btn-close" wire:click.prevent="closeModal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                <form wire:submit.prevent="save">
                    <div class="form-group mb-3">
                        <label class="form-label fw-semibold" for="setting-name">Name</label>
                        <div class="form-control-wrap">
                            <input type="text"
                                   class="form-control @error('name') is-invalid @enderror"
                                   id="setting-name"
                                   wire:model="name"
                                   placeholder="Setting Key (e.g. app_name_short)"
                                   {{ $settingId ? 'readonly' : '' }}>
                            @error('name') <span class="invalid-feedback d-block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label fw-semibold" for="setting-type">Type</label>
                        <x-custom.forms.select2
                            model="type"
                            label="Type"
                            :allow-clear="false"
                            :required="true"
                            :data="[
                                ['value' => 'value', 'label' => 'Value (Text/Number/Boolean)'],
                                ['value' => 'string', 'label' => 'String'],
                                ['value' => 'boolean', 'label' => 'Boolean'],
                                ['value' => 'integer', 'label' => 'Integer'],
                                ['value' => 'json', 'label' => 'JSON'],
                                ['value' => 'feature', 'label' => 'Feature Flag'],
                                ['value' => 'link', 'label' => 'Link (URL)'],
                            ]"
                        />
                        @error('type') <span class="invalid-feedback d-block">{{ $message }}</span> @enderror
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label fw-semibold" for="setting-data">Data</label>
                        <div class="form-control-wrap">
                            <textarea class="form-control @error('data') is-invalid @enderror"
                                      id="setting-data"
                                      wire:model="data"
                                      rows="3"
                                      placeholder="Setting Value"></textarea>
                            @error('data') <span class="invalid-feedback d-block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="form-group d-flex justify-content-end gap-2 mt-4 mb-0">
                        <button type="button" class="btn btn-light" wire:click.prevent="closeModal">Batal</button>
                        <button type="submit"
                                class="btn btn-primary d-inline-flex align-items-center gap-1.5"
                                wire:loading.attr="disabled"
                                wire:target="save">
                            <span wire:loading.remove wire:target="save">
                                <em class="icon ni ni-save me-1"></em><span>Simpan</span>
                            </span>
                            <span wire:loading wire:target="save" style="display: none;">
                                <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span><span>Menyimpan...</span>
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
