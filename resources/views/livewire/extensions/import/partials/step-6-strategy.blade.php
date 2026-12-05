<div class="d-flex flex-column gap-3">
    <div class="import-surface-card">
        <h6 class="fw-bold mb-1">6. Strategi Eksekusi & Opsi Keamanan</h6>
        <p class="text-muted small mb-0">Pilih bagaimana engine menangani baris duplikat atau data yang sudah ada di database.</p>
    </div>

    <div class="row g-3">
        @foreach ($supportedStrategies as $stEnum)
            @php $isSel = $strategy === $stEnum->value; @endphp
            <div class="col-md-4">
                <div wire:click="$set('strategy', '{{ $stEnum->value }}')"
                    class="import-strategy-card {{ $isSel ? 'is-selected' : '' }}">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <span class="fw-bold small">{{ $stEnum->label() }}</span>
                        <input type="radio" class="form-check-input mt-0" name="importStrategyRadio" value="{{ $stEnum->value }}" @checked($isSel) />
                    </div>
                    <p class="text-muted mb-0" style="font-size: 0.78rem;">{{ $stEnum->description() }}</p>
                </div>
            </div>
        @endforeach
    </div>

    <div class="import-surface-card">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" id="strictAtomicSwitch" wire:model.live="strictAtomic" />
            <label class="form-check-label fw-semibold small" for="strictAtomicSwitch">
                Mode Strict Atomic (Rollback seluruh batch jika terdapat baris error)
            </label>
        </div>
        <p class="text-muted small mb-0 mt-1">
            Jika diaktifkan dan masih terdapat error validasi, seluruh transaksi akan dibatalkan otomatis demi konsistensi penuh.
        </p>
    </div>

    <div class="import-surface-card">
        <x-custom.import.step-footer
            :back-step="5"
            next-action="startExecution"
            next-label="Jalankan Impor Sekarang"
            next-icon="ni-play"
            next-variant="success" />
    </div>
</div>
