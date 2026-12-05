<div class="container-fluid">
    <div class="nk-content-inner">
        <div class="nk-content-body">

            @php
                $channelTooltips = [
                    'database' => 'Pemberitahuan yang muncul pada ikon lonceng di pojok atas layar aplikasi.',
                    'in_app' => 'Pemberitahuan yang muncul langsung pada ikon lonceng di dalam aplikasi.',
                    'mail' => 'Pesan pemberitahuan yang dikirimkan ke kotak masuk alamat email terdaftar Anda.',
                    'email' => 'Pesan pemberitahuan yang dikirimkan ke kotak masuk alamat email terdaftar Anda.',
                    'whatsapp' => 'Pesan pemberitahuan cepat yang dikirimkan ke nomor WhatsApp terdaftar Anda.',
                    'broadcast' => 'Notifikasi seketika (pop-up langsung) saat Anda sedang membuka aplikasi.',
                ];
            @endphp

            <x-custom.table.executive-header
                theme="amber"
                statusLabel="Pengaturan Akun"
                title="Preferensi Notifikasi"
                badge="Kontrol Saluran Pribadi"
                icon="ni-bell"
                tooltip="Pilih jalur penerimaan pemberitahuan sesuai kenyamanan Anda, misalnya lewat lonceng aplikasi, email, atau pesan instan."
                description="Atur saluran penerimaan notifikasi opsional Anda. Kategori keamanan kritikal (Security Alert & OTP) selalu aktif secara wajib." />

            <div class="card card-bordered pref-card shadow-sm border-0 mt-3">
                <div class="card-inner">
                    <div class="alert alert-info border-0 rounded-3 mb-4 d-flex align-items-start gap-2 pref-info-alert">
                        <em class="icon ni ni-shield-check fs-4 text-primary mt-0.5"></em>
                        <div class="small">
                            <strong class="d-inline-flex align-items-center gap-1">
                                <span>Perlindungan Keamanan Akun:</span>
                                <x-custom.tooltip-hint text="Penguncian ini memastikan Anda tetap menerima kode rahasia masuk (OTP) dan peringatan segera jika ada orang lain mencoba mengakses akun Anda." />
                            </strong>
                            <div>
                                Kategori <code>security_alert</code> dan <code>otp</code> dikunci wajib aktif di seluruh saluran demi menjaga keamanan autentikasi dan akun Anda.
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="pref-table-head user-table-head table-light text-muted small text-uppercase">
                                <tr>
                                    <th style="min-width: 280px;">
                                        <span class="d-inline-flex align-items-center gap-1">
                                            <span>Kategori Notifikasi</span>
                                            <x-custom.tooltip-hint text="Jenis topik pemberitahuan yang dikirim oleh sistem sesuai aktivitas pada akun Anda." />
                                        </span>
                                    </th>
                                    @foreach ($channels as $channelKey => $channelLabel)
                                        @php
                                            $normChannel = strtolower((string) $channelKey);
                                            $channelTip = $channelTooltips[$normChannel] ?? ("Saluran pengiriman pemberitahuan melalui {$channelLabel}.");
                                        @endphp
                                        <th class="text-center" style="min-width: 140px;">
                                            <span class="d-inline-flex align-items-center justify-content-center gap-1">
                                                <span>{{ $channelLabel }}</span>
                                                <x-custom.tooltip-hint :text="$channelTip" />
                                            </span>
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($matrix as $categoryKey => $item)
                                    @php
                                        $isMandatory = (bool) ($item['mandatory'] ?? false);
                                    @endphp
                                    <tr class="user-row-item" wire:key="pref-row-{{ $categoryKey }}">
                                        <td>
                                            <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                                <span class="fw-bold text-dark">{{ $item['label'] }}</span>
                                                @if ($isMandatory)
                                                    <x-custom.badge.live-status
                                                        status="warning"
                                                        label="Wajib Aktif (Terkunci)"
                                                        :pulse="false"
                                                        icon="ni-lock"
                                                        size="xs"
                                                        data-bs-toggle="tooltip"
                                                        data-bs-placement="top"
                                                        data-bs-title="Demi keamanan akun Anda, pemberitahuan penting ini selalu menyala dan tidak dapat dimatikan" />
                                                @else
                                                    <x-custom.badge.live-status
                                                        status="indigo"
                                                        label="Opsional"
                                                        :pulse="false"
                                                        size="xs"
                                                        data-bs-toggle="tooltip"
                                                        data-bs-placement="top"
                                                        data-bs-title="Anda bebas menyalakan atau mematikan jenis pemberitahuan ini kapan saja" />
                                                @endif
                                            </div>
                                            <p class="small text-muted mb-0">{{ $item['description'] }}</p>
                                            <code class="small text-muted">{{ $categoryKey }}</code>
                                        </td>

                                        @foreach ($channels as $channelKey => $channelLabel)
                                            @php
                                                $enabled = (bool) ($item['channels'][$channelKey] ?? true);
                                                $target = "togglePreference('{$categoryKey}', '{$channelKey}')";
                                            @endphp
                                            <td class="text-center">
                                                @if ($isMandatory)
                                                    <span class="d-inline-flex align-items-center justify-content-center gap-2"
                                                        data-bs-toggle="tooltip"
                                                        data-bs-placement="top"
                                                        data-bs-title="Kategori keamanan penting wajib selalu aktif di saluran {{ $channelLabel }} demi melindungi akun Anda">
                                                        <span class="form-check form-switch m-0">
                                                            <input
                                                                type="checkbox"
                                                                role="switch"
                                                                class="form-check-input"
                                                                id="pref_{{ $categoryKey }}_{{ $channelKey }}"
                                                                checked
                                                                disabled
                                                                aria-label="{{ $item['label'] }} - {{ $channelLabel }}">
                                                        </span>
                                                        <em class="icon ni ni-lock-alt text-warning small"></em>
                                                    </span>
                                                @else
                                                    <div class="d-inline-flex align-items-center justify-content-center gap-2">
                                                        <div class="form-check form-switch m-0">
                                                            <input
                                                                type="checkbox"
                                                                role="switch"
                                                                class="form-check-input cursor-pointer"
                                                                id="pref_{{ $categoryKey }}_{{ $channelKey }}"
                                                                {{ $enabled ? 'checked' : '' }}
                                                                wire:click="{{ $target }}"
                                                                wire:loading.attr="disabled"
                                                                wire:target="{{ $target }}"
                                                                data-bs-toggle="tooltip"
                                                                data-bs-placement="top"
                                                                data-bs-title="{{ $enabled ? 'Klik untuk mematikan pemberitahuan ' . $item['label'] . ' melalui ' . $channelLabel : 'Klik untuk mengaktifkan pemberitahuan ' . $item['label'] . ' melalui ' . $channelLabel }}"
                                                                aria-label="{{ $item['label'] }} - {{ $channelLabel }}">
                                                        </div>
                                                        <span wire:loading wire:target="{{ $target }}" style="display: none;">
                                                            <span class="spinner-border spinner-border-sm text-primary" role="status" aria-hidden="true"></span>
                                                        </span>
                                                    </div>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @empty
                                    <x-custom.table.empty-state
                                        :colspan="count($channels) + 1"
                                        icon="ni-bell"
                                        title="Belum Ada Kategori Notifikasi"
                                        description="Daftar kategori preferensi pemberitahuan belum tersedia untuk akun Anda saat ini." />
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <style>
        .pref-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
        }
        .pref-info-alert {
            background: #eff6ff;
            color: #1e3a8a;
        }
        .dark-mode .pref-card,
        [data-theme="dark"] .pref-card,
        [data-bs-theme="dark"] .pref-card,
        html.dark-mode .pref-card,
        body.dark-mode .pref-card {
            background: #141c26 !important;
            border-color: #203247 !important;
            color: #cbd5e1 !important;
        }
        .dark-mode .pref-card .text-dark,
        [data-theme="dark"] .pref-card .text-dark,
        [data-bs-theme="dark"] .pref-card .text-dark,
        html.dark-mode .pref-card .text-dark,
        body.dark-mode .pref-card .text-dark {
            color: #f1f5f9 !important;
        }
        .dark-mode .pref-table-head,
        [data-theme="dark"] .pref-table-head,
        [data-bs-theme="dark"] .pref-table-head,
        html.dark-mode .pref-table-head,
        body.dark-mode .pref-table-head {
            background: #16202c !important;
            border-color: #203247 !important;
            color: #94a3b8 !important;
        }
        .dark-mode .pref-info-alert,
        [data-theme="dark"] .pref-info-alert,
        [data-bs-theme="dark"] .pref-info-alert,
        html.dark-mode .pref-info-alert,
        body.dark-mode .pref-info-alert {
            background: #192534 !important;
            border: 1px solid #2b3d52 !important;
            color: #cbd5e1 !important;
        }
    </style>
</div>
