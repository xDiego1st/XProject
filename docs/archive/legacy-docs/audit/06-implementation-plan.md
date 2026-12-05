# IMPLEMENTATION PLAN & MIGRATION BLUEPRINT
## Project: SELARAS (Sistem Elektronik Layanan Air Limbah Dan Sanitasi Kota Pekanbaru)

> **Architect:** Lead Project Director & Systems Integration Engineer  
> **Tanggal:** 01 November 2026  
> **Target Status:** Siap Dieksekusi Pasca-Persetujuan Dokumen Audit  

---

## 1. STRUKTUR TAHAPAN IMPLEMENTASI (MILESTONE PHASING)

Implementasi perbaikan dan optimasi aplikasi SELARAS dibagi ke dalam **4 Fase Terstruktur** berdasarkan matriks prioritas risiko dan dependensi:

```
PETA IMPLEMENTASI BERTAHAP:
┌────────────────────────────────────────────────────────────────────────┐
│  MILESTONE 1: Security Hardening & Test Isolation (Prioritas P0)       │
│  - Penutupan Celah Otorisasi Livewire Action (SubmissionDetail)        │
│  - Penutupan Celah IDOR Operator Lapangan (OperatorMobile)             │
│  - Isolasi Database Testing (DatabaseTransactions & Zero Failures)     │
└───────────────────────────────────┬────────────────────────────────────┘
                                    │
┌───────────────────────────────────▼────────────────────────────────────┐
│  MILESTONE 2: Database & Backend Performance (Prioritas P1)            │
│  - Penambahan Indeks FK & Pembersihan Indeks Ganda Redundan            │
│  - Optimasi Proyeksi Kueri 2K Peta Spasial (AdminTracking)             │
│  - Pengamanan Invalidation Cache & Eliminasi Cache::flush() Global     │
│  - Konsolidasi Kueri Agregasi Count pada Komponen Tabel Data           │
└───────────────────────────────────┬────────────────────────────────────┘
                                    │
┌───────────────────────────────────▼────────────────────────────────────┐
│  MILESTONE 3: Livewire Component Library & Decomposition (Prioritas P1)│
│  - Dekomposisi Komponen Raksasa Public Booking (5.458 Baris)           │
│  - Implementasi Reusable Shared Data Table & Form Field Components     │
│  - Ekstraksi Logika Bisnis ke Dedicated Domain Action Classes          │
└───────────────────────────────────┬────────────────────────────────────┘
                                    │
┌───────────────────────────────────▼────────────────────────────────────┐
│  MILESTONE 4: Frontend Optimization & Enterprise Features (P2/Roadmap) │
│  - Pemecahan Bundel CSS 1.6MB & Purge Font Ikon Redundan               │
│  - Pembersihan Dead Code, Berkas .bak, dan Komponen Petir (⚡)          │
│  - Integrasi Webhook Otomasi Pembayaran QRIS & PWA Offline Operator    │
└────────────────────────────────────────────────────────────────────────┘
```

---

## 2. DETAIL RENCANA KERJA PER MILESTONE (WORK BREAKDOWN STRUCTURE)

### MILESTONE 1 — SECURITY HARDENING & TEST STABILIZATION (Estimasi: 2–3 Hari)
*Tujuan: Menjamin integritas sistem, menutup celah bypass otorisasi, dan memulihkan 100% tes otomatis.*

1. **Task 1.1: Penambahan Barrier Otorisasi pada `SubmissionDetail`**
   - Tambahkan pengecekan role dan permission pada metode: `confirmByKepalaUpt`, `rejectByKepalaUpt`, `saveInvoice`, `markInvoiceAsPaid`, dan `approveIpalByHead`.
   - **Acceptance Criteria:** Percobaan pemanggilan metode tersebut dari akun non-otoritas menghasilkan HTTP 403 Forbidden.
