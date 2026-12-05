<div>
    @if ($isOpen)
        @php
            $wizardSteps = [
                ['key' => 1, 'number' => 1, 'label' => 'Unggah Berkas', 'short' => 'Unggah'],
                ['key' => 2, 'number' => 2, 'label' => 'Sheet & Header', 'short' => 'Struktur'],
                ['key' => 3, 'number' => 3, 'label' => 'Pemetaan Kolom', 'short' => 'Mapping'],
                ['key' => 4, 'number' => 4, 'label' => 'Rekonsiliasi Lookup', 'short' => 'Lookup'],
                ['key' => 5, 'number' => 5, 'label' => 'Pratinjau & Validasi', 'short' => 'Pratinjau'],
                ['key' => 6, 'number' => 6, 'label' => 'Strategi Impor', 'short' => 'Strategi'],
                ['key' => 7, 'number' => 7, 'label' => 'Eksekusi Latar', 'short' => 'Eksekusi'],
                ['key' => 8, 'number' => 8, 'label' => 'Laporan & Audit', 'short' => 'Selesai', 'is_final' => true],
            ];
            if (! ($adapterMeta['uses_lookup'] ?? false)) {
                $wizardSteps = array_values(array_filter($wizardSteps, static fn (array $s): bool => $s['key'] !== 4));
                foreach ($wizardSteps as $i => &$st) {
                    $st['number'] = $i + 1;
                }
                unset($st);
            }
        @endphp

        <x-custom.import.wizard-shell
            :title="'Import ' . ($adapterMeta['label'] ?? 'Data')"
            :subtitle="$adapterMeta['description'] ?? 'Impor data spreadsheet dengan deteksi struktur, pemetaan cerdas, validasi staging, dan eksekusi latar belakang.'"
            badge="Universal Import Engine"
            badge-color="indigo"
            :icon="$adapterMeta['icon'] ?? 'ni-file-xls'"
            accent="indigo"
            :steps="$wizardSteps"
            :current-step="$currentStep"
            :max-step-reached="$maxStepReached"
            :allow-step-back="$currentStep > 1 && $currentStep < 7"
            step-click-method="goToStep"
            close-action="closeWizard"
            loading-target="processUploadedFiles,updatedUploadedFiles,confirmStructureAndProceed,validateAndBuildStaging,proceedFromLookupToPreview,proceedToStrategyStep,startExecution,recheckValidation,runDryRunSimulation"
            loading-title="Memproses Pipeline Universal Import..."
            loading-description="Sistem sedang menganalisis struktur berkas, memetakan kolom secara cerdas, dan memvalidasi data staging."
            loading-icon="ni-cpu"
        >
            <x-slot:headerActions>
                <button type="button"
                    wire:click="downloadDynamicTemplate"
                    wire:loading.attr="disabled"
                    wire:target="downloadDynamicTemplate"
                    class="btn btn-sm btn-outline-primary rounded-pill px-3 d-inline-flex align-items-center gap-1">
                    <span wire:loading.remove wire:target="downloadDynamicTemplate">
                        <em class="icon ni ni-download me-1"></em><span class="d-none d-md-inline">Contoh Format (.xlsx)</span><span class="d-md-none">Template</span>
                    </span>
                    <span wire:loading wire:target="downloadDynamicTemplate" style="display: none;">
                        <span class="spinner-border spinner-border-sm me-1"></span>Menyiapkan...
                    </span>
                </button>
                <button type="button"
                    wire:click="$dispatch('open-import-history-modal', { adapter: '{{ $adapter }}' })"
                    class="btn btn-sm btn-outline-secondary rounded-pill px-3 d-inline-flex align-items-center gap-1">
                    <em class="icon ni ni-history"></em>
                    <span class="d-none d-sm-inline">Riwayat</span>
                </button>
            </x-slot:headerActions>

            <div wire:key="iw-step-pane-{{ $adapter }}-s{{ $currentStep }}-j{{ $importJobId ?? 'new' }}">
                @if ($isStagingRunning)
                    <div wire:poll.1500ms="pollStagingProgress" class="iw-surface text-center py-5">
                        <div class="iw-pulse-orb mx-auto mb-3">
                            <em class="icon ni ni-cpu"></em>
                        </div>
                        <h6 class="fw-bold mb-1">Memvalidasi &amp; Mempersiapkan Staging</h6>
                        <p class="text-soft small mb-3">{{ $jobProgress['display_message'] ?? 'Memproses berkas di latar belakang...' }}</p>
                        <div class="iw-shimmer-bar mx-auto" style="max-width: 440px; height: 10px;">
                            <div class="iw-shimmer-fill" style="width: {{ max(8, (int) ($jobProgress['percent'] ?? 8)) }}%"></div>
                        </div>
                    </div>
                @elseif ($currentStep === 1)
                    @include('livewire.extensions.import.partials.step-1-upload')
                @elseif ($currentStep === 2)
                    @include('livewire.extensions.import.partials.step-2-structure')
                @elseif ($currentStep === 3)
                    @include('livewire.extensions.import.partials.step-3-mapping')
                @elseif ($currentStep === 4)
                    @include('livewire.extensions.import.partials.step-4-lookup')
                @elseif ($currentStep === 5)
                    @include('livewire.extensions.import.partials.step-5-preview')
                @elseif ($currentStep === 6)
                    @include('livewire.extensions.import.partials.step-6-strategy')
                @elseif ($currentStep === 7)
                    @include('livewire.extensions.import.partials.step-7-progress')
                @elseif ($currentStep === 8)
                    @include('livewire.extensions.import.partials.step-8-report')
                @endif
            </div>
        </x-custom.import.wizard-shell>

        @include('livewire.extensions.import.partials.edit-row-modal')

        <x-custom.job-progress-overlay />
    @endif

    <livewire:extensions.import.import-history-modal :adapter="$adapter" wire:key="import-history-{{ $adapter }}" />
</div>
