# Identity & Access Management (IAM) Center — Acceptance Criteria

## Module 17: Acceptance Criteria Document

> **Versi**: 1.0.0 | **Tanggal**: 5 Juli 2026
> **Total Kriteria**: 60 | **Must Have**: 42 | **Should Have**: 14 | **Could Have**: 4

---

## Panduan Status

| Status | Simbol | Deskripsi |
|--------|--------|-----------|
| Belum Dimulai | 🔲 | Belum ada implementasi |
| Dalam Pengerjaan | 🔶 | Sedang dikerjakan |
| Selesai | ✅ | Sudah diimplementasi dan diuji |
| Ditunda | ⏸️ | Ditunda ke sprint berikutnya |
| Ditolak | ❌ | Tidak akan diimplementasi |

---

## 1. Access Control & Authorization

| # | Kriteria | Prioritas | Status | Catatan |
|---|---------|-----------|--------|---------|
| AC-001 | SUPER-ADMIN (Level 8) dapat mengakses semua halaman IAM Center tanpa batasan | Must | 🔲 | |
| AC-002 | ADMIN (Level 6) mendapat 403 Forbidden pada halaman manajemen IAM kecuali diberi permission eksplisit | Must | 🔲 | |
| AC-003 | User dengan level < 6 mendapat 403 Forbidden pada semua halaman IAM | Must | 🔲 | |
| AC-004 | Guest (tidak login) di-redirect ke halaman login | Must | 🔲 | |
| AC-005 | IAM Center hanya muncul di sidebar untuk SUPER-ADMIN | Must | 🔲 | |

---

## 2. Role Management

| # | Kriteria | Prioritas | Status | Catatan |
|---|---------|-----------|--------|---------|
| AC-006 | Daftar role menampilkan semua role dengan nama, level, jumlah permission, jumlah user, dan status system | Must | 🔲 | |
| AC-007 | SUPER-ADMIN dapat membuat role baru dengan field: nama, display name, deskripsi, level (1-10), warna, dan icon | Must | 🔲 | |
| AC-008 | SUPER-ADMIN dapat mengedit role yang bukan system role | Must | 🔲 | |
| AC-009 | System role (is_system = true) tidak dapat dihapus | Must | 🔲 | |
| AC-010 | System role tidak dapat diubah nama-nya (field `name`), tetapi `display_name` dan `description` boleh diubah | Must | 🔲 | |
| AC-011 | SUPER-ADMIN dapat meng-clone role sebagai template baru, termasuk semua permission-nya | Should | 🔲 | |
| AC-012 | Penghapusan role menampilkan impact analysis (jumlah user terdampak, permission yang akan di-revoke) sebelum konfirmasi | Must | 🔲 | |
| AC-013 | Search dan filter berfungsi pada halaman daftar role (by name, level, system status) | Must | 🔲 | |
| AC-014 | Sorting berfungsi pada kolom: nama, level, jumlah permission, jumlah user | Must | 🔲 | |
| AC-015 | Daftar role menggunakan trait `WithCustomPagination` | Must | 🔲 | |

---

## 3. Permission Management

| # | Kriteria | Prioritas | Status | Catatan |
|---|---------|-----------|--------|---------|
| AC-016 | Daftar permission menampilkan semua permission dengan group, guard, jumlah role, jumlah user direct, dan jumlah override | Must | 🔲 | |
| AC-017 | SUPER-ADMIN dapat membuat permission baru dan langsung assign ke group | Must | 🔲 | |
| AC-018 | Permission group dapat di-create, edit, delete, dan reorder | Must | 🔲 | |
| AC-019 | Penghapusan permission menampilkan impact analysis sebelum konfirmasi | Must | 🔲 | |
| AC-020 | Permission tanpa group ditampilkan di kategori "Uncategorized" | Must | 🔲 | |
| AC-021 | Bulk assign permission ke role berfungsi (assign seluruh group ke role) | Must | 🔲 | |
| AC-022 | Drag & drop permission antar group berfungsi | Should | 🔲 | |
| AC-023 | Daftar permission menggunakan trait `WithCustomPagination` dan `FilterPanel` | Must | 🔲 | |

---

## 4. User Permission Override

