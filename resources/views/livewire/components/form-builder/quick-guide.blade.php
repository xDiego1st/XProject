<div class="fbs-guide-banner card border-0 shadow-sm mb-3" x-show="showGuide" x-cloak x-transition>
    <div class="card-inner py-3 px-3 px-md-4">
        <div class="d-flex align-items-start justify-content-between gap-2 mb-2.5">
            <div class="d-flex align-items-center gap-2">
                <span class="fbs-guide-icon">
                    <em class="icon ni ni-bulb-fill"></em>
                </span>
                <div>
                    <div class="fw-bold text-dark small">Panduan Cepat Form Builder Editor</div>
                    <div class="fs-12px text-muted">3 langkah mudah menyusun formulir dinamis yang rapi, fleksibel, dan aman</div>
                </div>
            </div>
            <button type="button" class="btn btn-xs btn-icon fbs-icon-btn" @click="toggleGuide()" title="Tutup panduan">
                <em class="icon ni ni-cross"></em>
            </button>
        </div>

        <div class="row g-2.5">
            <div class="col-md-4">
                <div class="fbs-guide-step p-2.5 rounded-3 h-100">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <span class="badge bg-primary rounded-pill">1</span>
                        <span class="fw-bold small text-dark">Susun Section &amp; Field Inline</span>
                    </div>
                    <p class="fs-12px text-muted mb-0">Edit judul section dan properti field langsung pada kartu (Key, Label, 21+ Tipe Input, Lebar Kolom). Seret ikon grip atau pakai panah untuk mengubah urutan.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="fbs-guide-step p-2.5 rounded-3 h-100">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <span class="badge bg-info rounded-pill">2</span>
                        <span class="fw-bold small text-dark">Validasi, Nested &amp; Kondisi</span>
                    </div>
                    <p class="fs-12px text-muted mb-0">Buka <strong>Pengaturan Lanjutan</strong> pada kartu field untuk aturan validasi detail, data sensitif, atau logika tampil AND/OR. Klik <strong>Jadikan Nested</strong> untuk sub-data berulang.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="fbs-guide-step p-2.5 rounded-3 h-100">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <span class="badge bg-success rounded-pill">3</span>
                        <span class="fw-bold small text-dark">Uji Live Preview &amp; Simpan</span>
                    </div>
                    <p class="fs-12px text-muted mb-0">Pindah ke tab <strong>Live Preview</strong> untuk mencoba pengisian pada simulasi Desktop, Tablet, &amp; Mobile. Simpan Draft atau Publikasikan Versi secara aman berbasis UUID.</p>
                </div>
            </div>
        </div>
    </div>
</div>
