# Acceptance Criteria & Definition of Done (DoD)

> **Modul**: Unified Audit & User Activity Management  
> **Sign-Off Requirements**: QA, Security Lead, Product Owner  

---

## 1. Definisi Selesai (Definition of Done — DoD)

Sebuah implementasi fitur dalam modul Unified Audit & User Activity Management dinyatakan **SELESAI (DONE)** jika dan hanya jika memenuhi seluruh kriteria berikut:

- [ ] **Zero Code Duplication**: Tidak ada lagi pendaftaran listener ganda di `AppServiceProvider.php`.
- [ ] **Zero Duplicate Write**: 1 aksi login pengguna hanya menghasilkan 1 baris di `iam_login_history` dan 0 baris di `security_events`.
- [ ] **100% Append-Only Protection**: Model `UserActivityLog` dan `AdvancedAuditLog` melempar `RuntimeException` saat dicoba update/delete.
- [ ] **Dual-Theme Compliant**: Halaman teruji tanpa kebocoran warna putih di Dark Mode (Quad-Ancestor Selectors aktif).
- [ ] **Anti-Premature Loading**: Spinner loading tidak muncul prematur saat initial page load (`style="display: none;"` + `wire:target` spesifik).
- [ ] **PII Masking**: Password tidak pernah tercatat di database; NIK 16 digit tersensor otomatis.
- [ ] **All Tests Passing**: Seluruh unit, feature, dan security test pass 100% tanpa mengubah akun/password existing.
- [ ] **Cryptographic Hash Verified**: Verifikasi SHA-256 chain pada Advanced Audit Trail menghasilkan status valid.
- [ ] **Zero Broken Routes**: Seluruh rute existing tetap aktif dan navigasi sidebar `config/sidebar.php` selaras.

---

## 2. Kriteria Keberterimaan Fungsional (Functional Acceptance)

| No | Kriteria Keberterimaan | Metode Verifikasi | Status Verifikasi |
|:--:|---|---|:---:|
| **AC-01** | Halaman Log Aktivitas Pengguna dapat diakses di `/system/audit/user-activity` oleh Super-Admin. | HTTP Status 200, visual IAM layout ter-render | WAJIB |
| **AC-02** | Pencarian teks (debounced 300ms) memfilter nama aktor, modul, aksi, deskripsi, dan IP. | Input query search pada Livewire test | WAJIB |
| **AC-03** | Panel filter modular dapat dibuka-tutup dengan transisi Alpine.js halus. | Alpine local state inspection | WAJIB |
| **AC-04** | Empat kartu metrik menampilkan angka agregasi yang benar (Total, Hari Ini, Pengguna Aktif, Risiko). | Verifikasi nilai count terhadap database | WAJIB |
| **AC-05** | Mengklik tombol mata membuka modal rincian dengan informasi lengkap dan JSON syntax viewer. | Test event `viewDetail` Livewire | WAJIB |
| **AC-06** | Pengguna berstatus role `USER` ditolak saat mengakses rute audit (HTTP 403 Forbidden). | Test actingAs user biasa | WAJIB |
| **AC-07** | Aksi login dan logout tercatat dengan rincian perangkat, browser, OS, dan geo-lokasi. | Pemeriksaan tabel `iam_login_history` | WAJIB |
| **AC-08** | Mutasi model database tercatat dengan Smart JSON Diff di Advanced Audit Trail. | Pemeriksaan tabel `advanced_audit_logs` | WAJIB |
| **AC-09** | Detail Pengguna menyajikan Timeline 360° yang menggabungkan seluruh jejak pengguna target. | Test render komponen `UserActivityTimeline` | WAJIB |
| **AC-10** | Widget audit pada Dashboard Admin menampilkan total dan 6 event terkini yang hidup dan akurat. | Pemeriksaan output `DashboardService` | WAJIB |

---

## 3. Kriteria Keberterimaan Performa (Performance Acceptance)

- [ ] Waktu eksekusi response HTTP untuk aksi yang memicu audit: overhead penulisan log $\le 5\text{ ms}$ (pekerjaan dialihkan ke async queue worker).
- [ ] Query pagination tabel audit pada 100.000 baris pertama: waktu respons query $\le 15\text{ ms}$ berkat indeks komposit.
- [ ] Tidak terjadi N+1 query problem pada pemanggilan relasi aktor (`with('user')`).
