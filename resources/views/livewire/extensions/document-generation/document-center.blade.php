<div wire:init="loadDataInit">
    <div class="nk-content">
        <div class="container-fluid">
            <div class="nk-content-inner">
                <div class="nk-content-body">
                    <x-custom.table.executive-header
                        theme="emerald"
                        title="Unified Document Generation Center"
                        badge="NUMBERED & VERIFIABLE DOCUMENTS"
                        icon="ni-file-docs"
                        tooltip="Terbitkan dokumen cetak resmi dengan penomoran otomatis, penyematan TTD digital privat, hash verifikasi SHA-256, dan penyimpanan vault terisolasi."
                        description="Kelola template dokumen tersanitasi dan terbitkan dokumen resmi berpenomoran otomatis yang dapat diverifikasi integritasnya.">
                        <x-slot:actions>
                            @if ($canManage)
                                <x-custom.table.header-action-button
                                    wire-click="openGenerateModal"
                                    wire-target="openGenerateModal"
                                    variant="primary"
                                    icon="ni-spark"
                                    label="Terbitkan Dokumen"
                                    tooltip="Generate dokumen baru dari template terdaftar" />
                                <x-custom.table.header-action-button
                                    wire-click="openTemplateModal"
                                    wire-target="openTemplateModal"
                                    variant="ghost"
                                    icon="ni-plus"
                                    label="Template Baru"
                                    tooltip="Buat template dokumen HTML tersanitasi baru" />
                            @endif
                        </x-slot:actions>
                    </x-custom.table.executive-header>

                    <x-custom.tabs.scrollable-nav id="docCenterTabs" card-class="mb-4">
                        <x-custom.tabs.tab-pill
                            :active="$activeTab === 'documents'"
                            icon="ni-file-check"
                            title="Dokumen Terbitan"
                            theme="emerald"
                            wire:click="setTab('documents')"
                            wireTarget="setTab('documents')" />
                        <x-custom.tabs.tab-pill
                            :active="$activeTab === 'templates'"
                            icon="ni-template"
                            icon-color="text-primary"
                            title="Template Dokumen"
                            theme="indigo"
                            wire:click="setTab('templates')"
                            wireTarget="setTab('templates')" />
                    </x-custom.tabs.scrollable-nav>

                    @if (! $readyToLoad)
                        <x-custom.shimmer.metric-cards :count="4" />
                        <x-custom.shimmer.table :rows="5" :cols="6" />
                    @else
                        <div class="row g-3 mb-4">
                            <x-custom.cards.metric-card title="Dokumen Terbit" :value="number_format($stats['generated'])" subtitle="Tersimpan di vault privat" theme="success" icon="ni-file-docs" />
                            <x-custom.cards.metric-card title="Template Aktif" :value="number_format($stats['templates'])" subtitle="Siap digunakan" theme="indigo" icon="ni-template" />
                            <x-custom.cards.metric-card title="Tertanda Tangan" :value="number_format($stats['signed'])" subtitle="Disertai identitas penandatangan" theme="cyan" icon="ni-pen2" />
                            <x-custom.cards.metric-card title="Terbit Hari Ini" :value="number_format($stats['today'])" subtitle="Aktivitas penerbitan" theme="warning" icon="ni-calendar" />
                        </div>

                        <x-custom.table.card>
                            <x-custom.table.toolbar
                                :show-search="true"
                                search-model="search"
                                search-placeholder="Cari nomor surat, judul, atau nama template..."
                                :show-filter="false"
                                :show-display="true"
                                :per-page="$perPage"
                                :show-options="$show"
                                :show-order="false" />

                            <div class="p-0 card-inner table-responsive">
                                @if ($activeTab === 'documents')
                                    <table class="table table-hover align-middle mb-0" style="min-width: 820px;">
                                        <thead class="user-table-head table-light text-muted small text-uppercase">
                                            <tr>
                                                <th class="ps-4">Nomor &amp; Judul Dokumen</th>
                                                <th>Penandatangan</th>
                                                <th>Hash Verifikasi (SHA-256)</th>
                                                <th>Waktu Terbit</th>
                                                <th class="text-end pe-4">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($records as $doc)
                                                <tr wire:key="gen-doc-{{ $doc->id }}">
                                                    <td class="ps-4">
                                                        <div class="fw-bold text-dark">{{ $doc->document_number }}</div>
                                                        <div class="small text-muted">{{ $doc->title }}</div>
                                                    </td>
                                                    <td class="small">{{ $doc->signer?->name ?? '—' }}</td>
                                                    <td>
                                                        <code class="small">{{ substr((string) $doc->verification_hash, 0, 16) }}…</code>
                                                        <a href="{{ route('documents.verify', ['hash' => $doc->verification_hash]) }}" target="_blank" class="ms-1 small text-primary">Verifikasi</a>
                                                    </td>
                                                    <td class="small text-muted">{{ $doc->generated_at?->translatedFormat('d M Y H:i') }}</td>
                                                    <td class="text-end pe-4">
                                                        <a href="{{ route('internal.documents.download', ['document' => $doc->id]) }}"
                                                            class="btn btn-xs btn-outline-primary rounded-pill px-2.5">
                                                            <em class="icon ni ni-download me-1"></em>Unduh
                                                        </a>
                                                    </td>
                                                </tr>
                                            @empty
                                                <x-custom.table.empty-state colspan="5" icon="ni-file-docs" title="Belum ada dokumen terbitan" description="Buat template dokumen dan terbitkan dokumen pertama Anda." />
                                            @endforelse
                                        </tbody>
                                    </table>
                                @else
                                    <table class="table table-hover align-middle mb-0" style="min-width: 760px;">
                                        <thead class="user-table-head table-light text-muted small text-uppercase">
                                            <tr>
                                                <th class="ps-4">Template &amp; Kode</th>
                                                <th>Format Penomoran</th>
                                                <th class="text-center">TTD Digital</th>
                                                <th class="text-center">Terbitan</th>
                                                <th class="text-end pe-4">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($records as $tpl)
                                                <tr wire:key="doc-tpl-{{ $tpl->id }}">
                                                    <td class="ps-4">
                                                        <div class="fw-bold text-dark">{{ $tpl->name }}</div>
                                                        <code class="small text-muted">{{ $tpl->code }}</code>
                                                    </td>
                                                    <td class="small font-monospace">{{ $tpl->letter_format_code ?: 'Otomatis (DOC/YYYYMMDD)' }}</td>
                                                    <td class="text-center">
                                                        <x-custom.badge.live-status :status="$tpl->include_signature ? 'emerald' : 'slate'" :pulse="false" size="xs" :label="$tpl->include_signature ? 'Aktif' : 'Tanpa TTD'" />
                                                    </td>
                                                    <td class="text-center fw-semibold">{{ number_format((int) $tpl->documents_count) }}</td>
                                                    <td class="text-end pe-4">
                                                        @if ($canManage)
                                                            <div class="d-inline-flex gap-1">
                                                                <button type="button" class="btn btn-xs btn-primary rounded-pill px-2.5"
                                                                    wire:click="openGenerateModal({{ $tpl->id }})">Terbitkan</button>
                                                                <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-2"
                                                                    wire:click="openTemplateModal({{ $tpl->id }})">Edit</button>
                                                            </div>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @empty
                                                <x-custom.table.empty-state colspan="5" icon="ni-template" title="Belum ada template dokumen" description="Klik Template Baru untuk membuat template surat atau sertifikat resmi." />
                                            @endforelse
                                        </tbody>
                                    </table>
                                @endif
                            </div>

                            <x-custom.table.pagination :paginator="$records" />
                        </x-custom.table.card>
                    @endif

                    @if ($showTemplateModal)
                        <div class="modal fade show d-block" tabindex="-1" role="dialog" style="background: rgba(15, 23, 42, 0.65); z-index: 1055;">
                            <div class="modal-dialog modal-lg modal-dialog-centered">
                                <div class="modal-content border-0 shadow-lg rounded-4">
                                    <div class="modal-header border-bottom">
                                        <h5 class="modal-title fw-bold">{{ $editingTemplateId ? 'Edit Template Dokumen' : 'Buat Template Dokumen Baru' }}</h5>
                                        <button type="button" class="btn-close" wire:click="closeTemplateModal"></button>
                                    </div>
                                    <form wire:submit.prevent="saveTemplate">
                                        <div class="modal-body">
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <label class="form-label fw-semibold">Nama Template <span class="text-danger">*</span></label>
                                                    <input type="text" class="form-control @error('tplName') is-invalid @enderror" wire:model.defer="tplName" required>
                                                    @error('tplName') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label fw-semibold">Kode Unik</label>
                                                    <input type="text" class="form-control @error('tplCode') is-invalid @enderror" wire:model.defer="tplCode" placeholder="Otomatis">
                                                    @error('tplCode') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label fw-semibold">Format Nomor Surat</label>
                                                    @php
                                                        $letterFormatOptions = collect($letterFormats)->map(fn ($lbl, $code) => ['value' => (string) $code, 'label' => $code . ' — ' . $lbl])->values()->all();
                                                    @endphp
                                                    <x-custom.forms.select2
                                                        model="tplLetterFormatCode"
                                                        label="Format Nomor Surat"
                                                        placeholder="Otomatis"
                                                        :allow-clear="true"
                                                        :data="$letterFormatOptions" />
                                                </div>
                                                <div class="col-12">
                                                    <label class="form-label fw-semibold">Isi Template HTML (Placeholder: <code>@{{recipient_name}}</code>, <code>@{{document_number}}</code>, <code>@{{generated_date}}</code>, <code>@{{notes}}</code>)</label>
                                                    <textarea class="form-control font-monospace small @error('tplBodyHtml') is-invalid @enderror" wire:model.defer="tplBodyHtml" rows="6" required></textarea>
                                                    @error('tplBodyHtml') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-check form-switch">
                                                        <input class="form-check-input" type="checkbox" id="tplIncludeSig" wire:model="tplIncludeSignature">
                                                        <label class="form-check-label" for="tplIncludeSig">Sertakan blok tanda tangan elektronik penandatangan</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-top">
                                            <button type="button" class="btn btn-outline-secondary rounded-pill px-4" wire:click="closeTemplateModal">Batal</button>
                                            <button type="submit" class="btn btn-primary rounded-pill px-4" wire:loading.attr="disabled" wire:target="saveTemplate">
                                                <span wire:loading.remove wire:target="saveTemplate">Simpan Template</span>
                                                <span wire:loading wire:target="saveTemplate" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($showGenerateModal)
                        <div class="modal fade show d-block" tabindex="-1" role="dialog" style="background: rgba(15, 23, 42, 0.65); z-index: 1055;">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content border-0 shadow-lg rounded-4">
                                    <div class="modal-header border-bottom">
                                        <h5 class="modal-title fw-bold">Terbitkan Dokumen Resmi</h5>
                                        <button type="button" class="btn-close" wire:click="closeGenerateModal"></button>
                                    </div>
                                    <form wire:submit.prevent="generateDocument">
                                        <div class="modal-body">
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold">Pilih Template <span class="text-danger">*</span></label>
                                                @php
                                                    $docTemplateOptions = collect($templateOptions)->map(fn ($tName, $tId) => ['value' => (string) $tId, 'label' => $tName])->values()->all();
                                                @endphp
                                                <x-custom.forms.select2
                                                    model="genTemplateId"
                                                    label="Pilih Template"
                                                    placeholder="— Pilih Template —"
                                                    :required="true"
                                                    :allow-clear="true"
                                                    :data="$docTemplateOptions" />
                                                @error('genTemplateId') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold">Nama Penerima <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control @error('genRecipientName') is-invalid @enderror" wire:model.defer="genRecipientName" required>
                                                @error('genRecipientName') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold">Judul Dokumen (Opsional)</label>
                                                <input type="text" class="form-control" wire:model.defer="genTitle">
                                            </div>
                                            <div class="mb-0">
                                                <label class="form-label fw-semibold">Keterangan Tambahan</label>
                                                <textarea class="form-control" wire:model.defer="genNotes" rows="3"></textarea>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-top">
                                            <button type="button" class="btn btn-outline-secondary rounded-pill px-4" wire:click="closeGenerateModal">Batal</button>
                                            <button type="submit" class="btn btn-primary rounded-pill px-4" wire:loading.attr="disabled" wire:target="generateDocument">
                                                <span wire:loading.remove wire:target="generateDocument">Terbitkan &amp; Simpan</span>
                                                <span wire:loading wire:target="generateDocument" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
