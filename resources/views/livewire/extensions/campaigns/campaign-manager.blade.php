<div class="container-fluid" wire:init="loadDataInit">
    <div class="nk-content-inner">
        <div class="nk-content-body">

            <x-custom.table.executive-header
                theme="purple"
                title="Notification Campaigns"
                badge="Extension: Campaigns"
                icon="ni-send-alt"
                tooltip="Kirim pengumuman atau pesan massal terjadwal ke kelompok pengguna tertentu melalui notifikasi aplikasi, email, maupun WhatsApp."
                description="Kelola siaran kampanye notifikasi terjadwal, segmen audiens pluggable, dan pemantauan progres latar belakang.">
                @if ($canManage)
                    <x-slot:actions>
                        <span class="d-inline-flex"
                            data-bs-toggle="tooltip"
                            data-bs-placement="bottom"
                            data-bs-title="Buat siaran pengumuman baru atau jadwalkan pengiriman pesan massal">
                            <button type="button"
                                class="btn exec-action-btn btn-primary shadow-sm"
                                data-bs-toggle="modal"
                                data-bs-target="#campaignFormModal"
                                aria-label="Buat Kampanye Baru">
                                <em class="icon ni ni-plus-circle exec-action-icon"></em>
                                <span class="exec-action-label">Buat Kampanye</span>
                            </button>
                        </span>
                    </x-slot:actions>
                @endif
            </x-custom.table.executive-header>

            <div class="row g-3 mb-4">
                <x-custom.cards.metric-card title="Total Kampanye" :value="$stats['total']" subtitle="Semua kampanye tercatat" theme="primary" icon="ni-send-alt" />
                <x-custom.cards.metric-card title="Aktif / Terjadwal" :value="$stats['running']" subtitle="Menunggu atau berjalan" theme="info" icon="ni-clock" />
                <x-custom.cards.metric-card title="Selesai" :value="$stats['completed']" subtitle="Kampanye tuntas" theme="success" icon="ni-check-circle-fill" />
                <x-custom.cards.metric-card title="Total Terkirim" :value="$stats['sent_total']" subtitle="Akumulasi penerima sukses" theme="indigo" icon="ni-users" />
            </div>

            <x-custom.table.filter-panel-styles />

            <div x-data="{ showFilters: @entangle('showFilters') }">
                <x-custom.table.card :ready="$readyToLoad" :shimmer-rows="5" :shimmer-cols="6">
                    <x-custom.table.toolbar
                        :show-search="true"
                        search-model="textSearch"
                        search-placeholder="Cari judul kampanye, template key, atau konten..."
                        :show-filter="true"
                        filter-target="showFilters"
                        :filter-active-count="$this->getActiveFilterCount()"
                        :show-display="true"
                        :per-page="$perPage"
                        :show-options="$show"
                        :order="$sortDirection" />

                    <div x-show="showFilters" style="display: none;" x-transition>
                        <x-custom.table.filter-panel :filterFields="$this->filterFields()" title="Filter Kampanye" icon="ni-filter" />
                    </div>

                    <div class="p-0 card-inner table-responsive nk-tb-scrollable">
                        <table class="table table-hover align-middle mb-0" style="min-width: 820px;">
                            <thead class="user-table-head table-light text-muted small text-uppercase">
                                <tr>
                                    <th>Kampanye</th>
                                    <th>
                                        <span class="d-inline-flex align-items-center gap-1">
                                            <span>Saluran</span>
                                            <x-custom.tooltip-hint text="Jalur pengiriman yang digunakan kampanye ini (In-App di lonceng aplikasi, Email, WhatsApp, atau Siaran Langsung)." />
                                        </span>
                                    </th>
                                    <th class="text-center">
                                        <span class="d-inline-flex align-items-center gap-1">
                                            <span>Audiens</span>
                                            <x-custom.tooltip-hint text="Total penerima pesan beserta status keberhasilannya. Fitur Partial Retry hanya mengirim ulang ke penerima yang gagal tanpa mengganggu penerima yang sudah sukses." />
                                        </span>
                                    </th>
                                    <th class="text-center">Status</th>
                                    <th>Jadwal</th>
                                    <th class="text-end pe-4">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if ($campaigns)
                                    @forelse ($campaigns as $campaign)
                                        <tr class="user-row-item" wire:key="campaign-row-{{ $campaign->id }}">
                                            <td>
                                                <div class="fw-bold text-dark">{{ $campaign->title }}</div>
                                                @if ($campaign->template_key)
                                                    <code class="small text-primary">{{ $campaign->template_key }}</code>
                                                @endif
                                                <div class="small text-muted text-truncate" style="max-width: 320px;">
                                                    {{ $campaign->custom_body }}
                                                </div>
                                            </td>
                                            <td>
                                                <div class="d-flex flex-wrap gap-1">
                                                    @foreach ((array) $campaign->channels as $ch)
                                                        <span class="badge bg-primary-dim text-primary rounded-pill px-2 py-0.5" style="font-size: 10px;">
                                                            {{ strtoupper((string) $ch) }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                <div class="fw-bold text-dark">{{ number_format($campaign->total_recipients) }}</div>
                                                <div class="small text-muted">
                                                    <span class="text-success">{{ $campaign->sent_count }} terkirim</span>
                                                    @if ($campaign->failed_count > 0)
                                                        · <span class="text-danger">{{ $campaign->failed_count }} gagal</span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                <x-custom.badge.live-status :status="$campaign->status" :label="ucfirst($campaign->status)" :pulse="$campaign->status === 'running'" size="xs" />
                                            </td>
                                            <td>
                                                @if ($campaign->scheduled_at)
                                                    <div class="small fw-semibold text-dark">{{ $campaign->scheduled_at->format('d M Y H:i') }}</div>
                                                @else
                                                    <span class="small text-muted">Segera / Manual</span>
                                                @endif
                                            </td>
                                            <td class="text-end pe-4">
                                                @if ($canManage)
                                                    <div class="d-inline-flex align-items-center gap-1">
                                                        @if (in_array($campaign->status, ['draft', 'scheduled'], true))
                                                            <button type="button"
                                                                class="btn btn-xs btn-icon btn-outline-primary rounded-circle"
                                                                wire:click="dispatchNow({{ $campaign->id }})"
                                                                wire:loading.attr="disabled"
                                                                wire:target="dispatchNow({{ $campaign->id }})"
                                                                data-bs-toggle="tooltip"
                                                                data-bs-title="Kirim kampanye ini sekarang ke seluruh penerima"
                                                                aria-label="Kirim Sekarang">
                                                                <span wire:loading.remove wire:target="dispatchNow({{ $campaign->id }})">
                                                                    <em class="icon ni ni-send"></em>
                                                                </span>
                                                                <span wire:loading wire:target="dispatchNow({{ $campaign->id }})" style="display: none;">
                                                                    <span class="spinner-border spinner-border-sm"></span>
                                                                </span>
                                                            </button>
                                                        @endif

                                                        @if ($campaign->failed_count > 0)
                                                            <button type="button"
                                                                class="btn btn-xs btn-icon btn-outline-warning rounded-circle"
                                                                wire:click="retryFailed({{ $campaign->id }})"
                                                                wire:loading.attr="disabled"
                                                                wire:target="retryFailed({{ $campaign->id }})"
                                                                data-bs-toggle="tooltip"
                                                                data-bs-title="Partial Retry: kirim ulang hanya ke {{ $campaign->failed_count }} penerima yang gagal (penerima sukses tidak dikirimi ulang)"
                                                                aria-label="Ulangi Penerima Gagal">
                                                                <span wire:loading.remove wire:target="retryFailed({{ $campaign->id }})">
                                                                    <em class="icon ni ni-reload"></em>
                                                                </span>
                                                                <span wire:loading wire:target="retryFailed({{ $campaign->id }})" style="display: none;">
                                                                    <span class="spinner-border spinner-border-sm"></span>
                                                                </span>
                                                            </button>
                                                        @endif

                                                        <div class="dropdown d-inline-block">
                                                            <button type="button"
                                                                class="btn btn-xs btn-icon btn-outline-secondary rounded-circle"
                                                                data-bs-toggle="dropdown"
                                                                data-tooltip="Tindakan lainnya untuk kampanye ini"
                                                                data-bs-placement="top"
                                                                aria-expanded="false"
                                                                aria-label="Menu aksi kampanye">
                                                                <em class="icon ni ni-more-v"></em>
                                                            </button>
                                                            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                                                @if (in_array($campaign->status, ['draft', 'scheduled'], true))
                                                                    <li>
                                                                        <button type="button" class="dropdown-item"
                                                                            wire:click="dispatchNow({{ $campaign->id }})"
                                                                            wire:loading.attr="disabled"
                                                                            wire:target="dispatchNow({{ $campaign->id }})">
                                                                            <span wire:loading.remove wire:target="dispatchNow({{ $campaign->id }})">
                                                                                <em class="icon ni ni-send text-primary me-1"></em>Kirim Sekarang
                                                                            </span>
                                                                            <span wire:loading wire:target="dispatchNow({{ $campaign->id }})" style="display: none;">
                                                                                <span class="spinner-border spinner-border-sm me-1"></span>Mengirim...
                                                                            </span>
                                                                        </button>
                                                                    </li>
                                                                @endif

                                                                @if ($campaign->failed_count > 0)
                                                                    <li>
                                                                        <button type="button" class="dropdown-item"
                                                                            wire:click="retryFailed({{ $campaign->id }})"
                                                                            wire:loading.attr="disabled"
                                                                            wire:target="retryFailed({{ $campaign->id }})">
                                                                            <span wire:loading.remove wire:target="retryFailed({{ $campaign->id }})">
                                                                                <em class="icon ni ni-reload text-warning me-1"></em>Retry Penerima Gagal ({{ $campaign->failed_count }})
                                                                            </span>
                                                                            <span wire:loading wire:target="retryFailed({{ $campaign->id }})" style="display: none;">
                                                                                <span class="spinner-border spinner-border-sm me-1"></span>Memproses...
                                                                            </span>
                                                                        </button>
                                                                    </li>
                                                                @endif

                                                                @if (in_array($campaign->status, ['scheduled', 'running'], true))
                                                                    <li>
                                                                        <button type="button" class="dropdown-item text-warning"
                                                                            wire:click="cancelCampaign({{ $campaign->id }})"
                                                                            wire:loading.attr="disabled"
                                                                            wire:target="cancelCampaign({{ $campaign->id }})">
                                                                            <span wire:loading.remove wire:target="cancelCampaign({{ $campaign->id }})">
                                                                                <em class="icon ni ni-na me-1"></em>Batalkan Jadwal / Proses
                                                                            </span>
                                                                            <span wire:loading wire:target="cancelCampaign({{ $campaign->id }})" style="display: none;">
                                                                                <span class="spinner-border spinner-border-sm me-1"></span>Membatalkan...
                                                                            </span>
                                                                        </button>
                                                                    </li>
                                                                @endif

                                                                <li>
                                                                    <button type="button" class="dropdown-item text-danger"
                                                                        wire:confirm="Hapus kampanye '{{ $campaign->title }}'?"
                                                                        wire:click="deleteCampaign({{ $campaign->id }})"
                                                                        wire:loading.attr="disabled"
                                                                        wire:target="deleteCampaign({{ $campaign->id }})">
                                                                        <span wire:loading.remove wire:target="deleteCampaign({{ $campaign->id }})">
                                                                            <em class="icon ni ni-trash me-1"></em>Hapus Kampanye
                                                                        </span>
                                                                        <span wire:loading wire:target="deleteCampaign({{ $campaign->id }})" style="display: none;">
                                                                            <span class="spinner-border spinner-border-sm me-1"></span>Menghapus...
                                                                        </span>
                                                                    </button>
                                                                </li>
                                                            </ul>
                                                        </div>
                                                    </div>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <x-custom.table.empty-state colspan="6" icon="ni-send-alt" title="Belum ada kampanye notifikasi" description="Buat kampanye pertama untuk mengirim siaran multi-saluran ke segmen pengguna terpilih." />
                                    @endforelse
                                @endif
                            </tbody>
                        </table>
                    </div>

                    @if ($campaigns)
                        <x-custom.table.pagination :paginator="$campaigns" />
                    @endif
                </x-custom.table.card>
            </div>

        </div>
    </div>

    <!-- Client-Side Triggered Modal Buat Kampanye -->
    <div class="modal fade" id="campaignFormModal" tabindex="-1" aria-labelledby="campaignFormModalLabel" aria-hidden="true" wire:ignore.self>
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content campaign-modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-header campaign-modal-header border-bottom px-4 py-3">
                    <h5 class="modal-title fw-bold text-dark" id="campaignFormModalLabel">
                        <em class="icon ni ni-send-alt text-primary me-2"></em>Buat Kampanye Notifikasi Baru
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body campaign-modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-7">
                            <label class="form-label fw-bold text-dark small">Judul Kampanye</label>
                            <input type="text" class="form-control" wire:model="campaignTitle" placeholder="Contoh: Pengumuman Pemeliharaan Terjadwal">
                            @error('campaignTitle') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                        <div class="col-md-5">
                            <label class="form-label fw-bold text-dark small d-inline-flex align-items-center gap-1">
                                <span>Template (Opsional)</span>
                                <x-custom.tooltip-hint text="Pilih template siap pakai jika ingin menggunakan format pesan yang sudah tersimpan di sistem, atau biarkan Pesan Kustom untuk menulis bebas." />
                            </label>
                            <div wire:ignore wire:key="cmp-tpl-wrap">
                                <select id="cmpTemplateSelect" class="form-select campaign-modal-select2" data-search="on" data-placeholder="Pilih Template...">
                                    <option value="">Pesan Kustom</option>
                                    @foreach ($templateOptions as $opt)
                                        <option value="{{ $opt['value'] }}">{{ $opt['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold text-dark small">Judul Pesan Notifikasi</label>
                            <input type="text" class="form-control" wire:model="customTitle" placeholder="Opsional (default menggunakan judul kampanye)">
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold text-dark small">Isi Pesan Kampanye</label>
                            <textarea class="form-control" rows="4" wire:model="customBody" placeholder="Tulis pesan untuk penerima kampanye..."></textarea>
                            @error('customBody') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark small d-inline-flex align-items-center gap-1">
                                <span>Tautan Aksi Internal (Opsional)</span>
                                <x-custom.tooltip-hint text="Halaman di dalam aplikasi yang akan terbuka saat penerima mengeklik notifikasi ini (contoh: /dashboard)." />
                            </label>
                            <input type="text" class="form-control" wire:model="actionUrl" placeholder="/dashboard">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark small d-inline-flex align-items-center gap-1">
                                <span>Jadwalkan Pengiriman (Opsional)</span>
                                <x-custom.tooltip-hint text="Kosongkan jika ingin dikirim segera, atau pilih tanggal dan jam tertentu agar sistem mengirimkannya secara otomatis nanti." />
                            </label>
                            <input type="datetime-local" class="form-control" wire:model="scheduledAt">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark small">Filter Role Audiens</label>
                            <div wire:ignore wire:key="cmp-role-wrap">
                                <select id="cmpRoleSelect" class="form-select campaign-modal-select2" data-search="on" data-placeholder="Semua Role">
                                    <option value="">Semua Role</option>
                                    @foreach ($roleOptions as $r)
                                        <option value="{{ $r }}">{{ $r }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark small">Status Akun</label>
                            <div wire:ignore wire:key="cmp-status-wrap">
                                <select id="cmpStatusSelect" class="form-select campaign-modal-select2" data-search="on">
                                    <option value="1">Hanya Akun Aktif</option>
                                    <option value="0">Hanya Akun Nonaktif</option>
                                    <option value="all">Semua Status Akun</option>
                                </select>
                            </div>
                        </div>

                        @if (! empty($audienceExtensionOptions))
                            <div class="col-12">
                                <label class="form-label fw-bold text-dark small">Segmen Audiens Kustom (Extension)</label>
                                <div wire:ignore wire:key="cmp-ext-wrap">
                                    <select id="cmpAudienceExtSelect" class="form-select campaign-modal-select2" data-search="on">
                                        <option value="">Filter Standar</option>
                                        @foreach ($audienceExtensionOptions as $ext)
                                            <option value="{{ $ext['value'] }}">{{ $ext['label'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        @endif

                        <div class="col-12">
                            <label class="form-label fw-bold text-dark small d-inline-flex align-items-center gap-1 mb-2">
                                <span>Saluran Pengiriman</span>
                                <x-custom.tooltip-hint text="Anda dapat mencentang lebih dari satu saluran agar pesan diterima di aplikasi sekaligus lewat Email atau WhatsApp." />
                            </label>
                            <div class="d-flex flex-wrap gap-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="cmpChInApp" wire:model="channelInApp">
                                    <label class="form-check-label" for="cmpChInApp">In-App</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="cmpChEmail" wire:model="channelEmail">
                                    <label class="form-check-label" for="cmpChEmail">Email</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="cmpChWa" wire:model="channelWhatsapp">
                                    <label class="form-check-label" for="cmpChWa">WhatsApp (WAKU)</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="cmpChBroadcast" wire:model="channelBroadcast">
                                    <label class="form-check-label" for="cmpChBroadcast">Broadcast (Reverb)</label>
                                </div>
                            </div>
                            @error('channels') <span class="text-danger small d-block mt-1">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>

                <div class="modal-footer campaign-modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="button"
                        class="btn btn-outline-primary rounded-pill px-4 d-inline-flex align-items-center gap-1"
                        wire:click="saveCampaign(false)"
                        wire:loading.attr="disabled"
                        wire:target="saveCampaign(false)">
                        <span wire:loading.remove wire:target="saveCampaign(false)">Simpan Draft / Jadwal</span>
                        <span wire:loading wire:target="saveCampaign(false)" style="display: none;">
                            <span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...
                        </span>
                    </button>
                    <button type="button"
                        class="btn btn-primary rounded-pill px-4 d-inline-flex align-items-center gap-1"
                        wire:click="saveCampaign(true)"
                        wire:loading.attr="disabled"
                        wire:target="saveCampaign(true)">
                        <span wire:loading.remove wire:target="saveCampaign(true)">
                            <em class="icon ni ni-send me-1"></em>Simpan & Kirim Sekarang
                        </span>
                        <span wire:loading wire:target="saveCampaign(true)" style="display: none;">
                            <span class="spinner-border spinner-border-sm me-1"></span>Memproses...
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <style>
        .campaign-modal-header,
        .campaign-modal-footer {
            background: #f8fafc;
        }
        .campaign-modal-content,
        .campaign-modal-body {
            background: #ffffff;
        }
        .dark-mode .campaign-modal-content,
        [data-theme="dark"] .campaign-modal-content,
        [data-bs-theme="dark"] .campaign-modal-content,
        html.dark-mode .campaign-modal-content,
        body.dark-mode .campaign-modal-content,
        .dark-mode .campaign-modal-body,
        [data-theme="dark"] .campaign-modal-body,
        [data-bs-theme="dark"] .campaign-modal-body,
        html.dark-mode .campaign-modal-body,
        body.dark-mode .campaign-modal-body {
            background: #141c26 !important;
            border-color: #203247 !important;
            color: #cbd5e1 !important;
        }
        .dark-mode .campaign-modal-header,
        [data-theme="dark"] .campaign-modal-header,
        [data-bs-theme="dark"] .campaign-modal-header,
        html.dark-mode .campaign-modal-header,
        body.dark-mode .campaign-modal-header,
        .dark-mode .campaign-modal-footer,
        [data-theme="dark"] .campaign-modal-footer,
        [data-bs-theme="dark"] .campaign-modal-footer,
        html.dark-mode .campaign-modal-footer,
        body.dark-mode .campaign-modal-footer {
            background: #192534 !important;
            border-color: #203247 !important;
        }
        .dark-mode .campaign-modal-content .text-dark,
        [data-theme="dark"] .campaign-modal-content .text-dark,
        [data-bs-theme="dark"] .campaign-modal-content .text-dark,
        html.dark-mode .campaign-modal-content .text-dark,
        body.dark-mode .campaign-modal-content .text-dark {
            color: #f1f5f9 !important;
        }
    </style>

    @if (method_exists($this, 'alertEvent'))
        <x-custom.job-progress-overlay />
    @endif

    <script @nonce>
        document.addEventListener('livewire:init', () => {
            const initCampaignModalSelect2 = (attempts = 0) => {
                if (typeof window.jQuery === 'undefined' || typeof window.jQuery.fn.select2 === 'undefined') {
                    if (attempts < 20) {
                        setTimeout(() => initCampaignModalSelect2(attempts + 1), 150);
                    }
                    return;
                }

                const $modal = window.jQuery('#campaignFormModal');
                const bindings = [
                    ['#cmpTemplateSelect', 'templateKey'],
                    ['#cmpRoleSelect', 'targetRole'],
                    ['#cmpStatusSelect', 'statusAccount'],
                    ['#cmpAudienceExtSelect', 'audienceExtension'],
                ];

                bindings.forEach(([selector, prop]) => {
                    const $el = window.jQuery(selector);
                    if (!$el.length) return;
                    if ($el.data('select2')) {
                        $el.select2('destroy');
                    }
                    $el.select2({
                        dropdownParent: $modal,
                        width: '100%',
                        dropdownAutoWidth: false,
                        minimumResultsForSearch: 0,
                    }).on('change', function () {
                        @this.set(prop, window.jQuery(this).val() ?? '');
                    });
                });
            };

            initCampaignModalSelect2();

            Livewire.on('close-campaign-modal', () => {
                const modalEl = document.getElementById('campaignFormModal');
                if (modalEl && typeof bootstrap !== 'undefined') {
                    const instance = bootstrap.Modal.getInstance(modalEl);
                    if (instance) instance.hide();
                }
            });
        });
    </script>
</div>
