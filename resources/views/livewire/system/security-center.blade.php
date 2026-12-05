<div class="container-fluid" wire:init="loadDataInit" x-data="{ showFilters: @entangle('showFilters') }">
    <div class="nk-content-inner">
        <div class="nk-content-body">
            <!-- Executive Header Block -->
            <x-custom.table.executive-header
                theme="rose"
                status-label="Runtime Shield"
                title="Security Center & Threat Defense"
                badge="WAF Active • Runtime Shield"
                icon="ni-shield-check"
                tooltip="Pusat komando pertahanan siber aplikasi: kelola pemblokiran alamat IP mencurigakan, pantau teguran pelanggaran (Warning Strikes), buka kunci akun, awasi sesi perangkat aktif, dan periksa aturan WAF."
                description="Pusat pertahanan siber terpadu: firewall IP, postur keamanan, deteksi brute-force, akun terkunci, manajemen sesi, dan pelanggaran CSP.">
                <x-slot:actions>
                    <span class="d-inline-flex"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        data-bs-title="Tambahkan alamat IP mencurigakan ke daftar blokir secara manual"
                        title="Blokir IP Manual">
                        <button type="button"
                            class="btn exec-action-btn btn-danger shadow-sm"
                            data-bs-toggle="modal"
                            data-bs-target="#modalManualBlacklist"
                            aria-label="Blokir IP Manual">
                            <em class="icon ni ni-plus-circle exec-action-icon"></em>
                            <span class="exec-action-label ms-1">Blokir IP Manual</span>
                        </button>
                    </span>

                    <x-custom.table.header-action-button
                        icon="ni-reload"
                        label="Refresh Data"
                        tooltip="Muat ulang metrik ancaman, sesi aktif, dan daftar blokir terbaru"
                        data-bs-title="Muat ulang metrik ancaman, sesi aktif, dan daftar blokir terbaru"
                        loadingLabel="Memuat..."
                        variant="ghost"
                        wireClick="$refresh"
                        wireTarget="$refresh" />
                </x-slot:actions>
            </x-custom.table.executive-header>

            @if (! $readyToLoad)
                <x-custom.shimmer.metric-cards :count="4" />
                <x-custom.shimmer.table :rows="6" :cols="5" :with-toolbar="true" />
            @else
                <!-- 4 KPI Overview Cards -->
                <div class="row g-3 mb-4">
                    <x-custom.cards.metric-card
                        title="Total IP Blacklist"
                        :value="$metrics['total_blocks'] ?? 0"
                        :subtitle="($metrics['permanent_blocks'] ?? 0) . ' Permanen • ' . ($metrics['temporary_blocks'] ?? 0) . ' Temporary'"
                        theme="danger"
                        icon="ni-shield-alert" />

                    <x-custom.cards.metric-card
                        title="Warning Strikes"
                        :value="$metrics['active_strikes'] ?? 0"
                        subtitle="Potensi eskalasi blokir permanen"
                        theme="warning"
                        icon="ni-alert-circle" />

                    <x-custom.cards.metric-card
                        title="Security Events Hari Ini"
                        :value="$metrics['events_today'] ?? 0"
                        :subtitle="($metrics['critical_today'] ?? 0) . ' insiden kritikal terdeteksi'"
                        theme="info"
                        icon="ni-activity" />

                    <x-custom.cards.metric-card
                        title="Akun Terkunci"
                        :value="$metrics['locked_accounts_count'] ?? 0"
                        :subtitle="'2FA: ' . ($metrics['two_factor']['percentage'] ?? 0) . '% (' . ($metrics['two_factor']['enabled_count'] ?? 0) . '/' . ($metrics['two_factor']['total_users'] ?? 0) . ')'"
                        theme="{{ ($metrics['locked_accounts_count'] ?? 0) > 0 ? 'purple' : 'success' }}"
                        icon="ni-lock-alt" />
                </div>

                <!-- Security Posture Overview & Recent CSP Violations -->
                <div class="row g-3 mb-4">
                    <!-- Posture Overview & Weak Config Warnings -->
                    <div class="col-12 col-xl-6">
                        <div class="card user-mgmt-card shadow-sm border-0 h-100">
                            <div class="card-inner">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="stat-icon-wrap bg-grad-{{ $posture['color'] ?? 'info' }}" style="width: 38px; height: 38px; border-radius: 10px;">
                                            <em class="icon ni ni-shield-check fs-18px"></em>
                                        </div>
                                        <div>
                                            <h6 class="mb-0 fw-bold text-dark d-inline-flex align-items-center gap-1">
                                                <span>Postur Keamanan Runtime</span>
                                                <x-custom.tooltip-hint text="Nilai pemeriksaan otomatis terhadap kelengkapan pengaman server (seperti HTTPS, perlindungan cookie sesi, mode debug mati, dan aturan CSP)." />
                                            </h6>
                                            <span class="text-muted small d-block">{{ $posture['description'] ?? 'Evaluasi kebijakan dan konfigurasi keamanan aktif.' }}</span>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge {{ $posture['badge_class'] ?? 'bg-info' }} rounded-pill px-2.5 py-1 fw-bold">
                                            Grade {{ $posture['grade'] ?? '-' }} ({{ $posture['score'] ?? 0 }}/100)
                                        </span>
                                    </div>
                                </div>

                                <div class="progress progress-sm rounded-pill mb-3" style="height: 8px;">
                                    <div class="progress-bar rounded-pill" role="progressbar"
                                        style="width: {{ min(100, max(0, (int) ($posture['score'] ?? 0))) }}%; background: {{ $posture['bg_gradient'] ?? 'linear-gradient(135deg, #0284c7, #0ea5e9)' }};"
                                        aria-valuenow="{{ (int) ($posture['score'] ?? 0) }}" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>

                                @if (! empty($posture['checks']))
                                    <div class="d-flex flex-wrap gap-1.5 mb-3">
                                        @foreach ($posture['checks'] as $check)
                                            @php $passed = (bool) ($check['passed'] ?? false); @endphp
                                            <x-custom.badge.live-status
                                                :color="$passed ? 'emerald' : 'rose'"
                                                theme="light"
                                                size="xs"
                                                :pulse="false"
                                                :dot="false"
                                                :icon="$passed ? 'ni-check-circle' : 'ni-alert-circle'"
                                                :label="($check['label'] ?? 'Check') . ' (+' . ($check['points'] ?? 0) . ')'" />
                                        @endforeach
                                    </div>
                                @endif

                                <div class="border-top pt-3">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <span class="text-uppercase fw-bold text-muted fs-11px d-inline-flex align-items-center gap-1">
                                            <span>Weak Config Warnings</span>
                                            <x-custom.tooltip-hint text="Daftar peringatan jika ditemukan pengaturan lingkungan server yang belum optimal untuk keamanan produksi." />
                                        </span>
                                        <span class="badge sec-center-chip rounded-pill fs-11px">
                                            {{ count($posture['warnings'] ?? []) }} Peringatan
                                        </span>
                                    </div>

                                    @if (empty($posture['warnings']))
                                        <div class="sec-center-surface-alt rounded-3 p-2.5 small d-flex align-items-center gap-2">
                                            <em class="icon ni ni-check-circle text-success fs-16px"></em>
                                            <span>Tidak ada kelemahan konfigurasi runtime yang terdeteksi.</span>
                                        </div>
                                    @else
                                        <div class="d-flex flex-column gap-2">
                                            @foreach ($posture['warnings'] as $warning)
                                                @php
                                                    $isStructured = is_array($warning);
                                                    $warnSeverity = $isStructured ? strtolower((string) ($warning['severity'] ?? 'medium')) : 'medium';
                                                    $warnTitle = $isStructured ? (string) ($warning['title'] ?? 'Peringatan Konfigurasi') : 'Peringatan Konfigurasi';
                                                    $warnDetail = $isStructured ? (string) ($warning['detail'] ?? ($warning['message'] ?? '')) : (string) $warning;
                                                @endphp
                                                <div class="sec-center-warning-box {{ $warnSeverity === 'critical' ? 'is-critical' : '' }} rounded-3 p-2.5 small">
                                                    <div class="d-flex align-items-start gap-2">
                                                        <em class="icon ni ni-alert-circle mt-0.5 flex-shrink-0"></em>
                                                        <div class="min-w-0">
                                                            <div class="fw-bold">{{ $warnTitle }} <span class="text-uppercase fs-10px opacity-75">({{ $warnSeverity }})</span></div>
                                                            @if ($warnDetail !== '')
                                                                <div class="fs-12px opacity-90">{{ $warnDetail }}</div>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent CSP Violations -->
                    <div class="col-12 col-xl-6">
                        <div class="card user-mgmt-card shadow-sm border-0 h-100">
                            <div class="card-inner">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="stat-icon-wrap bg-grad-warning" style="width: 38px; height: 38px; border-radius: 10px;">
                                            <em class="icon ni ni-code fs-18px"></em>
                                        </div>
                                        <div>
                                            <h6 class="mb-0 fw-bold text-dark d-inline-flex align-items-center gap-1">
                                                <span>Recent CSP Violations</span>
                                                <x-custom.tooltip-hint text="CSP Violations adalah laporan otomatis dari browser ketika ada skrip atau elemen luar tidak dikenal yang diblokir oleh kebijakan keamanan Content Security Policy." />
                                            </h6>
                                            <span class="text-muted small d-block">Ringkasan laporan Content Security Policy dari browser klien (maks 24 jam).</span>
                                        </div>
                                    </div>
                                    <span class="badge sec-center-chip rounded-pill fs-11px">
                                        {{ count($cspViolations ?? []) }} Laporan
                                    </span>
                                </div>

                                @if (empty($cspViolations))
                                    <div class="sec-center-surface-alt rounded-3 p-4 text-center">
                                        <em class="icon ni ni-shield-check text-success fs-28px d-block mb-1"></em>
                                        <div class="fw-semibold text-dark small">Belum Ada Pelanggaran CSP</div>
                                        <div class="text-muted fs-12px">Seluruh skrip dan resource mematuhi kebijakan nonce CSP aktif.</div>
                                    </div>
                                @else
                                    <div class="table-responsive" style="max-height: 280px; overflow-y: auto;">
                                        <table class="table table-sm table-hover align-middle mb-0">
                                            <thead class="user-table-head text-muted small text-uppercase fw-bold">
                                                <tr>
                                                    <th>Directive</th>
                                                    <th>Blocked URI</th>
                                                    <th>Document</th>
                                                    <th class="text-end">Waktu</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($cspViolations as $idx => $viol)
                                                    <tr class="user-row-item" wire:key="csp-viol-{{ $idx }}">
                                                        <td>
                                                            <span class="badge badge-soft-rose rounded-pill font-monospace fs-11px">
                                                                {{ $viol['violated_directive'] ?? 'unknown' }}
                                                            </span>
                                                        </td>
                                                        <td class="font-monospace fs-11px text-truncate" style="max-width: 170px;" title="{{ $viol['blocked_uri'] ?? '-' }}">
                                                            {{ $viol['blocked_uri'] ?? '-' }}
                                                        </td>
                                                        <td class="fs-11px text-muted text-truncate" style="max-width: 160px;" title="{{ $viol['document_uri'] ?? '-' }}">
                                                            {{ $viol['document_uri'] ?? '-' }}
                                                        </td>
                                                        <td class="text-end fs-11px text-muted text-nowrap">
                                                            {{ ! empty($viol['reported_at']) ? \Illuminate\Support\Carbon::parse($viol['reported_at'])->diffForHumans() : '-' }}
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Scrollable Navigation Tabs (Card Container + Per-Tab Loading Standard) -->
                <x-custom.tabs.scrollable-nav>
                    <x-custom.tabs.tab-pill
                        :active="$activeTab === 'blacklist'"
                        icon="ni-na"
                        iconColor="text-danger"
                        title="IP Blacklist & Defense"
                        :count="$metrics['total_blocks'] ?? 0"
                        theme="rose"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        data-bs-title="Kelola daftar alamat IP yang sedang diblokir sementara maupun permanen"
                        wire:click="changeTab('blacklist')"
                        wireTarget="changeTab('blacklist')" />

                    <x-custom.tabs.tab-pill
                        :active="$activeTab === 'events'"
                        icon="ni-list-check"
                        iconColor="text-primary"
                        title="Security Event Logs"
                        :count="$metrics['events_today'] ?? 0"
                        theme="indigo"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        data-bs-title="Pantau catatan insiden ancaman, pemblokiran otomatis, dan aktivitas mencurigakan"
                        wire:click="changeTab('events')"
                        wireTarget="changeTab('events')" />

                    <x-custom.tabs.tab-pill
                        :active="$activeTab === 'sessions'"
                        icon="ni-users"
                        iconColor="text-info"
                        title="Active User Sessions"
                        theme="emerald"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        data-bs-title="Lihat daftar perangkat pengguna yang sedang login aktif dan cabut sesi jika mencurigakan"
                        wire:click="changeTab('sessions')"
                        wireTarget="changeTab('sessions')" />

                    <x-custom.tabs.tab-pill
                        :active="in_array($activeTab, ['locked_accounts', 'accounts'], true)"
                        icon="ni-lock-alt"
                        iconColor="text-warning"
                        title="Akun Terkunci"
                        :count="$metrics['locked_accounts_count'] ?? 0"
                        theme="amber"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        data-bs-title="Buka kembali akun pengguna yang terkunci otomatis akibat salah memasukkan kata sandi berulang kali"
                        wire:click="changeTab('locked_accounts')"
                        wireTarget="changeTab('locked_accounts')" />

                    <x-custom.tabs.tab-pill
                        :active="$activeTab === 'login_logs'"
                        icon="ni-signin"
                        iconColor="text-purple"
                        title="Aktivitas Log Login"
                        :count="$metrics['login_logs']['today_total'] ?? 0"
                        theme="purple"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        data-bs-title="Telusuri riwayat keberhasilan dan kegagalan login lengkap dengan info browser serta alamat IP"
                        wire:click="changeTab('login_logs')"
                        wireTarget="changeTab('login_logs')" />

                    <x-custom.tabs.tab-pill
                        :active="$activeTab === 'rules'"
                        icon="ni-shield-star"
                        iconColor="text-success"
                        title="WAF & Anti-DDoS Rules"
                        theme="emerald"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        data-bs-title="Pelajari aturan pelindung otomatis WAF, batas percobaan trafik, dan daftar IP tepercaya (Whitelist)"
                        wire:click="changeTab('rules')"
                        wireTarget="changeTab('rules')" />
                </x-custom.tabs.scrollable-nav>

                <!-- TAB 1: IP BLACKLIST & THREAT DEFENSE -->
                @if ($activeTab === 'blacklist')
                    <x-custom.table.card wire:key="tab-blacklist-block" :ready="true">
                        <x-custom.table.toolbar
                            searchModel="textSearch"
                            searchPlaceholder="Cari IP Address atau alasan pemblokiran..."
                            :showFilter="false"
                            :perPage="$perPage"
                            :showOptions="$show"
                            :order="$order">
                            <x-slot:left>
                                <div class="d-flex align-items-center gap-2 flex-wrap" x-data="userBulkSelect('selectBulkActionBlacklist')">
                                    <div class="bulk-select-wrap" style="min-width: 210px;" wire:ignore>
                                        <select id="selectBulkActionBlacklist"
                                            class="form-select js-select2"
                                            data-search="off"
                                            data-placeholder="Pilih Aksi Massal..."
                                            wire:model="bulkAction"
                                            data-csp-selectbox-id="selectBulkActionBlacklist" data-csp-selectbox-model="bulkAction" data-csp-selectbox-defer="false">
                                            <option value="">Pilih Aksi Massal...</option>
                                            <option value="delete">Unblock IP Terpilih</option>
                                        </select>
                                    </div>

                                    <button type="button"
                                        class="btn btn-sm btn-primary rounded-3"
                                        @click.prevent="$confirmBulkAction($wire, 'Yakin ingin membuka blokir IP yang dipilih?')"
                                        wire:loading.attr="disabled"
                                        wire:target="bulkButton"
                                        :disabled="!bulkActionVal || {{ (! $this->hasBulkSelection()) ? 'true' : 'false' }}"
                                        :class="{ 'disabled': !bulkActionVal || {{ (! $this->hasBulkSelection()) ? 'true' : 'false' }} }">
                                        <span wire:loading.remove wire:target="bulkButton">Terapkan</span>
                                        <span wire:loading wire:target="bulkButton" style="display: none;">
                                            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Memproses...
                                        </span>
                                    </button>
                                </div>
                            </x-slot:left>

                            <x-slot:right>
                                <div class="me-1" style="min-width: 195px;">
                                    <x-custom.forms.select2
                                        model="filter_blacklist_type"
                                        label="Tipe Blokir"
                                        placeholder="Semua Tipe Blokir"
                                        :allow-clear="true"
                                        :is-live="true"
                                        :data="[
                                            ['value' => 'temporary', 'label' => config('security.temporary_block_minutes', 10) . ' Menit (Temporary)'],
                                            ['value' => 'permanent', 'label' => 'Permanen (' . config('security.max_strikes', 3) . ' Strikes)'],
                                        ]" />
                                </div>
                            </x-slot:right>
                        </x-custom.table.toolbar>

                        <x-custom.table.selection-banner
                            :selected="$selected"
                            :select-all-matching="$selectAllMatching"
                            :excluded-ids="$excludedIds"
                            :total="isset($blacklists) ? $blacklists->total() : 0"
                            label="IP blacklist" />

                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="user-table-head text-muted small text-uppercase fw-bold border-bottom">
                                    <tr>
                                        <th style="width: 40px;" class="text-center">
                                            <div class="custom-control custom-control-sm custom-checkbox notext">
                                                <input type="checkbox" class="custom-control-input" id="uid-bl-all" wire:model.live="selectAll">
                                                <label class="custom-control-label" for="uid-bl-all"></label>
                                            </div>
                                        </th>
                                        <th>
                                            <span class="d-inline-flex align-items-center gap-1">
                                                <span>IP Address &amp; Incident</span>
                                                <x-custom.tooltip-hint text="Alamat jaringan (IP Blacklist) yang sedang dicegah mengakses aplikasi beserta kode laporan insidennya." />
                                            </span>
                                        </th>
                                        <th>
                                            <span class="d-inline-flex align-items-center gap-1">
                                                <span>Strike Warning</span>
                                                <x-custom.tooltip-hint text="Jumlah poin pelanggaran (Warning Strikes) yang dikumpulkan IP ini. Mencapai batas maksimal akan memicu blokir permanen otomatis." />
                                            </span>
                                        </th>
                                        <th>Alasan Pemblokiran</th>
                                        <th>Durasi / Status</th>
                                        <th>Waktu Diblokir</th>
                                        <th class="text-end" style="width: 130px;">Tindakan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @if (! isset($blacklists) || $blacklists->isEmpty())
                                        <x-custom.table.empty-state
                                            colspan="7"
                                            icon="ni-shield-check"
                                            title="Sistem Aman, Tidak Ada IP Diblokir"
                                            description="Seluruh lalu lintas bersih atau tidak ada data yang cocok dengan pencarian." />
                                    @else
                                        @php $maxStrikes = config('security.max_strikes', 3); @endphp
                                        @foreach ($blacklists as $b)
                                            @php
                                                $isPerm = ($b->is_permanent || is_null($b->blocked_until));
                                                $isExpired = (! $isPerm && $b->blocked_until && $b->blocked_until->isPast());
                                                $remSec = (! $isPerm && $b->blocked_until) ? max(0, now()->diffInSeconds($b->blocked_until, false)) : 0;
                                                $remMin = (int) ceil($remSec / 60);
                                            @endphp
                                            <tr class="user-row-item {{ in_array((string) $b->id, $selected, true) ? 'is-selected' : '' }}" wire:key="bl-item-{{ $b->id }}">
                                                <td class="text-center">
                                                    <div class="custom-control custom-control-sm custom-checkbox notext">
                                                        <input type="checkbox" class="custom-control-input" value="{{ $b->id }}" id="uid-bl-{{ $b->id }}" wire:model.live="selected">
                                                        <label class="custom-control-label" for="uid-bl-{{ $b->id }}"></label>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="d-flex align-items-center flex-wrap gap-1">
                                                        <span class="badge sec-center-chip font-monospace fw-bold">{{ $b->ip_address }}</span>
                                                        @if ($b->incident_id)
                                                            <span class="badge badge-soft-slate fs-11px">{{ $b->incident_id }}</span>
                                                        @endif
                                                    </div>
                                                </td>
                                                <td>
                                                    @if ($b->strike_count >= $maxStrikes)
                                                        <x-custom.badge.live-status color="rose" theme="light" size="xs" :pulse="false" label="Strike {{ $b->strike_count }}/{{ $maxStrikes }} (Max)" />
                                                    @elseif ($b->strike_count >= 2)
                                                        <x-custom.badge.live-status color="amber" theme="light" size="xs" :pulse="false" label="Strike {{ $b->strike_count }}/{{ $maxStrikes }}" />
                                                    @else
                                                        <x-custom.badge.live-status color="cyan" theme="light" size="xs" :pulse="false" label="Strike {{ $b->strike_count }}/{{ $maxStrikes }}" />
                                                    @endif
                                                </td>
                                                <td>
                                                    <span class="text-dark small d-inline-block text-truncate" style="max-width: 300px;" title="{{ $b->reason }}">
                                                        {{ $b->reason }}
                                                    </span>
                                                </td>
                                                <td>
                                                    @if ($isPerm)
                                                        <x-custom.badge.live-status color="rose" theme="light" size="xs" :pulse="false" label="Permanen" />
                                                    @elseif ($isExpired)
                                                        <x-custom.badge.live-status color="slate" theme="light" size="xs" :pulse="false" label="Expired" />
                                                    @else
                                                        <x-custom.badge.live-status color="amber" theme="light" size="xs" :pulse="false" label="Sisa ~{{ $remMin }} Menit" />
                                                    @endif
                                                </td>
                                                <td class="text-muted small" title="{{ $b->created_at }}">
                                                    {{ $b->created_at ? $b->created_at->diffForHumans() : '-' }}
                                                </td>
                                                <td class="text-end">
                                                    <button type="button"
                                                        class="btn btn-xs btn-outline-success rounded-pill px-2.5 fw-semibold"
                                                        data-bs-toggle="tooltip"
                                                        data-bs-title="Cabut pemblokiran dan izinkan kembali alamat IP ini mengakses aplikasi"
                                                        wire:click.prevent="confirmUnblockIp('{{ $b->ip_address }}')"
                                                        wire:loading.attr="disabled"
                                                        wire:target="confirmUnblockIp('{{ $b->ip_address }}')">
                                                        <span wire:loading.remove wire:target="confirmUnblockIp('{{ $b->ip_address }}')">
                                                            <em class="icon ni ni-unlock me-1"></em>Unblock
                                                        </span>
                                                        <span wire:loading wire:target="confirmUnblockIp('{{ $b->ip_address }}')" style="display: none;">
                                                            <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                                        </span>
                                                    </button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    @endif
                                </tbody>
                            </table>
                        </div>

                        @if (isset($blacklists) && $blacklists->count() > 0)
                            <x-custom.table.pagination :paginator="$blacklists" pageName="blacklistPage" />
                        @endif
                    </x-custom.table.card>
                @endif

                <!-- TAB 2: SECURITY EVENT LOGS (SystemAuditLog stream=SECURITY) -->
                @if ($activeTab === 'events')
                    <x-custom.table.card wire:key="tab-events-block" :ready="true">
                        <x-custom.table.toolbar
                            searchModel="textSearch"
                            searchPlaceholder="Cari IP Address, Aktor, Action, atau User Agent..."
                            :showFilter="true"
                            :filterActiveCount="$this->getActiveFilterCount()"
                            :perPage="$perPage"
                            :showOptions="$show"
                            :order="$order">
                            <x-slot:left>
                                <span class="badge badge-soft-indigo rounded-pill px-2.5 py-1 fw-semibold">
                                    Append-Only Security Audit Trail
                                </span>
                            </x-slot:left>
                        </x-custom.table.toolbar>

                        <div x-show="showFilters" style="display: none;" x-transition>
                            <x-custom.table.filter-panel :filterFields="$this->filterFields()" title="Filter Security Events" icon="ni-shield-check" />
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="user-table-head text-muted small text-uppercase fw-bold border-bottom">
                                    <tr>
                                        <th>Waktu Event</th>
                                        <th>Tipe Insiden (Action)</th>
                                        <th>Aktor / Pengguna</th>
                                        <th>IP &amp; User Agent</th>
                                        <th>Ringkasan Metadata</th>
                                        <th class="text-end">Severity</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @if (! isset($events) || $events->isEmpty())
                                        <x-custom.table.empty-state
                                            colspan="6"
                                            icon="ni-shield-check"
                                            title="Tidak Ada Security Events Tercatat"
                                            description="Sistem beroperasi normal tanpa peringatan anomali pada kriteria filter saat ini." />
                                    @else
                                        @foreach ($events as $ev)
                                            @php
                                                $evColor = match ($ev->action) {
                                                    'auto_blocked_permanent', 'brute_force_blocked', 'session.terminate_denied' => 'rose',
                                                    'auto_blocked_temporary', 'login_failed', 'session.terminated' => 'amber',
                                                    'manual_ip_block', 'security_setting.updated' => 'purple',
                                                    'manual_unblock', 'account.unlocked', 'login_success' => 'emerald',
                                                    default => 'indigo',
                                                };
                                                $actorLabel = $ev->actor_name ?: ($ev->user?->name ?? 'Guest / System');
                                                $meta = is_array($ev->metadata) ? $ev->metadata : [];
                                                $metaSummary = $meta['reason']
                                                    ?? $meta['description']
                                                    ?? ($meta['email'] ?? ($ev->subject_label ?? '-'));
                                            @endphp
                                            <tr class="user-row-item" wire:key="ev-{{ $ev->id }}">
                                                <td>
                                                    <div class="fw-semibold text-dark small">
                                                        {{ $ev->occurred_at ? $ev->occurred_at->format('d M Y, H:i:s') : '-' }}
                                                    </div>
                                                    <div class="text-muted fs-11px">{{ $ev->occurred_at ? $ev->occurred_at->diffForHumans() : '' }}</div>
                                                </td>
                                                <td>
                                                    <x-custom.badge.live-status
                                                        :color="$evColor"
                                                        theme="light"
                                                        size="xs"
                                                        :pulse="false"
                                                        :label="strtoupper(str_replace(['_', '.'], ' ', (string) $ev->action))" />
                                                </td>
                                                <td>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div class="user-avatar xs bg-primary-dim text-primary fw-bold">
                                                            <span>{{ strtoupper(substr($actorLabel, 0, 2)) }}</span>
                                                        </div>
                                                        <div>
                                                            <div class="fw-semibold text-dark small">{{ $actorLabel }}</div>
                                                            @if ($ev->actor_role)
                                                                <div class="text-muted fs-11px">{{ $ev->actor_role }}</div>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge sec-center-chip font-monospace fs-11px">{{ $ev->ip_address ?? '-' }}</span>
                                                    <div class="text-muted fs-11px text-truncate mt-0.5" style="max-width: 240px;" title="{{ $ev->user_agent }}">
                                                        {{ $ev->user_agent ?? '-' }}
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="small text-muted d-inline-block text-truncate" style="max-width: 220px;" title="{{ is_string($metaSummary) ? $metaSummary : json_encode($metaSummary) }}">
                                                        {{ is_string($metaSummary) ? $metaSummary : json_encode($metaSummary) }}
                                                    </span>
                                                </td>
                                                <td class="text-end">
                                                    @php
                                                        $sevColor = match ($ev->severity) {
                                                            'critical' => 'rose',
                                                            'warning' => 'amber',
                                                            default => 'cyan',
                                                        };
                                                    @endphp
                                                    <x-custom.badge.live-status
                                                        :color="$sevColor"
                                                        theme="light"
                                                        size="xs"
                                                        :pulse="$ev->severity === 'critical'"
                                                        :label="ucfirst((string) ($ev->severity ?? 'info'))" />
                                                </td>
                                            </tr>
                                        @endforeach
                                    @endif
                                </tbody>
                            </table>
                        </div>

                        @if (isset($events) && $events->count() > 0)
                            <x-custom.table.pagination :paginator="$events" pageName="eventsPage" />
                        @endif
                    </x-custom.table.card>
                @endif

                <!-- TAB 3: ACTIVE USER SESSIONS -->
                @if ($activeTab === 'sessions')
                    <x-custom.table.card wire:key="tab-sessions-block" :ready="true">
                        <x-custom.table.toolbar
                            searchModel="textSearch"
                            searchPlaceholder="Cari nama user, email, IP Address, atau User Agent..."
                            :showFilter="false"
                            :perPage="$perPage"
                            :showOptions="$show"
                            :order="$order">
                            <x-slot:left>
                                <div class="d-flex align-items-center gap-2 flex-wrap" x-data="userBulkSelect('selectBulkActionSessions')">
                                    <div class="bulk-select-wrap" style="min-width: 220px;" wire:ignore>
                                        <select id="selectBulkActionSessions"
                                            class="form-select js-select2"
                                            data-search="off"
                                            data-placeholder="Pilih Aksi Massal..."
                                            wire:model="bulkAction"
                                            data-csp-selectbox-id="selectBulkActionSessions" data-csp-selectbox-model="bulkAction" data-csp-selectbox-defer="false">
                                            <option value="">Pilih Aksi Massal...</option>
                                            <option value="delete">Terminate Sesi Terpilih</option>
                                        </select>
                                    </div>

                                    <button type="button"
                                        class="btn btn-sm btn-primary rounded-3"
                                        @click.prevent="$confirmBulkAction($wire, 'Yakin ingin memutus paksa sesi yang dipilih?')"
                                        wire:loading.attr="disabled"
                                        wire:target="bulkButton"
                                        :disabled="!bulkActionVal || {{ (! $this->hasBulkSelection()) ? 'true' : 'false' }}"
                                        :class="{ 'disabled': !bulkActionVal || {{ (! $this->hasBulkSelection()) ? 'true' : 'false' }} }">
                                        <span wire:loading.remove wire:target="bulkButton">Terapkan</span>
                                        <span wire:loading wire:target="bulkButton" style="display: none;">
                                            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Memproses...
                                        </span>
                                    </button>
                                </div>
                            </x-slot:left>
                        </x-custom.table.toolbar>

                        <x-custom.table.selection-banner
                            :selected="$selected"
                            :select-all-matching="$selectAllMatching"
                            :excluded-ids="$excludedIds"
                            :total="isset($active_sessions) ? $active_sessions->total() : 0"
                            label="sesi aktif" />

                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="user-table-head text-muted small text-uppercase fw-bold border-bottom">
                                    <tr>
                                        <th style="width: 40px;" class="text-center">
                                            <div class="custom-control custom-control-sm custom-checkbox notext">
                                                <input type="checkbox" class="custom-control-input" id="uid-sess-all" wire:model.live="selectAll">
                                                <label class="custom-control-label" for="uid-sess-all"></label>
                                            </div>
                                        </th>
                                        <th>Pengguna</th>
                                        <th>Perangkat &amp; Browser</th>
                                        <th>IP Address</th>
                                        <th>Aktivitas Terakhir</th>
                                        <th class="text-end" style="width: 130px;">Tindakan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @if (! isset($active_sessions) || $active_sessions->isEmpty())
                                        <x-custom.table.empty-state
                                            colspan="6"
                                            icon="ni-users"
                                            title="Tidak Ada Sesi Aktif"
                                            description="Belum ada sesi pengguna aktif yang cocok dengan pencarian." />
                                    @else
                                        @php
                                            $deviceService = app(\App\Services\System\DeviceService::class);
                                            $currentSessionId = session()->getId();
                                        @endphp
                                        @foreach ($active_sessions as $sess)
                                            @php
                                                $parsed = $deviceService->parseUserAgent($sess->user_agent);
                                                $isCurrent = ($sess->id === $currentSessionId);
                                            @endphp
                                            <tr class="user-row-item {{ in_array((string) $sess->id, $selected, true) ? 'is-selected' : '' }}" wire:key="sess-{{ $sess->id }}">
                                                <td class="text-center">
                                                    <div class="custom-control custom-control-sm custom-checkbox notext">
                                                        <input type="checkbox" class="custom-control-input" value="{{ $sess->id }}" id="uid-sess-{{ $sess->id }}" wire:model.live="selected">
                                                        <label class="custom-control-label" for="uid-sess-{{ $sess->id }}"></label>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div class="user-avatar xs bg-primary-dim text-primary fw-bold">
                                                            <span>{{ strtoupper(substr($sess->user->name ?? 'U', 0, 2)) }}</span>
                                                        </div>
                                                        <div>
                                                            <div class="fw-bold text-dark small">
                                                                {{ $sess->user->name ?? 'Unknown User' }}
                                                                @if ($isCurrent)
                                                                    <x-custom.badge.live-status status="active" size="xs" label="Perangkat Anda" />
                                                                @endif
                                                            </div>
                                                            <div class="text-muted fs-11px">
                                                                {{ $sess->user->email ?? '-' }}
                                                                @if ($sess->user?->role_name)
                                                                    &bull; <span class="fw-semibold">{{ $sess->user->role_name }}</span>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <em class="icon ni {{ $parsed['icon'] }} fs-18px text-info"></em>
                                                        <div>
                                                            <div class="fw-semibold text-dark small">{{ $parsed['platform'] }}</div>
                                                            <div class="text-muted fs-11px">{{ $parsed['browser'] }} &bull; {{ $parsed['device'] }}</div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge sec-center-chip font-monospace fs-11px">{{ $sess->ip_address ?? '-' }}</span>
                                                </td>
                                                <td class="text-muted small" title="{{ date('Y-m-d H:i:s', (int) $sess->last_activity) }}">
                                                    <em class="icon ni ni-clock me-1"></em>{{ \Carbon\Carbon::createFromTimestamp((int) $sess->last_activity)->diffForHumans() }}
                                                </td>
                                                <td class="text-end">
                                                    @if ($isCurrent)
                                                        <x-custom.badge.live-status status="active" size="xs" label="Sesi Saat Ini" />
                                                    @else
                                                        <button type="button"
                                                            class="btn btn-xs btn-outline-danger rounded-pill px-2.5 fw-semibold"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-title="Keluarkan (logout) paksa sesi login pada perangkat ini sekarang juga"
                                                            wire:click.prevent="confirmTerminateSession({{ (int) $sess->user_id }}, '{{ $sess->id }}')"
                                                            wire:loading.attr="disabled"
                                                            wire:target="confirmTerminateSession({{ (int) $sess->user_id }}, '{{ $sess->id }}')">
                                                            <span wire:loading.remove wire:target="confirmTerminateSession({{ (int) $sess->user_id }}, '{{ $sess->id }}')">
                                                                <em class="icon ni ni-cross me-1"></em>Terminate
                                                            </span>
                                                            <span wire:loading wire:target="confirmTerminateSession({{ (int) $sess->user_id }}, '{{ $sess->id }}')" style="display: none;">
                                                                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                                            </span>
                                                        </button>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    @endif
                                </tbody>
                            </table>
                        </div>

                        @if (isset($active_sessions) && $active_sessions->count() > 0)
                            <x-custom.table.pagination :paginator="$active_sessions" pageName="sessionsPage" />
                        @endif
                    </x-custom.table.card>
                @endif

                <!-- TAB 4: LOCKED ACCOUNTS -->
                @if (in_array($activeTab, ['locked_accounts', 'accounts'], true))
                    <x-custom.table.card wire:key="tab-locked-accounts-block" :ready="true">
                        <x-custom.table.toolbar
                            searchModel="textSearch"
                            searchPlaceholder="Cari nama, email, atau username akun terkunci..."
                            :showFilter="false"
                            :perPage="$perPage"
                            :showOptions="$show"
                            :order="$order">
                            <x-slot:left>
                                <span class="badge badge-soft-amber rounded-pill px-2.5 py-1 fw-semibold">
                                    Akun Terkunci Akibat Brute-Force / Lockout Policy
                                </span>
                            </x-slot:left>
                        </x-custom.table.toolbar>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="user-table-head text-muted small text-uppercase fw-bold border-bottom">
                                    <tr>
                                        <th>Pengguna / Akun</th>
                                        <th>Role</th>
                                        <th>Terkunci Hingga</th>
                                        <th>IP Login Terakhir</th>
                                        <th class="text-end" style="width: 160px;">Tindakan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @if (! isset($locked_accounts) || $locked_accounts->isEmpty())
                                        <x-custom.table.empty-state
                                            colspan="5"
                                            icon="ni-unlock"
                                            title="Tidak Ada Akun Terkunci"
                                            description="Seluruh akun pengguna aktif dalam kondisi normal dan tidak sedang terkunci." />
                                    @else
                                        @foreach ($locked_accounts as $acc)
                                            <tr class="user-row-item" wire:key="locked-acc-{{ $acc->id }}">
                                                <td>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div class="user-avatar xs bg-warning-dim text-warning fw-bold">
                                                            <span>{{ strtoupper(substr($acc->name ?? ($acc->email ?? 'U'), 0, 2)) }}</span>
                                                        </div>
                                                        <div>
                                                            <div class="fw-bold text-dark small">{{ $acc->name }}</div>
                                                            <div class="text-muted fs-11px">{{ $acc->email }} &bull; {{ $acc->username }}</div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge sec-center-chip fs-11px">{{ $acc->role_name }}</span>
                                                </td>
                                                <td>
                                                    <div class="fw-semibold text-danger small">
                                                        {{ $acc->locked_until ? $acc->locked_until->format('d M Y, H:i:s') : '-' }}
                                                    </div>
                                                    <div class="text-muted fs-11px">{{ $acc->locked_until ? $acc->locked_until->diffForHumans() : '' }}</div>
                                                </td>
                                                <td>
                                                    <span class="badge sec-center-chip font-monospace fs-11px">{{ $acc->last_login_ip ?? '-' }}</span>
                                                </td>
                                                <td class="text-end">
                                                    <button type="button"
                                                        class="btn btn-xs btn-outline-success rounded-pill px-2.5 fw-semibold"
                                                        data-bs-toggle="tooltip"
                                                        data-bs-title="Pulihkan akses akun ini agar pengguna dapat langsung login kembali"
                                                        wire:click.prevent="unlockAccount({{ $acc->id }})"
                                                        wire:loading.attr="disabled"
                                                        wire:target="unlockAccount({{ $acc->id }})">
                                                        <span wire:loading.remove wire:target="unlockAccount({{ $acc->id }})">
                                                            <em class="icon ni ni-unlock me-1"></em>Unlock Account
                                                        </span>
                                                        <span wire:loading wire:target="unlockAccount({{ $acc->id }})" style="display: none;">
                                                            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Membuka...
                                                        </span>
                                                    </button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    @endif
                                </tbody>
                            </table>
                        </div>

                        @if (isset($locked_accounts) && $locked_accounts->count() > 0)
                            <x-custom.table.pagination :paginator="$locked_accounts" pageName="lockedPage" />
                        @endif
                    </x-custom.table.card>
                @endif

                <!-- TAB 5: AKTIVITAS LOG LOGIN (SystemAuditLog APPEND-ONLY) -->
                @if ($activeTab === 'login_logs')
                    <div wire:key="tab-login-logs-block">
                        <!-- KPI Cards Deck for Login Activity -->
                        <div class="row g-3 mb-4">
                            <x-custom.cards.metric-card
                                title="Total Rekaman Log"
                                :value="$metrics['login_logs']['total_all'] ?? 0"
                                subtitle="Semua histori login (Append-Only)"
                                theme="primary"
                                icon="ni-signin" />

                            <x-custom.cards.metric-card
                                title="Sukses Hari Ini"
                                :value="$metrics['login_logs']['today_success'] ?? 0"
                                subtitle="Autentikasi Valid"
                                theme="success"
                                icon="ni-shield-check" />

                            <x-custom.cards.metric-card
                                title="Gagal Hari Ini"
                                :value="$metrics['login_logs']['today_failed'] ?? 0"
                                subtitle="Kredensial Mismatch"
                                theme="danger"
                                icon="ni-alert-circle" />

                            <x-custom.cards.metric-card
                                title="Diblokir / WAF"
                                :value="$metrics['login_logs']['today_blocked'] ?? 0"
                                subtitle="Brute-force / Auto-blocked"
                                theme="warning"
                                icon="ni-na" />
                        </div>

                        <x-custom.table.card :ready="true">
                            <x-custom.table.toolbar
                                searchModel="textSearch"
                                searchPlaceholder="Cari email, IP address, browser, OS, atau aktor..."
                                :showFilter="false"
                                :perPage="$perPage"
                                :showOptions="$show"
                                :order="$order">
                                <x-slot:left>
                                    <span class="badge badge-soft-purple rounded-pill px-2.5 py-1 fw-semibold">
                                        <em class="icon ni ni-lock me-1"></em>Append-Only Auth Ledger
                                    </span>
                                </x-slot:left>
                                <x-slot:right>
                                    <div class="me-1" style="min-width: 175px;">
                                        <x-custom.forms.select2
                                            model="filter_login_status"
                                            label="Status Autentikasi"
                                            placeholder="Semua Status"
                                            :allow-clear="true"
                                            :is-live="true"
                                            :data="[
                                                ['value' => 'success', 'label' => 'Sukses'],
                                                ['value' => 'failed', 'label' => 'Gagal'],
                                                ['value' => 'blocked', 'label' => 'Diblokir'],
                                            ]" />
                                    </div>
                                </x-slot:right>
                            </x-custom.table.toolbar>

                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="user-table-head text-muted small text-uppercase fw-bold border-bottom">
                                        <tr>
                                            <th>Pengguna / Akun</th>
                                            <th>IP Address &amp; Guard</th>
                                            <th>Perangkat &amp; Peramban</th>
                                            <th>Status Autentikasi</th>
                                            <th>Severity</th>
                                            <th>Waktu Kejadian</th>
                                            <th class="text-end" style="width: 90px;">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @if (! isset($login_logs) || $login_logs->isEmpty())
                                            <x-custom.table.empty-state
                                                colspan="7"
                                                icon="ni-inbox"
                                                title="Tidak Ada Rekaman Log Login"
                                                description="Belum ada rekaman aktivitas login yang cocok dengan kriteria filter saat ini." />
                                        @else
                                            @php $deviceService = app(\App\Services\System\DeviceService::class); @endphp
                                            @foreach ($login_logs as $log)
                                                @php
                                                    $meta = is_array($log->metadata) ? $log->metadata : [];
                                                    $parsedFallback = $deviceService->parseUserAgent($log->user_agent);
                                                    $deviceType = strtolower((string) ($meta['device_type'] ?? $parsedFallback['device'] ?? 'desktop'));
                                                    $browserName = (string) ($meta['browser'] ?? $parsedFallback['browser'] ?? 'Browser');
                                                    $osName = (string) ($meta['os'] ?? $parsedFallback['platform'] ?? 'OS');
                                                    $displayEmail = (string) ($meta['email'] ?? $log->user?->email ?? $log->subject_label ?? '-');
                                                    $displayActor = (string) ($log->actor_name ?? $log->user?->name ?? 'Tamu / Akun Luar');
                                                    $failureReason = $meta['failure_reason'] ?? null;
                                                    $guardName = $meta['guard'] ?? 'web';
                                                @endphp
                                                <tr class="user-row-item" wire:key="login-log-{{ $log->id }}">
                                                    <td>
                                                        <div class="d-flex align-items-center gap-2">
                                                            <div class="user-avatar xs {{ $log->action === 'login_success' ? 'bg-primary-dim text-primary' : ($log->action === 'brute_force_blocked' ? 'bg-warning-dim text-warning' : 'bg-danger-dim text-danger') }} fw-bold">
                                                                <span>{{ strtoupper(substr($displayActor !== 'Tamu / Akun Luar' ? $displayActor : $displayEmail, 0, 2)) }}</span>
                                                            </div>
                                                            <div>
                                                                <div class="fw-bold text-dark small">{{ $displayActor }}</div>
                                                                <div class="text-muted fs-11px">{{ $displayEmail }}</div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <span class="badge sec-center-chip font-monospace fs-11px">{{ $log->ip_address ?? '-' }}</span>
                                                        <div class="text-muted fs-11px mt-0.5">Guard: {{ $guardName }}</div>
                                                    </td>
                                                    <td>
                                                        <div class="d-flex align-items-center gap-1.5">
                                                            @if ($deviceType === 'mobile')
                                                                <em class="icon ni ni-mobile text-primary fs-14px"></em>
                                                            @elseif ($deviceType === 'tablet')
                                                                <em class="icon ni ni-tablet text-info fs-14px"></em>
                                                            @elseif ($deviceType === 'bot')
                                                                <em class="icon ni ni-cpu text-danger fs-14px"></em>
                                                            @else
                                                                <em class="icon ni ni-monitor text-secondary fs-14px"></em>
                                                            @endif
                                                            <span class="small fw-semibold text-dark">{{ $browserName }}</span>
                                                        </div>
                                                        <div class="text-muted fs-11px">{{ $osName }} &bull; {{ ucfirst($deviceType) }}</div>
                                                    </td>
                                                    <td>
                                                        @if ($log->action === 'login_success')
                                                            <x-custom.badge.live-status color="emerald" theme="light" size="xs" :pulse="false" label="Berhasil" />
                                                        @elseif ($log->action === 'brute_force_blocked')
                                                            <x-custom.badge.live-status color="amber" theme="light" size="xs" :pulse="false" label="Diblokir (Brute-Force)" />
                                                        @else
                                                            <x-custom.badge.live-status color="rose" theme="light" size="xs" :pulse="false" label="Gagal" />
                                                        @endif
                                                        @if ($failureReason)
                                                            <div class="text-muted fs-10px mt-0.5 text-truncate" style="max-width: 170px;" title="{{ $failureReason }}">
                                                                {{ $failureReason }}
                                                            </div>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <x-custom.badge.live-status
                                                            :color="$log->severity === 'critical' ? 'rose' : ($log->severity === 'warning' ? 'amber' : 'cyan')"
                                                            theme="light"
                                                            size="xs"
                                                            :pulse="false"
                                                            :label="ucfirst((string) ($log->severity ?? 'info'))" />
                                                    </td>
                                                    <td>
                                                        <div class="small fw-semibold text-dark">
                                                            {{ $log->occurred_at ? $log->occurred_at->diffForHumans() : '-' }}
                                                        </div>
                                                        <div class="text-muted fs-11px">
                                                            {{ $log->occurred_at ? $log->occurred_at->format('d M Y, H:i:s') : '-' }}
                                                        </div>
                                                    </td>
                                                    <td class="text-end">
                                                        <div class="dropdown">
                                                            <a href="#" class="dropdown-toggle btn btn-xs btn-icon btn-trigger rounded-circle"
                                                                data-bs-toggle="dropdown"
                                                                title="Opsi tindakan keamanan"
                                                                aria-label="Aksi Log">
                                                                <em class="icon ni ni-more-v"></em>
                                                            </a>
                                                            <div class="dropdown-menu dropdown-menu-end shadow-sm">
                                                                <ul class="link-list-opt no-bdr">
                                                                    @if (! empty($log->ip_address))
                                                                        <li>
                                                                            <a href="#" wire:click.prevent="submitManualBlockWithIp('{{ $log->ip_address }}', 'Mencurigakan dari riwayat login')">
                                                                                <em class="icon ni ni-shield-alert text-danger"></em>
                                                                                <span>Blokir IP Ini</span>
                                                                            </a>
                                                                        </li>
                                                                    @endif
                                                                    @if ($log->actor_id)
                                                                        <li>
                                                                            <a href="{{ route('admin.users.show', $log->actor_id) }}">
                                                                                <em class="icon ni ni-user text-primary"></em>
                                                                                <span>Lihat Profil User</span>
                                                                            </a>
                                                                        </li>
                                                                    @endif
                                                                </ul>
                                                            </div>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        @endif
                                    </tbody>
                                </table>
                            </div>

                            @if (isset($login_logs) && $login_logs->count() > 0)
                                <x-custom.table.pagination :paginator="$login_logs" pageName="loginLogsPage" />
                            @endif
                        </x-custom.table.card>
                    </div>
                @endif

                <!-- TAB 6: WAF & ANTI-DDOS RULES ENGINE OVERVIEW -->
                @if ($activeTab === 'rules')
                    <div wire:key="tab-rules-block" class="card user-mgmt-card shadow-sm border-0">
                        <div class="card-inner-group">
                            <!-- Top Banner / Engine Status -->
                            <div class="card-inner border-bottom">
                                <div class="nk-block-between-md g-3 align-items-center">
                                    <div class="nk-block-head-content">
                                        <div class="d-flex align-items-center gap-3 mb-1 flex-wrap">
                                            <div class="user-avatar user-avatar-sm bg-primary-dim text-primary rounded-circle flex-shrink-0">
                                                <em class="icon ni ni-shield-check fs-5"></em>
                                            </div>
                                            <h5 class="nk-block-title title mb-0 text-dark d-inline-flex align-items-center gap-1.5">
                                                <span>WAF &amp; Anti-DDoS Rules Engine</span>
                                                <x-custom.tooltip-hint text="WAF (Web Application Firewall) & Anti-DDoS adalah tameng otomatis aplikasi yang menyaring serangan peretasan (seperti SQL Injection/XSS) dan menahan banjir trafik jahat sebelum membebani server." />
                                            </h5>
                                            <x-custom.badge.live-status
                                                :color="config('security.enabled', true) ? 'emerald' : 'rose'"
                                                theme="light"
                                                size="xs"
                                                :label="config('security.enabled', true) ? 'Engine Active' : 'Engine Disabled'" />
                                        </div>
                                        <p class="text-muted small mb-0">
                                            Arsitektur proteksi berlapis (Multi-tier Rate Limiting, Strike Accumulator, Heuristic Pattern Inspection, dan Decoy Trap).
                                        </p>
                                    </div>
                                    <div class="nk-block-head-content">
                                        <div class="d-flex flex-wrap gap-2">
                                            <x-custom.badge.live-status color="cyan" theme="light" size="xs" :pulse="false" :label="'Admin Bypass: ' . (config('security.exempt_authenticated', true) ? 'Aktif' : 'Non-Aktif')" />
                                            <x-custom.badge.live-status color="indigo" theme="light" size="xs" :pulse="false" label="Livewire Safe Filter: Aktif" />
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 4 Core Defense Rules -->
                            <div class="card-inner border-bottom">
                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-3">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="user-avatar user-avatar-sm bg-danger-dim text-danger rounded-circle flex-shrink-0">
                                            <em class="icon ni ni-shield-star fs-5"></em>
                                        </div>
                                        <div>
                                            <h6 class="title mb-0 fs-6 text-dark">Aturan Pertahanan Aktif (Core Defense Rules)</h6>
                                            <span class="fs-12px text-muted">Logika mitigasi ancaman otomatis yang dieksekusi real-time oleh WAF middleware</span>
                                        </div>
                                    </div>
                                    <x-custom.badge.live-status color="rose" theme="light" size="xs" :pulse="false" label="4 Aturan Aktif" />
                                </div>

                                <div class="row g-3 align-items-stretch">
                                    <!-- Rule 1 -->
                                    <div class="col-lg-6 d-flex">
                                        <div class="card sec-center-rule-card is-warning shadow-none w-100 d-flex flex-column">
                                            <div class="card-inner d-flex flex-column gap-3 p-3 p-sm-4 w-100 flex-grow-1">
                                                <div class="d-flex flex-wrap align-items-start justify-content-between gap-2">
                                                    <div>
                                                        <span class="badge badge-soft-amber fs-11px mb-1">RULE 01 • Strike 1 &amp; 2</span>
                                                        <h6 class="title fs-6 mb-0 text-dark">Auto-Ban {{ config('security.temporary_block_minutes', 10) }} Menit (Strike Warning)</h6>
                                                    </div>
                                                    <x-custom.badge.live-status color="emerald" theme="light" size="xs" :pulse="false" label="AKTIF" />
                                                </div>
                                                <p class="text-muted small mb-0 flex-grow-1">
                                                    Visitor/bot yang mengakses URL 404 melebihi <strong>{{ config('security.rate_limit_hits', 10) }}x</strong> dalam {{ config('security.rate_limit_window', 60) }} detik dibekukan sementara ke halaman countdown <code>/blocked</code>.
                                                </p>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Rule 2 -->
                                    <div class="col-lg-6 d-flex">
                                        <div class="card sec-center-rule-card is-danger shadow-none w-100 d-flex flex-column">
                                            <div class="card-inner d-flex flex-column gap-3 p-3 p-sm-4 w-100 flex-grow-1">
                                                <div class="d-flex flex-wrap align-items-start justify-content-between gap-2">
                                                    <div>
                                                        <span class="badge badge-soft-rose fs-11px mb-1">RULE 02 • Strike {{ config('security.max_strikes', 3) }}</span>
                                                        <h6 class="title fs-6 mb-0 text-dark">Eskalasi Otomatis ke Blokir Permanen</h6>
                                                    </div>
                                                    <x-custom.badge.live-status color="rose" theme="light" size="xs" :pulse="false" label="CRITICAL" />
                                                </div>
                                                <p class="text-muted small mb-0 flex-grow-1">
                                                    IP yang berulang kali melanggar hingga mencapai <strong>{{ config('security.max_strikes', 3) }} strikes</strong> otomatis dinaikkan menjadi <strong>Blokir Permanen</strong>.
                                                </p>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Rule 3 -->
                                    <div class="col-lg-6 d-flex">
                                        <div class="card sec-center-rule-card is-info shadow-none w-100 d-flex flex-column">
                                            <div class="card-inner d-flex flex-column gap-3 p-3 p-sm-4 w-100 flex-grow-1">
                                                <div class="d-flex flex-wrap align-items-start justify-content-between gap-2">
                                                    <div>
                                                        <span class="badge badge-soft-cyan fs-11px mb-1">RULE 03 • Zero Tolerance</span>
                                                        <h6 class="title fs-6 mb-0 text-dark">Perangkap Honeypot Traps &amp; File Terlarang</h6>
                                                    </div>
                                                    <x-custom.badge.live-status color="cyan" theme="light" size="xs" :pulse="false" label="INSTANT BAN" />
                                                </div>
                                                <p class="text-muted small mb-0 flex-grow-1">
                                                    Akses langsung ke jalur sensitif seperti <code>/.env</code>, <code>/.git</code>, <code>/wp-login.php</code>, atau <code>/phpmyadmin</code> langsung dijatuhi strike instan.
                                                </p>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Rule 4 -->
                                    <div class="col-lg-6 d-flex">
                                        <div class="card sec-center-rule-card is-primary shadow-none w-100 d-flex flex-column">
                                            <div class="card-inner d-flex flex-column gap-3 p-3 p-sm-4 w-100 flex-grow-1">
                                                <div class="d-flex flex-wrap align-items-start justify-content-between gap-2">
                                                    <div>
                                                        <span class="badge badge-soft-indigo fs-11px mb-1">RULE 04 • Payload Guard</span>
                                                        <h6 class="title fs-6 mb-0 text-dark">Heuristic Payload Filter (SQLi / XSS / LFI)</h6>
                                                    </div>
                                                    <x-custom.badge.live-status color="indigo" theme="light" size="xs" :pulse="false" label="WAF FILTER" />
                                                </div>
                                                <p class="text-muted small mb-0 flex-grow-1">
                                                    Inspeksi query string dan payload terhadap pola eksploitasi SQL Injection, Cross-Site Scripting, serta Path Traversal.
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Matriks Parameter Keamanan Runtime -->
                            <div class="card-inner">
                                <h6 class="title mb-3 fs-6 text-dark">Matriks Parameter Keamanan Runtime</h6>
                                <div class="row g-3">
                                    <div class="col-lg-4">
                                        <div class="card sec-center-rule-card is-warning shadow-none h-100">
                                            <div class="card-inner p-3">
                                                <div class="small fw-bold text-dark">Durasi Blokir Sementara</div>
                                                <div class="font-monospace text-warning fs-12px mb-1">SECURITY_TEMPORARY_BLOCK_MINUTES</div>
                                                <span class="badge badge-soft-amber">{{ config('security.temporary_block_minutes', 10) }} Menit</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-lg-4">
                                        <div class="card sec-center-rule-card is-danger shadow-none h-100">
                                            <div class="card-inner p-3">
                                                <div class="small fw-bold text-dark">Batas Strike Permanen</div>
                                                <div class="font-monospace text-danger fs-12px mb-1">SECURITY_MAX_STRIKES</div>
                                                <span class="badge badge-soft-rose">{{ config('security.max_strikes', 3) }} Strikes</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-lg-4">
                                        <div class="card sec-center-rule-card is-success shadow-none h-100">
                                            <div class="card-inner p-3">
                                                <div class="small fw-bold text-dark">IP Whitelist Terpercaya</div>
                                                <div class="font-monospace text-success fs-12px mb-1">SECURITY_WHITELIST_IPS</div>
                                                <div class="d-flex flex-wrap gap-1 mt-1">
                                                    @foreach ((config('security.whitelist', ['127.0.0.1', '::1']) ?: ['127.0.0.1', '::1']) as $wlIp)
                                                        <span class="badge sec-center-chip font-monospace fs-11px">{{ $wlIp }}</span>
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            @endif
        </div>
    </div>

    <!-- Modal Tambah Manual Blacklist (Client-side trigger + Select2 with Search + Teleported) -->
    @teleport('body')
        <div class="modal fade" id="modalManualBlacklist" tabindex="-1" aria-labelledby="modalManualBlacklistLabel" aria-hidden="true" wire:ignore.self>
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header bg-danger text-white py-3">
                        <h6 class="modal-title text-white d-flex align-items-center" id="modalManualBlacklistLabel">
                            <em class="icon ni ni-shield-alert me-2 fs-5"></em>
                            <span>Tambah Manual IP Blacklist</span>
                        </h6>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form wire:submit.prevent="submitManualBlock">
                        <div class="modal-body">
                            <div class="form-group mb-3">
                                <label class="form-label text-dark fw-bold">Alamat IP Target <span class="text-danger">*</span></label>
                                <input type="text" class="form-control font-monospace @error('manualIp') is-invalid @enderror"
                                    wire:model="manualIp" placeholder="Contoh: 192.168.1.100 atau 103.169.32.48">
                                @error('manualIp') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="form-group mb-3">
                                <label class="form-label text-dark fw-bold">Durasi Pemblokiran <span class="text-danger">*</span></label>
                                <div wire:ignore wire:key="manual-duration-select-wrap"
                                    x-data="select2Field({ model: 'manualDuration', label: 'Durasi Pemblokiran', placeholder: 'Pilih Durasi...', allowClear: false, isLive: false })">
                                    <select x-ref="select" class="form-select @error('manualDuration') is-invalid @enderror" data-search="on">
                                        <option value="10_min">{{ config('security.temporary_block_minutes', 10) }} Menit (Temporary Strike)</option>
                                        <option value="1_hour">1 Jam</option>
                                        <option value="24_hour">24 Jam (1 Hari)</option>
                                        <option value="permanent">Permanen (Permanent Ban)</option>
                                    </select>
                                </div>
                                @error('manualDuration') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>

                            <div class="form-group mb-2">
                                <label class="form-label text-dark fw-bold">Alasan Pemblokiran <span class="text-danger">*</span></label>
                                <textarea class="form-control @error('manualReason') is-invalid @enderror" rows="3"
                                    wire:model="manualReason" placeholder="Jelaskan alasan blokir (contoh: Terdeteksi percobaan brute force / scanning)..."></textarea>
                                @error('manualReason') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="modal-footer sec-center-modal-footer py-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit"
                                class="btn btn-sm btn-danger d-inline-flex align-items-center gap-1"
                                wire:loading.attr="disabled"
                                wire:target="submitManualBlock">
                                <span wire:loading.remove wire:target="submitManualBlock">
                                    <em class="icon ni ni-shield-alert me-1"></em>Terapkan Blokir
                                </span>
                                <span wire:loading wire:target="submitManualBlock" style="display: none;">
                                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Memblokir...
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endteleport

    <x-custom.job-progress-overlay />
</div>
