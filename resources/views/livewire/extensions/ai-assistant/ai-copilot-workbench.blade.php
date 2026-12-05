<div wire:init="loadDataInit">
    <div class="nk-content">
        <div class="container-fluid">
            <div class="nk-content-inner">
                <div class="nk-content-body">
                    <x-custom.table.executive-header
                        theme="purple"
                        title="AI Diagnostics & Copilot"
                        badge="OPT-IN STRICTLY READ-ONLY"
                        icon="ni-spark"
                        tooltip="Asisten diagnostik read-only dengan gerbang redaksi PII wajib, kuota token harian, tanpa kemampuan mutasi database atau IAM."
                        description="Terjemahkan pertanyaan operasional ke filter Audit Explorer, buat draf skema form human-in-the-loop, dan telusuri dokumentasi platform.">
                    </x-custom.table.executive-header>

                    <x-custom.tabs.scrollable-nav id="aiCopilotTabs" card-class="mb-4">
                        <x-custom.tabs.tab-pill
                            :active="$activeTab === 'audit_query'"
                            icon="ni-shield-star"
                            title="Audit & Log Diagnostics"
                            theme="purple"
                            wire:click="setTab('audit_query')"
                            wireTarget="setTab('audit_query')" />
                        <x-custom.tabs.tab-pill
                            :active="$activeTab === 'form_draft'"
                            icon="ni-file-text"
                            icon-color="text-primary"
                            title="Form Schema Draft Copilot"
                            theme="indigo"
                            wire:click="setTab('form_draft')"
                            wireTarget="setTab('form_draft')" />
                        <x-custom.tabs.tab-pill
                            :active="$activeTab === 'docs_search'"
                            icon="ni-book-read"
                            icon-color="text-info"
                            title="Docs Knowledge Copilot"
                            theme="cyan"
                            wire:click="setTab('docs_search')"
                            wireTarget="setTab('docs_search')" />
                    </x-custom.tabs.scrollable-nav>

                    @if (! $readyToLoad)
                        <x-custom.shimmer.metric-cards :count="3" col="col-md-4" />
                        <x-custom.shimmer.table :rows="4" :cols="4" />
                    @else
                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <x-custom.cards.metric-card title="Sisa Kuota Token Hari Ini" :value="number_format($remainingTokens)" :subtitle="'Dari anggaran '.number_format($dailyBudget).' token/hari'" theme="purple" icon="ni-spark" />
                            </div>
                            <div class="col-md-4">
                                <x-custom.cards.metric-card title="Mode Provider" :value="strtoupper($driver)" subtitle="PII Redaction Gateway selalu aktif" theme="indigo" icon="ni-shield-check" />
                            </div>
                            <div class="col-md-4">
                                <x-custom.cards.metric-card title="Akses Mutasi" value="0 (READ-ONLY)" subtitle="Tidak dapat mengubah DB / IAM / Publish" theme="emerald" icon="ni-lock-alt" />
                            </div>
                        </div>

                        <div class="card border-0 shadow-sm rounded-4 mb-4">
                            <div class="card-body p-4">
                                <form wire:submit.prevent="runCopilot">
                                    <label class="form-label fw-semibold">
                                        @if ($activeTab === 'form_draft')
                                            Jelaskan formulir yang ingin Anda rancang (hanya menghasilkan draf JSON untuk ditinjau)
                                        @elseif ($activeTab === 'docs_search')
                                            Cari panduan arsitektur, keamanan, atau operasional di dokumentasi docs/
                                        @else
                                            Ajukan pertanyaan diagnostik audit / keamanan (contoh: "tampilkan gagal login hari ini")
                                        @endif
                                    </label>
                                    <div class="input-group">
                                        <input type="text" class="form-control @error('prompt') is-invalid @enderror"
                                            wire:model.defer="prompt"
                                            placeholder="Ketik permintaan read-only Anda (email/NIK/token akan otomatis disensor)..." required>
                                        <button type="submit" class="btn btn-primary px-4" wire:loading.attr="disabled" wire:target="runCopilot">
                                            <span wire:loading.remove wire:target="runCopilot"><em class="icon ni ni-spark me-1"></em>Analisis</span>
                                            <span wire:loading wire:target="runCopilot" style="display: none;"><span class="spinner-border spinner-border-sm me-1"></span>Memproses...</span>
                                        </button>
                                    </div>
                                    @error('prompt') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                                </form>

                                @if ($result)
                                    <div class="mt-4 pt-3 border-top">
                                        <div class="d-flex justify-content-between align-items-center mb-2 small text-muted">
                                            <span>PII Redactions: <strong>{{ $result['redactions_applied'] ?? 0 }}</strong></span>
                                            <span>Estimasi Token: <strong>{{ $result['tokens_used'] ?? 0 }}</strong></span>
                                        </div>

                                        @if ($activeTab === 'audit_query')
                                            <div class="alert alert-info mb-2">{{ $result['summary'] ?? '' }}</div>
                                            <pre class="p-3 rounded-3 bg-light border small mb-0">{{ json_encode($result['filters'] ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                        @elseif ($activeTab === 'form_draft')
                                            <div class="small text-warning fw-semibold mb-2">Mode Human-in-the-Loop: Draf ini belum dipublikasikan ke database.</div>
                                            <pre class="p-3 rounded-3 bg-light border small mb-0">{{ json_encode($result['draft_schema'] ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                        @else
                                            <div class="d-flex flex-column gap-2">
                                                @forelse ($result['matches'] ?? [] as $doc)
                                                    <div class="p-3 rounded-3 border">
                                                        <div class="fw-bold text-dark">{{ $doc['title'] }}</div>
                                                        <code class="small text-primary">{{ $doc['path'] }}</code>
                                                        <div class="small text-muted mt-1">{{ $doc['excerpt'] }}</div>
                                                    </div>
                                                @empty
                                                    <div class="text-muted small">Tidak ada dokumen yang cocok dengan kata kunci tersebut.</div>
                                                @endforelse
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
