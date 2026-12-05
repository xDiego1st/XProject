@props([
    'previewData' => null,
])

<div class="card fbs-card border-0 shadow-sm">
    <div class="card-header fbs-card-header border-bottom py-2.5 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2">
            <em class="icon ni ni-eye text-success fs-5"></em>
            <div>
                <div class="fw-bold text-dark small">Live Preview Interaktif</div>
                <div class="fs-11px text-muted">Uji pengisian, logika kondisional, dan repeater secara langsung sebelum dipublikasikan</div>
            </div>
        </div>

        {{-- Viewport Switcher (Desktop / Tablet / Mobile) --}}
        <div class="btn-group btn-group-sm fbs-viewport-switcher" role="group" aria-label="Simulasi ukuran layar">
            <button type="button" class="btn btn-outline-secondary"
                :class="{ 'active': previewViewport === 'desktop' }"
                @click="previewViewport = 'desktop'"
                title="Tampilan Desktop">
                <em class="icon ni ni-monitor me-1"></em><span class="d-none d-sm-inline">Desktop</span>
            </button>
            <button type="button" class="btn btn-outline-secondary"
                :class="{ 'active': previewViewport === 'tablet' }"
                @click="previewViewport = 'tablet'"
                title="Tampilan Tablet">
                <em class="icon ni ni-tablet me-1"></em><span class="d-none d-sm-inline">Tablet</span>
            </button>
            <button type="button" class="btn btn-outline-secondary"
                :class="{ 'active': previewViewport === 'mobile' }"
                @click="previewViewport = 'mobile'"
                title="Tampilan Mobile">
                <em class="icon ni ni-mobile me-1"></em><span class="d-none d-sm-inline">Mobile</span>
            </button>
        </div>
    </div>

    <div class="card-inner p-3 p-md-4 fbs-preview-stage">
        @if (empty($previewData['fields']))
            <div class="text-center text-muted py-5">
                <em class="icon ni ni-layout-alt fs-1 opacity-50 d-block mb-2"></em>
                <div class="fw-semibold text-dark mb-1">Belum ada pertanyaan untuk ditampilkan</div>
                <p class="small mb-0">Kembali ke tab <strong>Studio Builder</strong> dan tambahkan minimal 1 field untuk melihat pratinjau langsung.</p>
            </div>
        @else
            <div class="fbs-preview-frame mx-auto rounded-4 border shadow-sm p-3 p-md-4"
                :class="{
                    'is-desktop': previewViewport === 'desktop',
                    'is-tablet': previewViewport === 'tablet',
                    'is-mobile': previewViewport === 'mobile'
                }">
                <div class="mb-3 pb-2 border-bottom">
                    <h5 class="fw-bold text-dark mb-1">{{ $formName ?: 'Pratinjau Formulir' }}</h5>
                    @if ($formDescription !== '')
                        <p class="small text-muted mb-0">{{ $formDescription }}</p>
                    @endif
                </div>

                <x-custom.forms.dinamis-form
                    :fields="$previewData['fields']"
                    :field-details="$previewData['details']"
                    :formdata="$previewData['data']"
                    :ids="null"
                    :show-submit="false" />
            </div>
        @endif
    </div>
</div>
