<div class="d-flex flex-column gap-3">
    <div class="import-surface-card d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <h6 class="fw-bold mb-1">3. Pemetaan Kolom & Transformasi Data</h6>
            <p class="text-muted small mb-0">
                Sesuaikan kolom sumber dengan skema target <strong>{{ $adapterMeta['label'] ?? 'Entitas' }}</strong>.
                @if ($autoDetectedProfileName)
                    <span class="badge import-badge-valid ms-1">Profil Cocok: {{ $autoDetectedProfileName }} ({{ $autoDetectedProfileOverlap }}%)</span>
                @endif
            </p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            @if ($savedProfiles->isNotEmpty())
                <div style="min-width: 240px;" wire:ignore wire:key="profile-select-wrap-{{ $importJobId }}-{{ count($savedProfiles) }}"
                    x-data="importWizardSelect2({ mode: 'profile' })">
                    <select x-ref="select" class="form-select form-select-sm" data-search="on">
                        <option value="">-- Terapkan Profil Tersimpan --</option>
                        @foreach ($savedProfiles as $prof)
                            <option value="{{ $prof['id'] }}" @selected($selectedProfileId === $prof['id'])>
                                {{ $prof['name'] }} (v{{ $prof['version_number'] }})
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>
    </div>

    <div class="import-table-wrap">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th style="width: 72px;">Kolom</th>
                    <th>Header Sumber</th>
                    <th>Contoh Nilai</th>
                    <th style="width: 280px;">Target Kolom Skema</th>
                    <th style="width: 130px;">Keyakinan</th>
                    <th style="width: 90px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($mappings as $colLetter => $m)
                    @php
                        $tier = (string) ($m['confidence_tier'] ?? 'unmapped');
                        $badgeCls = match ($tier) {
                            'high' => 'import-badge-valid',
                            'medium' => 'import-badge-warning',
                            default => 'import-badge-muted',
                        };
                        $isMapped = ($m['action'] ?? 'SKIP') === 'MAP';
                    @endphp
                    <tr>
                        <td class="fw-bold small">{{ $colLetter }}</td>
                        <td>
                            <div class="fw-semibold small">{{ $m['source_header'] ?? $colLetter }}</div>
                            <div class="text-muted" style="font-size: 0.72rem;">Tipe: {{ $m['inferred_data_type'] ?? 'text' }}</div>
                        </td>
                        <td class="small text-muted">
                            @php $samples = array_slice((array) ($m['sample_values'] ?? []), 0, 2); @endphp
                            {{ $samples !== [] ? implode(' · ', array_map(fn($v) => \Illuminate\Support\Str::limit((string) $v, 28), $samples)) : '-' }}
                        </td>
                        <td>
                            @php
                                $safeColLetter = str_replace(['\\', "'", "\r", "\n"], ['\\\\', "\\'", '', ' '], (string) $colLetter);
                            @endphp
                            <div wire:ignore wire:key="map-col-{{ $importJobId }}-{{ $colLetter }}-{{ $m['target_field_key'] ?? 'skip' }}"
                                x-data="importWizardSelect2({ mode: 'mapping', colLetter: '{{ $safeColLetter }}' })">
                                <select x-ref="select" class="form-select form-select-sm" data-search="on">
                                    <option value="__SKIP__" @selected(! $isMapped)>-- Lewati Kolom Ini --</option>
                                    @foreach ($targetFields as $tf)
                                        <option value="{{ $tf->key }}" @selected(($m['target_field_key'] ?? null) === $tf->key)>
                                            {{ $tf->label }} {{ $tf->required ? '*' : '' }} ({{ $tf->key }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </td>
                        <td>
                            <span class="badge {{ $badgeCls }}">
                                {{ (int) ($m['confidence_score'] ?? 0) }}% · {{ strtoupper($tier) }}
                            </span>
                        </td>
                        <td>
                            <button type="button"
                                wire:click="toggleMappingAction('{{ $colLetter }}')"
                                class="btn btn-xs {{ $isMapped ? 'btn-outline-secondary' : 'btn-outline-primary' }}">
                                {{ $isMapped ? 'Lewati' : 'Petakan' }}
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="import-surface-card">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold mb-1">Simpan Sebagai Profil Pemetaan (Opsional)</label>
                <input type="text" class="form-control form-control-sm" placeholder="Contoh: Format Data Pengguna HR" wire:model="newProfileName" />
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Visibilitas</label>
                <div wire:ignore wire:key="new-prof-vis-{{ $importJobId }}"
                    x-data="importWizardSelect2({ mode: 'property', model: 'newProfileVisibility' })">
                    <select x-ref="select" class="form-select form-select-sm" data-search="on">
                        <option value="private">Pribadi</option>
                        <option value="scope">Cakupan Peran</option>
                        <option value="global">Global</option>
                    </select>
                </div>
            </div>
            <div class="col-md-5 d-flex justify-content-md-end">
                <button type="button"
                    wire:click="saveCurrentMappingProfile"
                    wire:loading.attr="disabled"
                    wire:target="saveCurrentMappingProfile"
                    class="btn btn-sm btn-outline-primary">
                    <span wire:loading.remove wire:target="saveCurrentMappingProfile">
                        <em class="icon ni ni-save me-1"></em>Simpan Profil
                    </span>
                    <span style="display: none;" wire:loading wire:target="saveCurrentMappingProfile">
                        <span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...
                    </span>
                </button>
            </div>
        </div>
    </div>

    <div class="import-surface-card">
        <x-custom.import.step-footer
            :back-step="2"
            next-action="validateAndBuildStaging"
            next-label="Validasi & Pratinjau Data" />
    </div>
</div>