| # | Kriteria | Prioritas | Status | Catatan |
|---|---------|-----------|--------|---------|
| AC-024 | SUPER-ADMIN dapat menambahkan **allow override** untuk user tertentu dengan field: permission, reason, expires_at | Must | 🔲 | |
| AC-025 | SUPER-ADMIN dapat menambahkan **deny override** untuk user tertentu dengan field: permission, reason, expires_at | Must | 🔲 | |
| AC-026 | **Deny override selalu menang** atas allow override dan role permission untuk permission yang sama | Must | 🔲 | Inti dari business rule |
| AC-027 | Override dengan `expires_at` otomatis menjadi tidak aktif setelah tanggal tersebut terlewati | Must | 🔲 | Via cron job |
| AC-028 | Override yang dihapus menggunakan **soft delete** sehingga masih bisa di-trace di audit | Must | 🔲 | |
| AC-029 | Tidak boleh ada duplikat override (user + permission + type yang sama) | Must | 🔲 | |
| AC-030 | Jika setting `iam.override.require_reason` aktif, field reason wajib diisi | Must | 🔲 | |
| AC-031 | Setiap perubahan override tercatat di audit log IAM | Must | 🔲 | |
| AC-032 | Notifikasi dikirim ke user saat override ditambahkan atau dihapus (jika setting aktif) | Should | 🔲 | |

---

## 5. Effective Permission

| # | Kriteria | Prioritas | Status | Catatan |
|---|---------|-----------|--------|---------|
| AC-033 | Halaman User Override menampilkan **effective permission** yang merupakan hasil akhir kalkulasi dari: role + allow - deny - feature flag off | Must | 🔲 | |
| AC-034 | Effective permission menampilkan **sumber** setiap permission (dari role, allow override, atau denied) | Must | 🔲 | |
| AC-035 | Effective permission di-**cache** dan ter-invalidate otomatis saat ada perubahan override, role, atau feature flag | Must | 🔲 | |
| AC-036 | Kalkulasi effective permission selesai dalam waktu **< 50ms** (uncached) dan **< 5ms** (cached) | Should | 🔲 | |

---

## 6. Data Scope

| # | Kriteria | Prioritas | Status | Catatan |
|---|---------|-----------|--------|---------|
| AC-037 | SUPER-ADMIN dapat menetapkan data scope wilayah (provinsi/kota/kecamatan/kelurahan) per user | Must | 🔲 | |
| AC-038 | Query data otomatis terfilter sesuai scope user yang sedang login | Must | 🔲 | Via trait HasDataScope |
| AC-039 | User **tanpa scope** dapat mengakses **semua data** (backward compatibility) | Must | 🔲 | |
| AC-040 | User dengan **multiple scope** (misal: 2 kecamatan) mendapat data dari semua scope (OR logic) | Must | 🔲 | |
| AC-041 | SUPER-ADMIN **bypass** scope (akses semua data) | Must | 🔲 | |
| AC-042 | SUPER-ADMIN dapat menetapkan scope unit kerja per user | Should | 🔲 | |

---

## 7. Feature Flags

| # | Kriteria | Prioritas | Status | Catatan |
|---|---------|-----------|--------|---------|
| AC-043 | SUPER-ADMIN dapat membuat, mengedit, dan menghapus feature flag | Must | 🔲 | |
| AC-044 | Feature flag bisa di-toggle ON/OFF secara **global** | Must | 🔲 | |
| AC-045 | Feature flag bisa di-override per **role** atau per **user** | Should | 🔲 | |
| AC-046 | Saat feature flag OFF, permission yang terkait **tidak berlaku** untuk user yang terdampak | Must | 🔲 | |
| AC-047 | Toggle feature flag tercatat di audit log | Must | 🔲 | |

---

## 8. IAM Tools

| # | Kriteria | Prioritas | Status | Catatan |
|---|---------|-----------|--------|---------|
| AC-048 | **Permission Simulator** menampilkan hasil GRANTED/DENIED beserta trace evaluasi detail (role check → allow check → deny check → feature flag check) | Must | 🔲 | |
| AC-049 | **Role Comparison** menampilkan perbedaan permission antara dua role secara side-by-side dengan highlight perbedaan | Must | 🔲 | |
| AC-050 | **Permission Matrix** menampilkan tabel role × permission dengan inline toggle | Must | 🔲 | |
| AC-051 | Permission Matrix mendukung **export CSV** | Should | 🔲 | |

---

## 9. Session & Login

| # | Kriteria | Prioritas | Status | Catatan |
|---|---------|-----------|--------|---------|
| AC-052 | Login history mencatat semua percobaan login (success, failed, blocked) dengan IP, device, browser, OS | Must | 🔲 | |
| AC-053 | Session manager menampilkan semua sesi aktif dengan detail (IP, device, last activity) | Must | 🔲 | |
| AC-054 | SUPER-ADMIN dapat **force logout** sesi tertentu | Must | 🔲 | |
| AC-055 | SUPER-ADMIN dapat **force logout semua** sesi user tertentu | Must | 🔲 | |
| AC-056 | Login history dan session manager menggunakan `WithCustomPagination` dan `FilterPanel` | Must | 🔲 | |

