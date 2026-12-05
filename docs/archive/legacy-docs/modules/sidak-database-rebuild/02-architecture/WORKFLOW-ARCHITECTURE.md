# Dynamic Workflow & Role Authorization Architecture

## 1. Konsep & Filosofi
Workflow dalam SIDAK dirancang agar sepenuhnya dinamis per-layanan/form:
- Tidak ada lagi pengkodean status statis (seperti `status_survey = 1, 2, 3`) yang dipaksakan untuk seluruh jenis form.
- Masing-masing form dapat memiliki alur tahapan SOP yang unik:
  - **Form Data Warga**: `Diajukan Petugas` -> `Verifikasi Kelurahan` -> `Verifikasi Kecamatan` -> `Selesai`
  - **Form Perbaikan Pipa**: `Permohonan Masuk` -> `Verifikasi Admin` -> `Penugasan Lapangan` -> `Pengerjaan` -> `Selesai`
  - **Form Pengaduan Cepat**: `Diajukan` -> `Selesai`

## 2. Model Relasi Workflow

```text
[ forms ]
    │
    ├── 1:N ──> [ form_statuses ] ── 1:N ──> [ form_status_transitions ]
    │                  │
    │                  └── (FK to current status)
    │                             │
    └── 1:N ──> [ form_answers ] ─┴─ 1:1 ──> [ form_answer_workflow_states ]
                       │
                       └── 1:N ──────────────> [ form_answer_workflow_histories ]
```

## 3. Otorisasi Berdasarkan Role & Scope Wilayah
Setiap transisi status diatur melalui tabel `form_status_transitions` yang menetapkan:
1. `allowed_roles`: Daftar role yang memiliki hak mengeksekusi aksi (misal: `SUPER-ADMIN`, `ADMIN-KELURAHAN`).
2. `requires_scope_check`: Apakah sistem wajib memverifikasi bahwa wilayah administratif aktor (kelurahan atau kecamatan pada profil pengguna) cocok dengan wilayah data yang diverifikasi.
3. `requires_note`: Apakah aktor wajib memberikan catatan alasan (wajib untuk penolakan dan revisi).

## 4. Mekanisme Penolakan & Reset Status
Penolakan (*Rejection*) tidak menghapus riwayat sebelumnya dan tidak mengubah status menjadi entitas asing:
- Ketika Verifikator Kelurahan menolak data, `is_rejected = true`, `rejection_stage = 'kelurahan'`, `rejection_note = '...'`.
- Data tetap berada pada tahapan status yang sesuai dengan penanda jelas bahwa pengajuan ditolak.
- Ketika Super Admin melakukan reset, data dikembalikan ke status awal (`is_rejected = false`) dan dicatat dalam `form_answer_workflow_histories`.

## 5. Kompatibilitas Balik Mobile Client
Untuk menjamin aplikasi mobile yang membaca angka numerik `status_survey` (1, 2, 3), `status_penolakan` (true/false), dan `pesan_penolakan`:
- Tabel `form_answer_workflow_states` memelihara kolom `status_code` INTEGER:
  - `status_code = 1`: Diajukan Petugas
  - `status_code = 2`: Verifikasi Kelurahan
  - `status_code = 3`: Verifikasi Kecamatan
- API Resource / Model Accessor memetakan properti ini secara otomatis.
