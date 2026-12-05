@props([
    'currentVersionNumber' => null,
])

<div class="card fbs-card border-0 shadow-sm">
    <div class="p-0 card-inner table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="user-table-head table-light text-muted small text-uppercase">
                <tr>
                    <th>
                        <span class="d-inline-flex align-items-center gap-1">
                            <span>Versi</span>
                            <x-custom.tooltip-hint text="Setiap kali dipublikasikan, sistem membekukan salinan skema (Snapshot) agar data pengajuan lama tetap akurat selamanya." />
                        </span>
                    </th>
                    <th>Tanggal Publikasi</th>
                    <th>Dipublikasikan Oleh</th>
                    <th>Jumlah Bagian</th>
                    <th class="text-end pe-4">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($this->versions as $version)
                    <tr class="user-row-item" wire:key="fbs-ver-{{ $version->id }}">
                        <td>
                            <span class="badge fbs-chip-primary rounded-pill px-2.5 py-1 fw-bold">v{{ $version->version_number }}</span>
                            @if ($currentVersionNumber === $version->version_number)
                                <x-custom.badge.live-status status="active" label="Aktif" class="ms-1" />
                            @endif
                        </td>
                        <td>{{ $version->published_at?->format('d M Y H:i') ?? '-' }}</td>
                        <td>{{ $version->publisher?->name ?? 'Sistem' }}</td>
                        <td>{{ count($version->schema_snapshot['sections'] ?? []) }} Bagian</td>
                        <td class="text-end pe-4">
                            <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-3"
                                wire:click="inspectVersion({{ $version->id }})"
                                wire:loading.attr="disabled"
                                wire:target="inspectVersion({{ $version->id }})"
                                data-bs-toggle="tooltip"
                                data-bs-title="Lihat salinan utuh struktur skema JSON pada versi ini">
                                <span wire:loading.remove wire:target="inspectVersion({{ $version->id }})"><em class="icon ni ni-code me-1"></em>Lihat Snapshot JSON</span>
                                <span wire:loading wire:target="inspectVersion({{ $version->id }})" style="display: none;"><span class="spinner-border spinner-border-sm me-1"></span>Memuat...</span>
                            </button>
                        </td>
                    </tr>
                @empty
                    <x-custom.table.empty-state
                        colspan="5"
                        icon="ni-history"
                        title="Belum ada versi dipublikasikan"
                        description="Klik 'Publikasikan' untuk membekukan snapshot skema immutable pertama." />
                @endforelse
            </tbody>
        </table>
    </div>
</div>