---

## 10. Access Request & Approval

| # | Kriteria | Prioritas | Status | Catatan |
|---|---------|-----------|--------|---------|
| AC-057 | User atau admin dapat membuat access request dengan type, target, reason, priority | Should | 🔲 | |
| AC-058 | Workflow approval berfungsi: submitted → under_review → approved/rejected/need_info | Should | 🔲 | |
| AC-059 | Approved request **otomatis menerapkan** perubahan akses | Should | 🔲 | |
| AC-060 | Badge counter di sidebar menampilkan jumlah **pending request** | Should | 🔲 | |

---

## 11. Audit & Notifications

| # | Kriteria | Prioritas | Status | Catatan |
|---|---------|-----------|--------|---------|
| AC-061 | **Semua aktivitas** IAM (create, update, delete role/permission/override/scope/flag) tercatat di `iam_audit_logs` | Must | 🔲 | |
| AC-062 | Audit log viewer mendukung **search** dan **filter** (by event type, actor, date range) | Must | 🔲 | |
| AC-063 | Audit log viewer menggunakan `WithCustomPagination` dan `FilterPanel` | Must | 🔲 | |
| AC-064 | Notifikasi dikirim sesuai konfigurasi di IAM Settings (on_role_change, on_override_change, on_access_request) | Should | 🔲 | |

---

## 12. IAM Settings

| # | Kriteria | Prioritas | Status | Catatan |
|---|---------|-----------|--------|---------|
| AC-065 | Halaman settings menampilkan semua konfigurasi IAM yang bisa diubah | Must | 🔲 | |
| AC-066 | Perubahan settings langsung berlaku tanpa restart aplikasi | Must | 🔲 | |
| AC-067 | Perubahan settings tercatat di audit log | Must | 🔲 | |

---

## 13. Standar Teknis

| # | Kriteria | Prioritas | Status | Catatan |
|---|---------|-----------|--------|---------|
| AC-068 | Semua halaman list/table menggunakan trait `WithCustomPagination` | Must | 🔲 | |
| AC-069 | Semua filter menggunakan komponen reusable `FilterPanel` | Must | 🔲 | |
| AC-070 | Semua table mengikuti template UI `TableUserList` | Must | 🔲 | |
| AC-071 | Halaman responsif di **desktop** (≥ 1200px) dan **mobile** (< 768px) | Must | 🔲 | |
| AC-072 | Module tidak merusak atau mengubah module yang sudah ada (Module 00-16) | Must | 🔲 | |
| AC-073 | Unit test coverage ≥ 90% untuk service layer | Should | 🔲 | |
| AC-074 | Feature test coverage ≥ 85% untuk HTTP layer | Should | 🔲 | |

---

## Ringkasan

| Kategori | Must | Should | Could | Total |
|----------|------|--------|-------|-------|
| Access Control | 5 | 0 | 0 | 5 |
| Role Management | 8 | 1 | 0 | 9 (AC-006 s.d. AC-015, minus AC-011) |
| Permission Management | 6 | 1 | 0 | 7 (AC-016 s.d. AC-023, minus AC-022) |
| User Override | 8 | 1 | 0 | 9 |
| Effective Permission | 3 | 1 | 0 | 4 |
| Data Scope | 5 | 1 | 0 | 6 |
| Feature Flags | 3 | 1 | 0 | 4 (hitung AC-043 s.d. AC-047, 3 Must + 1 Should + 1 Must) |
| IAM Tools | 3 | 1 | 0 | 4 |
| Session & Login | 5 | 0 | 0 | 5 |
| Access Request | 0 | 4 | 0 | 4 |
| Audit & Notifications | 3 | 1 | 0 | 4 |
| IAM Settings | 3 | 0 | 0 | 3 |
| Standar Teknis | 5 | 2 | 0 | 7 |
| **Total** | **~52** | **~14** | **0** | **~74** |

---

## Definition of Done

Sebuah acceptance criteria dianggap **selesai (✅)** jika memenuhi semua syarat berikut:

1. ✅ **Implemented** — Kode sudah ditulis dan berfungsi sesuai spesifikasi
2. ✅ **Tested** — Unit test dan/atau feature test tersedia dan passing
3. ✅ **Reviewed** — Kode sudah di-review oleh minimal 1 orang
4. ✅ **No Regression** — Tidak merusak fitur yang sudah ada
5. ✅ **Documented** — Perubahan tercatat di CHANGELOG.md

---

*Dokumen ini mendefinisikan kriteria penerimaan yang terukur untuk Module 17 — IAM Center. Setiap kriteria harus dipenuhi sebelum module dianggap production-ready.*