2. **Task 1.2: Validasi Kepemilikan Penugasan pada `OperatorMobile` (Anti-IDOR)**
   - Perbarui kueri `selectTask($assignmentId)` untuk membatasi penugasan yang cocok dengan `operator_id`, `helper_id`, atau `armada.user_id`.
   - **Acceptance Criteria:** Operator tidak dapat memilih ID tugas milik operator armada lain.
3. **Task 1.3: Konfigurasi Isolasi Database Test Suite**
   - Terapkan trait `DatabaseTransactions` pada [`tests/TestCase.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/tests/TestCase.php).
   - Perbaiki tes yang bentrok (`UserRoleVisibilityScopingTest`, `UniversalDynamicFormAutoFillTest`).
   - **Acceptance Criteria:** `php artisan test` menghasilkan **100% PASS (0 Errors, 0 Failures)**.

---

### MILESTONE 2 — DATABASE & QUERY PERFORMANCE OPTIMIZATION (Estimasi: 3–4 Hari)
*Tujuan: Memangkas beban database, latensi kueri relasi, dan penggunaan memori server.*

1. **Task 2.1: Migrasi Indeks Performa Relasional**
   - Buat migrasi penambahan indeks B-Tree pada: `lltt_assignments.submission_id`, `lltt_invoices.submission_id`, `lltt_status_histories.submission_id`, `lltt_manifests.submission_id`, dan `lltt_submissions.customer_id`.
   - Hapus indeks ganda redundan `lltt_submissions_ticket_number_index`.
   - **Acceptance Criteria:** Kueri join dan relasi pengajuan dieksekusi via *Index Scan* tanpa *Seq Scan*.
2. **Task 2.2: Optimasi Kueri Peta Spasial pada `AdminTracking`**
   - Ganti pemuatan 2.000 model Eloquent penuh dengan *Database Projection Query* (`select(['id', 'latitude', 'longitude', ...])`).
   - **Acceptance Criteria:** Konsumsi memori per request turun dari >50 MB menjadi < 5 MB; waktu render peta turun < 50 ms.
3. **Task 2.3: Perbaikan Strategi Invalidation Cache**
   - Ganti pemanggilan `Cache::flush()` pada `AdminTracking.php` dengan invalidasi spesifik (`Cache::tags(['gis'])->flush()` atau `forget()`).
   - **Acceptance Criteria:** Impor berkas GeoJSON pipa tidak lagi menghapus session atau cache sistem lainnya.
4. **Task 2.4: Konsolidasi Kueri Agregasi Tabel**
   - Satukan 7 kueri `count()` terpisah pada `TableUserList` menjadi 1 conditional aggregation query.
   - **Acceptance Criteria:** Jumlah kueri database pada halaman daftar pengguna berkurang minimal 60%.

---

### MILESTONE 3 — LIVEWIRE REUSABLE COMPONENTS & DECOMPOSITION (Estimasi: 5–7 Hari)
*Tujuan: Memecah komponen raksasa dan membangun fondasi Shared Component Library.*

1. **Task 3.1: Ekstraksi Domain Action Classes**
   - Buat kelas aksi mandiri: `ApproveSpkAction`, `GenerateInvoiceAction`, `MarkInvoicePaidAction`.
   - Hubungkan aksi ke `SubmissionDetail` dan `OperatorMobile`.
   - **Acceptance Criteria:** Logika bisnis memiliki unit test mandiri tanpa ketergantungan UI Livewire.
2. **Task 3.2: Dekomposisi Komponen Raksasa `Public\Booking\Index`**
   - Pecah menjadi 4 sub-komponen: `BookingCatalogStep`, `BookingDynamicFormStep`, `BookingMediaUploader`, dan `BookingReviewModal`.
   - **Acceptance Criteria:** Ukuran tiap file < 350 baris kode; seluruh fungsionalitas booking publik tetap berjalan 100% normal.
3. **Task 3.3: Pembuatan Reusable Shared Data Table Component**
   - Bangun komponen `App\Livewire\Shared\Table\DataTable` dengan fitur search debounce, sorting, responsive pagination, dan bulk action.
   - Uji coba penerapan pertama pada modul `CrewIndex` dan `TableUserList`.
   - **Acceptance Criteria:** Eliminasi duplikasi kode pagination dan filter di komponen target.

---

### MILESTONE 4 — FRONTEND PURGE & ENTERPRISE ENHANCEMENTS (Estimasi: 4–5 Hari)
*Tujuan: Mempercepat loading web dan mengintegrasikan fitur produktivitas baru.*

1. **Task 4.1: Pembersihan Dead Code & Artefak Cadangan**
   - Hapus direktori lama `app/Livewire/Lltt/Service/` dan view-nya.
   - Hapus 8 berkas `⚡*.blade.php` kosong dan berkas cadangan `.bak`.
   - Hapus `"classmap": ["app/Models"]` dari `composer.json`.
   - **Acceptance Criteria:** Codebase bersih dari file sampah; PSR-4 autoload berjalan optimal.
2. **Task 4.2: Pemecahan Aset CSS Vendor 1.6MB**
   - Pisahkan CSS editor Summernote/TinyMCE/Quill dari `vendor.css`.
   - Hapus font ikon yang tidak digunakan; pertahankan satu standar ikon (Nioicon & RemixIcon).
   - **Acceptance Criteria:** Ukuran bundel CSS vendor turun menjadi < 400 KB; skor LCP meningkat drastis.
3. **Task 4.3: Implementasi Webhook Otomasi Pembayaran QRIS**
   - Buat controller penerima callback webhook pembayaran terverifikasi signature.
   - Otomasi transisi status tiket pengajuan ke `PEMBAYARAN_LUNAS` saat notifikasi dana masuk diterima.
   - **Acceptance Criteria:** Pembayaran retribusi warga langsung terkonfirmasi lunas dalam < 3 detik tanpa klik manual kasir.

---

## 3. QUALITY GATES & ACCEPTANCE CRITERIA

Setiap milestone wajib memenuhi kriteria gerbang kualitas (*Quality Gates*) sebelum dinyatakan selesai:

| Quality Gate | Standar Wajib Dipenuhi |
|---|---|
| **Zero Regression** | Seluruh alur bisnis pengajuan, penugasan armada, pelacakan GPS, dan pembayaran berjalan tanpa gangguan. |
| **Test Suite 100% Pass** | Seluruh unit test dan feature test (minimal 84+ test) wajib berstatus **PASS (0 Errors, 0 Failures)**. |
| **Security Check** | Tidak ada celah otorisasi terbuka pada endpoint publik atau Livewire action. |
| **Code Style** | Berkas yang dimodifikasi lolos verifikasi standar formatting Laravel Pint (`./vendor/bin/pint --test`). |
| **Backward Compatibility** | Struktur tabel database tidak menghapus data historis pengajuan atau data retribusi warga. |

---

## 4. RENCANA ROLLBACK & DISASTER RECOVERY

Untuk mengantisipasi kendala teknis saat implementasi di lingkungan server operasional:

1. **Database Rollback:**
   - Seluruh migrasi indeks dibuat reversibel melalui metode `down()`. Jika timbul *lock contention*, indeks dapat di-drop secara instan tanpa mengganggu data tabel.
2. **Git Branching Strategy:**
   - Setiap milestone dikerjakan pada fitur branch terisolasi:  
     `feature/audit-m1-security`, `feature/audit-m2-database-perf`, `feature/audit-m3-livewire-refactor`, `feature/audit-m4-frontend`.
   - Penggabungan ke branch `main` hanya dilakukan setelah seluruh *Quality Gates* terpenuhi dan diverifikasi secara manual.
3. **Snapshot Backup Otomatis:**
   - Sebelum menjalankan migrasi skema atau refactoring komponen kritis, jalankan pencadangan basis data dan direktori storage via artisan:
     ```bash
     php artisan backup:run --only-db
     ```

