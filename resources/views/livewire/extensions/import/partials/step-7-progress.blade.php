<div class="d-flex flex-column gap-3" wire:poll.1500ms="pollExecutionProgress">
    <div class="import-surface-card text-center py-5">
        <div class="spinner-border text-primary mb-3" role="status"></div>
        <h5 class="fw-bold mb-1">7. Mengeksekusi Impor di Latar Belakang</h5>
        <p class="text-muted small mb-3">
            {{ $jobProgress['display_message'] ?? 'Menyimpan data tervalidasi melalui Scheduler Task Queue...' }}
        </p>

        @php $pct = max(5, min(100, (int) ($jobProgress['percent'] ?? 10))); @endphp
        <div class="progress mx-auto mb-2" style="max-width: 500px; height: 12px;">
            <div class="progress-bar progress-bar-striped progress-bar-animated"
                role="progressbar"
                style="width: {{ $pct }}%"
                aria-valuenow="{{ $pct }}"
                aria-valuemin="0"
                aria-valuemax="100"></div>
        </div>
        <div class="small fw-semibold text-muted">{{ $pct }}% selesai</div>

        <div class="mt-3">
            <button type="button"
                wire:click="cancelJobProgress"
                wire:loading.attr="disabled"
                wire:target="cancelJobProgress"
                class="btn btn-sm btn-outline-danger">
                Batalkan Tugas
            </button>
        </div>
    </div>
</div>
