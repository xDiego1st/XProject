<div wire:ignore.self
    class="modal fade"
    id="importEditRowModal"
    tabindex="-1"
    aria-labelledby="importEditRowModalLabel"
    aria-hidden="true"
    x-data="importEditRowModal">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold" id="importEditRowModalLabel">Koreksi Data Baris Staging</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form wire:submit.prevent="saveEditedRow">
                <div class="modal-body d-flex flex-column gap-2">
                    @foreach ($editRowValues as $fieldKey => $fieldVal)
                        <div>
                            <label class="form-label small fw-semibold mb-1">{{ $fieldKey }}</label>
                            <input type="text" class="form-control form-control-sm" wire:model="editRowValues.{{ $fieldKey }}" />
                        </div>
                    @endforeach
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit"
                        wire:loading.attr="disabled"
                        wire:target="saveEditedRow"
                        class="btn btn-sm btn-primary fw-semibold">
                        <span wire:loading.remove wire:target="saveEditedRow">Simpan & Validasi Ulang</span>
                        <span style="display: none;" wire:loading wire:target="saveEditedRow">
                            <span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
