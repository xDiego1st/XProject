# PRD — Pusat Audit Trail Sistem (Unified Audit Hub)

> **Modul**: Unified Audit & User Activity Management  
> **Komponen Target**: `App\Livewire\System\AdvancedAuditTrail`  
> **Tampilan Blade**: `resources/views/livewire/system/advanced-audit-trail.blade.php`  
> **Rute**: `/system/advanced-audit-trail` (`admin.system.audit-trail.index`)  

---

## 1. Peran Arsitektural: Single Unified Audit Hub

Sesuai hasil audit Module 37 dan keputusan konsolidasi arsitektur final, **Pusat Audit Trail Sistem** diposisikan sebagai **Pusat Rekam Jejak Terpadu (Single Unified Audit Hub)** bagi seluruh ekosistem aplikasi PATEN.

Halaman ini mengintegrasikan seluruh domain audit melalui **Multi-Tab Interface** yang lancar:

```
┌────────────────────────────────────────────────────────────────────────────────────────┐
│                              PUSAT AUDIT TRAIL SISTEM                                  │
├─────────────────┬─────────────────┬──────────────────┬─────────────────┬───────────────┤
│ Tab 1:          │ Tab 2:          │ Tab 3:           │ Tab 4:          │ Tab 5:        │
│ User Activity   │ Data Mutations  │ IAM Security     │ PATEN Perwako   │ Tamper-Proof  │
│ (Aktivitas User)│ (Mutasi Model)  │ (Kebijakan Akses)│ (Kepatuhan PII) │ Hash Verify   │
└─────────────────┴─────────────────┴──────────────────┴─────────────────┴───────────────┘
```

---

## 2. Spesifikasi Fungsional Tiap Tab

### 2.1 Tab 1: Log Aktivitas Pengguna (`tab=activity`)
- **Tabel Sumber**: `user_activity_logs`
- **Tujuan**: Memungkinkan Super-Admin melihat jejak operasional langsung di dalam Pusat Audit Trail tanpa harus berpindah ke submenu terpisah.
- **Dukungan Filter**: Rentang tanggal, aktor, modul, status, dan tingkat risiko.

### 2.2 Tab 2: Log Perubahan Data / Mutasi Model (`tab=model`)
- **Tabel Sumber**: `advanced_audit_logs`
- **Tujuan**: Merekam seluruh mutasi model database (Create, Update, Delete, Restore).
- **Fitur Unggulan**:
  - **Smart JSON Diff Modal**: Membandingkan data lama (`old_payload`) vs data baru (`new_payload`) secara berdampingan (*side-by-side* atau *unified diff*).
  - Field yang berubah disorot dengan warna kuning (modified), hijau (added), atau merah (removed).
  - Filter berdasarkan model (`auditable_type`), jenis event (`created`, `updated`, `deleted`), dan aktor.

### 2.3 Tab 3: Log Keamanan & Otorisasi IAM (`tab=iam`)
- **Tabel Sumber**: `iam_audit_logs`
- **Tujuan**: Memantau seluruh aktivitas tata kelola peran, perubahan izin, override user, dan feature flag.
- **Integrasi**: Menyajikan data yang sinkron 100% dengan menu `Audit Log IAM` di IAM Center.

### 2.4 Tab 4: Audit Kepatuhan PATEN e-Surat (`tab=paten`)
- **Tabel Sumber**: `paten_audit_logs`
- **Tujuan**: Kepatuhan hukum terhadap **Perwako PATEN 2026 Pasal 48 ayat (2) & Pasal 58**.
- **Kategori Event Khusus**:
  - `PII_ACCESS`: Pencatatan saat petugas membuka berkas sensitif NIK/KK.
  - `VERIFICATION`: Riwayat pemeriksaan kelengkapan berkas pemohon.
  - `TTE_SIGNING`: Riwayat penandatanganan elektronik oleh Camat/Lurah.
  - `REVOCATION`: Riwayat pembatalan nomor surat atau status dokumen.
  - `actor_unit_type`: Menyaring aktivitas berdasarkan level Kelurahan, Kecamatan, atau Kota.

### 2.5 Tab 5: Verifikasi Kriptografis Rantai Hash (`tab=verify`)
- **Fungsi**: Menjalankan algoritma audit integritas pada seluruh baris tabel `advanced_audit_logs`.
- **Alur Kerja**:
  1. Super-Admin mengklik tombol *"Jalankan Audit Integritas Kriptografis"*.
  2. Service `AdvancedAuditTrailService::verifyLogs()` membaca baris dari ID 1 hingga N secara berurutan.
  3. Menghitung ulang nilai SHA-256 untuk setiap baris dan mencocokkannya dengan `hash_signature` yang tersimpan.
  4. Menampilkan laporan status:
     - Jika 100% cocok: Muncul pesan sukses *"Seluruh [N] rekaman audit valid, tidak ada indikasi manipulasi basis data."*
     - Jika ada ketidakcocokan: Menampilkan baris ID pertama yang mengalami korupsi data (*corrupted row indicator*) dan merekam insiden ke `security_events`.

---

## 3. Keamanan Operasi Truncate / Pembersihan Log

Pada implementasi sebelumnya, terdapat tombol pembersihan log (`clearLogs()`) yang melakukan `truncate()`. Untuk mematuhi standar ISO 27001 dan UU PDP:
1. **Dilarang Truncate Bebas**: Aksi pembersihan log tidak boleh menghapus rekaman yang berusia kurang dari batas retensi kebijakan (12 bulan).
2. **Archival Before Prune**: Sebelum log lama dibersihkan, sistem wajib mengekspor rekaman tersebut ke file arsip terenkripsi di cold storage.
3. **Audit the Auditor**: Setiap tindakan pembersihan atau ekspor arsip log dicatat ke dalam log aktivitas dengan level risiko `CRITICAL`.
