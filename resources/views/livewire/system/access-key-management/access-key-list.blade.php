<div class="nk-content-body" x-data="{ showFilters: @entangle('showFilters') }" wire:init="loadDataInit">
    <x-custom.table.executive-header
        theme="cyan"
        title="Access Key Management"
        badge="SANCTUM API ACCESS KEYS"
        icon="ni-lock-alt"
        tooltip="Kelola kunci akses terprogram (API Token) untuk integrasi layanan eksternal dengan batasan hak akses dan tanggal kedaluwarsa yang ketat."
        description="Kelola token akses API Sanctum dengan scope kemampuan granular, masa berlaku eksplisit, dan kontrol kepemilikan ketat.">
        <x-slot:actions>
            <x-custom.table.header-action-button
                label="Generate Token"
                loading-label="Membuka..."
                tooltip="Buat kunci akses API baru dengan cakupan izin spesifik"
                icon="ni-plus"
                variant="primary"
                wire-click="openCreateModal" />
        </x-slot:actions>
    </x-custom.table.executive-header>

    @if ($plainTextToken)
        <div class="alert alert-success alert-icon alert-dismissible rounded-4 shadow-sm mb-4">
            <em class="icon ni ni-check-circle"></em>
            <strong>Token Generated!</strong>
            <p class="mb-2 small">Salin token ini sekarang. Demi keamanan, token mentah tidak akan ditampilkan kembali.</p>
            <div class="d-flex align-items-center flex-wrap gap-2">
                <code class="fs-14px px-3 py-2 bg-light rounded border font-monospace">{{ $plainTextToken }}</code>
                <button type="button"
                    class="btn btn-sm btn-outline-primary"
                    data-copy-token="{{ $plainTextToken }}"
                    x-on:click="copyToClipboardWithFeedback($el, $el.dataset.copyToken)">
                    <em class="icon ni ni-copy me-1"></em> Copy
                </button>
            </div>
            <button type="button" class="btn-close" wire:click="$set('plainTextToken', null)" aria-label="Close"></button>
        </div>
    @endif

    @if (! $readyToLoad)
        <x-custom.shimmer.table :rows="6" :cols="6" />
    @else
    <x-custom.table.card>
        <x-custom.table.toolbar
            :show-search="true"
            search-model="textSearch"
            search-placeholder="Cari nama token..."
            :show-filter="true"
            :filter-active-count="($filter_name !== '' ? 1 : 0) + ($filter_scope !== '' ? 1 : 0)"
            filter-target="showFilters"
            :show-display="true"
            :per-page="$perPage"
            :show-options="$show"
            :order="$order">
            <x-slot:left>
                <div class="d-flex align-items-center gap-2 flex-wrap"
                    x-data="userBulkSelect('selectBulkAction_{{ $this->getId() }}')">
                    <div class="bulk-select-wrap" style="min-width: 210px;"
                        wire:ignore
                        wire:key="bulk-select-wrap-{{ $this->getId() }}">
                        <select id="selectBulkAction_{{ $this->getId() }}"
                            class="form-select js-select2"
                            data-search="off"
                            data-placeholder="Pilih Aksi Massal..."
                            wire:model="bulkAction"
                            data-csp-selectbox-id="selectBulkAction_{{ $this->getId() }}" data-csp-selectbox-model="bulkAction" data-csp-selectbox-defer="false">
                            <option value="">Pilih Aksi Massal...</option>
                            <option value="delete">Cabut Token Terpilih (Revoke)</option>
                        </select>
                    </div>
                    <button type="button"
                        class="btn btn-sm btn-primary rounded-3 d-inline-flex align-items-center gap-1"
                        @click.prevent="$confirmBulkAction($wire, 'Yakin ingin mencabut API token yang dipilih?')"
                        wire:loading.attr="disabled"
                        wire:target="bulkButton"
                        :disabled="!bulkActionVal || ({{ (empty($selected) && !$selectAllMatching) ? 'true' : 'false' }})">
                        <span wire:loading.remove wire:target="bulkButton">Terapkan</span>
                        <span wire:loading wire:target="bulkButton" style="display: none;">
                            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Memproses...
                        </span>
                    </button>
                </div>
            </x-slot:left>
        </x-custom.table.toolbar>

        <div x-show="showFilters" style="display: none;" x-transition>
            <x-custom.table.filter-panel :filterFields="$this->filterFields()" title="Filter Tokens" icon="ni-filter-fill" />
        </div>

        <x-custom.table.selection-banner
            :selected="$selected"
            :select-all-matching="$selectAllMatching"
            :excluded-ids="$excludedIds"
            :total="$data->total()"
            label="access key" />

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4" style="width: 42px;">
                            <div class="custom-control custom-control-sm custom-checkbox notext">
                                <input type="checkbox" class="custom-control-input" id="uid-all" wire:model.live="selectAll">
                                <label class="custom-control-label" for="uid-all"></label>
                            </div>
                        </th>
                        <th>Name</th>
                        @if ($canManageAll)
                            <th>Owner</th>
                        @endif
                        <th>
                            <span class="d-inline-flex align-items-center gap-1">
                                <span>Scoped Abilities</span>
                                <x-custom.tooltip-hint text="Daftar hak izin terbatas (Abilities Token) yang dimiliki kunci API ini, misalnya hanya diizinkan membaca data tertentu tanpa boleh mengubah atau menghapus." />
                            </span>
                        </th>
                        <th>Last Used</th>
                        <th>
                            <span class="d-inline-flex align-items-center gap-1">
                                <span>Expires At</span>
                                <x-custom.tooltip-hint text="Batas tanggal dan jam berlakunya token. Setelah melewati waktu ini, kunci API otomatis kedaluwarsa dan tidak bisa dipakai lagi." />
                            </span>
                        </th>
                        <th class="text-end pe-4">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($data as $i)
                        @php
                            $abilitiesList = is_array($i->abilities) ? $i->abilities : [];
                        @endphp
                        <tr wire:key="token-row-{{ $i->id }}">
                            <td class="ps-4">
                                <div class="custom-control custom-control-sm custom-checkbox notext">
                                    <input type="checkbox" class="custom-control-input"
                                        value="{{ $i->id }}" id="uid-{{ $i->id }}"
                                        wire:model.live="selected">
                                    <label class="custom-control-label" for="uid-{{ $i->id }}"></label>
                                </div>
                            </td>
                            <td>
                                <span class="fw-bold">{{ $i->name }}</span>
                            </td>
                            @if ($canManageAll)
                                <td>
                                    <span class="small text-soft">{{ $i->tokenable?->name ?? ('User #'.$i->tokenable_id) }}</span>
                                </td>
                            @endif
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    @foreach ($abilitiesList as $ab)
                                        <span class="badge {{ $ab === '*' ? 'bg-danger-dim text-danger' : 'bg-primary-dim text-primary' }} font-monospace">
                                            {{ $ab }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td>
                                <span class="small text-soft">{{ $i->last_used_at ? \Carbon\Carbon::parse($i->last_used_at)->diffForHumans() : 'Never' }}</span>
                            </td>
                            <td>
                                @if ($i->expires_at)
                                    @php $isExpired = \Carbon\Carbon::parse($i->expires_at)->isPast(); @endphp
                                    <x-custom.badge.live-status
                                        :status="$isExpired ? 'danger' : 'success'"
                                        :label="\Carbon\Carbon::parse($i->expires_at)->format('Y-m-d H:i')" />
                                @else
                                    <x-custom.badge.live-status status="secondary" label="No Expiry" />
                                @endif
                            </td>
                            <td class="text-end pe-4">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <button type="button"
                                        class="btn btn-xs btn-icon btn-outline-info rounded-circle"
                                        wire:click="inspectToken('{{ $i->id }}')"
                                        wire:loading.attr="disabled"
                                        wire:target="inspectToken('{{ $i->id }}')"
                                        data-bs-toggle="tooltip"
                                        data-bs-title="Lihat rincian pemilik, waktu pemakaian, dan daftar izin token"
                                        title="Detail Token"
                                        aria-label="Detail Token">
                                        <span wire:loading.remove wire:target="inspectToken('{{ $i->id }}')">
                                            <em class="icon ni ni-eye"></em>
                                        </span>
                                        <span wire:loading wire:target="inspectToken('{{ $i->id }}')" style="display: none;">
                                            <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                        </span>
                                    </button>
                                    <button type="button"
                                        class="btn btn-xs btn-icon btn-outline-primary rounded-circle"
                                        wire:click="editToken('{{ $i->id }}')"
                                        wire:loading.attr="disabled"
                                        wire:target="editToken('{{ $i->id }}')"
                                        data-bs-toggle="tooltip"
                                        data-bs-title="Ubah nama, cakupan izin (Abilities), atau masa berlaku token"
                                        title="Edit Scope/Expiry"
                                        aria-label="Edit Scope/Expiry">
                                        <span wire:loading.remove wire:target="editToken('{{ $i->id }}')">
                                            <em class="icon ni ni-edit"></em>
                                        </span>
                                        <span wire:loading wire:target="editToken('{{ $i->id }}')" style="display: none;">
                                            <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                        </span>
                                    </button>
                                    <button type="button"
                                        class="btn btn-xs btn-icon btn-outline-danger rounded-circle"
                                        @click.prevent="$confirmAction($wire, 'revokeToken', '{{ $i->id }}', 'Yakin ingin mencabut API token &quot;{{ addslashes($i->name) }}&quot;?', true)"
                                        wire:loading.attr="disabled"
                                        wire:target="revokeToken('{{ $i->id }}')"
                                        data-bs-toggle="tooltip"
                                        data-bs-title="Cabut dan matikan kunci akses API ini secara permanen"
                                        title="Revoke Token"
                                        aria-label="Revoke Token">
                                        <span wire:loading.remove wire:target="revokeToken('{{ $i->id }}')">
                                            <em class="icon ni ni-cross"></em>
                                        </span>
                                        <span wire:loading wire:target="revokeToken('{{ $i->id }}')" style="display: none;">
                                            <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                        </span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <x-custom.table.empty-state
                            :colspan="$canManageAll ? 7 : 6"
                            icon="ni-lock-alt"
                            title="No Tokens Found"
                            description="Belum ada API access key yang dibuat atau cocok dengan filter." />
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-custom.table.pagination :paginator="$data" />
    </x-custom.table.card>
    @endif

    <!-- CREATE MODAL -->
    @if ($showCreateModal)
        <div class="modal fade show d-block" id="createAccessKeyModal" style="background: rgba(0,0,0,0.5);" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content rounded-4 border-0 shadow-lg">
                    <div class="modal-header border-bottom">
                        <h5 class="modal-title fw-bold">Generate Scoped API Token</h5>
                        <button type="button" class="btn-close" wire:click="$set('showCreateModal', false)"></button>
                    </div>
                    <form wire:submit.prevent="createToken">
                        <div class="modal-body p-4">
                            <div class="mb-3">
                                <label class="form-label fw-semibold" for="tokenName">Token Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('newTokenName') is-invalid @enderror"
                                    id="tokenName" wire:model="newTokenName" placeholder="e.g. Mobile App, Integration Worker">
                                @error('newTokenName') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold d-inline-flex align-items-center gap-1">
                                    <span>Scoped Abilities <span class="text-danger">*</span></span>
                                    <x-custom.tooltip-hint text="Pilih satu atau beberapa izin spesifik yang boleh diakses oleh token ini (prinsip hak akses minimum)." />
                                </label>
                                <x-custom.forms.select2
                                    model="newTokenAbilities"
                                    label="Scoped Abilities"
                                    :data="$abilityOptions"
                                    :multiple="true"
                                    :required="true"
                                    :is-live="false" />
                                @error('newTokenAbilities') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                                <small class="text-soft">Token non-SUPER-ADMIN wajib menggunakan scope spesifik (wildcard <code>*</code> dilarang).</small>
                            </div>

                            <div class="mb-2">
                                <label class="form-label fw-semibold" for="tokenExpires">Expires At (Optional)</label>
                                <input type="datetime-local" class="form-control @error('newTokenExpiresAt') is-invalid @enderror"
                                    id="tokenExpires" wire:model="newTokenExpiresAt">
                                @error('newTokenExpiresAt') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="modal-footer border-top">
                            <button type="button" class="btn btn-secondary rounded-pill px-4" wire:click="$set('showCreateModal', false)">Batal</button>
                            <button type="submit"
                                class="btn btn-primary rounded-pill px-4 d-inline-flex align-items-center gap-1"
                                wire:loading.attr="disabled"
                                wire:target="createToken">
                                <span wire:loading.remove wire:target="createToken">Generate</span>
                                <span wire:loading wire:target="createToken" style="display: none;">
                                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Generating...
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <!-- EDIT MODAL -->
    @if ($showEditModal)
        <div class="modal fade show d-block" id="editAccessKeyModal" style="background: rgba(0,0,0,0.5);" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content rounded-4 border-0 shadow-lg">
                    <div class="modal-header border-bottom">
                        <h5 class="modal-title fw-bold">Edit API Token</h5>
                        <button type="button" class="btn-close" wire:click="$set('showEditModal', false)"></button>
                    </div>
                    <form wire:submit.prevent="updateToken">
                        <div class="modal-body p-4">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Token Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('editTokenName') is-invalid @enderror"
                                    wire:model="editTokenName">
                                @error('editTokenName') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold d-inline-flex align-items-center gap-1">
                                    <span>Scoped Abilities <span class="text-danger">*</span></span>
                                    <x-custom.tooltip-hint text="Perbarui daftar hak izin spesifik yang boleh dijalankan oleh kunci API ini." />
                                </label>
                                <x-custom.forms.select2
                                    model="editTokenAbilities"
                                    label="Scoped Abilities"
                                    :data="$abilityOptions"
                                    :multiple="true"
                                    :required="true"
                                    :is-live="false" />
                                @error('editTokenAbilities') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>

                            <div class="mb-2">
                                <label class="form-label fw-semibold">Expires At (Optional)</label>
                                <input type="date" class="form-control @error('editTokenExpiresAt') is-invalid @enderror"
                                    wire:model="editTokenExpiresAt">
                                @error('editTokenExpiresAt') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="modal-footer border-top">
                            <button type="button" class="btn btn-secondary rounded-pill px-4" wire:click="$set('showEditModal', false)">Batal</button>
                            <button type="submit"
                                class="btn btn-primary rounded-pill px-4 d-inline-flex align-items-center gap-1"
                                wire:loading.attr="disabled"
                                wire:target="updateToken">
                                <span wire:loading.remove wire:target="updateToken">Simpan Perubahan</span>
                                <span wire:loading wire:target="updateToken" style="display: none;">
                                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Menyimpan...
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <!-- INSPECT MODAL -->
    @if ($showInspectModal && $inspectedToken)
        <div class="modal fade show d-block" id="inspectAccessKeyModal" style="background: rgba(0,0,0,0.5);" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content rounded-4 border-0 shadow-lg">
                    <div class="modal-header border-bottom">
                        <h5 class="modal-title fw-bold">Detail API Access Key</h5>
                        <button type="button" class="btn-close" wire:click="$set('showInspectModal', false)"></button>
                    </div>
                    <div class="modal-body p-4">
                        <dl class="row mb-0 small">
                            <dt class="col-4 text-soft">Name</dt>
                            <dd class="col-8 fw-bold">{{ $inspectedToken['name'] }}</dd>
                            <dt class="col-4 text-soft">Owner</dt>
                            <dd class="col-8">{{ $inspectedToken['owner'] }}</dd>
                            <dt class="col-4 text-soft">Abilities</dt>
                            <dd class="col-8">
                                @foreach ($inspectedToken['abilities'] as $ab)
                                    <span class="badge bg-primary-dim text-primary font-monospace">{{ $ab }}</span>
                                @endforeach
                            </dd>
                            <dt class="col-4 text-soft">Last Used</dt>
                            <dd class="col-8">{{ $inspectedToken['last_used_at'] }}</dd>
                            <dt class="col-4 text-soft">Expires At</dt>
                            <dd class="col-8">{{ $inspectedToken['expires_at'] }}</dd>
                            <dt class="col-4 text-soft">Created At</dt>
                            <dd class="col-8">{{ $inspectedToken['created_at'] }}</dd>
                        </dl>
                    </div>
                    <div class="modal-footer border-top">
                        <button type="button" class="btn btn-secondary rounded-pill px-4" wire:click="$set('showInspectModal', false)">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <x-custom.job-progress-overlay />
</div>
