# Rekomendasi Final & Laporan Eksekutif Arsitektur
# UNIFIED AUDIT & USER ACTIVITY MANAGEMENT

> **Aplikasi**: Sistem PATEN Kota Pekanbaru (Pelayanan Administrasi Terpadu Kecamatan & Kelurahan)  
> **Status Dokumen**: FINAL ARCHITECTURAL RECOMMENDATION (APPROVED FOR IMPLEMENTATION)  
> **Tanggal**: November 2026  
> **Disusun Oleh**: Senior Enterprise System Architect, Database Architect, Security Architect, UI/UX Designer & Product Manager  

---

## 1. Kondisi Sistem Sebelum Pengembangan

Berdasarkan audit mendalam terhadap seluruh basis kode, basis data, rute, dan listener event aplikasi PATEN:
- Sistem memiliki **6 subsistem pencatatan log yang berjalan terpisah** tanpa saling terhubung:
  1. `security_events`: Menyimpan riwayat kejadian keamanan dan login/logout dasar.
  2. `iam_login_history`: Menyimpan riwayat sesi autentikasi dengan metadata perangkat/browser/lokasi.
  3. `advanced_audit_logs`: Menyimpan mutasi perubahan data model database (CRUD) dengan rantai hash SHA-256.
  4. `iam_audit_logs`: Menyimpan perubahan kebijakan peran, hak akses, override, dan feature flag.
  5. `paten_audit_logs`: Menyimpan audit kepatuhan Perwako 2026 (akses PII pemohon, verifikasi, TTE).
  6. `audit_logs` (Legacy): Tabel lama yang sudah tidak dipakai untuk input data baru namun masih di-query oleh `DashboardService`.
- **Tidak ada pencatatan aktivitas operasional pengguna sehari-hari**: Sistem hanya mencatat jika terjadi perubahan baris database (via model hook). Aktivitas penting seperti membaca berkas pemohon, melakukan pencarian, melihat katalog, mengunduh lampiran, atau mengekspor laporan tidak memiliki rekam jejak.
- **Halaman Detail Pengguna (`PageUserDetail`) terpecah**: Administrator disuguhi 2 sub-tabel terpisah (Riwayat Login dan Audit Trail), menyulitkan investigasi alur waktu seorang pengguna secara utuh.

---

## 2. Masalah Kritis yang Ditemukan (Critical Findings)

1. **Bug Duplikasi Listener di `app/Providers/AppServiceProvider.php`**:
   - Baris 105–168 dan baris 200–263 mendaftarkan `Event::listen(Login::class)` dan `Event::listen(Failed::class)` sebanyak **dua kali dalam satu berkas**.
   - **Dampak Nyata**: Setiap kali ada pengguna login atau gagal login, sistem memasukkan **2 baris data identik** ke tabel `iam_login_history` pada detik yang sama (telah terbukti pada basis data dengan record ID 1 dan ID 2 yang duplikat persis).
2. **Pencatatan Ganda Lintas Tabel (Duplicate Write)**:
   - Event login normal dicatat sekaligus ke `iam_login_history` (2 baris) dan ke `security_events` (1 baris). Total: 3 baris database tercipta untuk 1x login pengguna.
   - Pada Security Center, tab `events` dan tab `login_logs` menampilkan data login yang sama, membingungkan administrator.
3. **Query Metrik Kosong pada Dashboard Utama**:
   - `DashboardService.php` melakukan query `AuditLog::count()` dan mengambil 6 event terkini dari tabel legacy `audit_logs`. Karena tabel ini sudah mati, widget audit pada dasbor admin selalu menampilkan angka 0.
4. **Halaman Audit PATEN Siluman**:
   - Rute `system/paten/audit-trail` aktif di `routes/web.php` namun tidak terdaftar di navigasi sidebar `config/sidebar.php`.

---

## 3. Matriks Keputusan Rekayasa Ulang (Action Decisions)

```
┌────────────────────────────────────────────────────────────────────────────────────────┐
│                        RINGKASAN KEPUTUSAN ARSITEKTUR                                  │
├───────────────────┬───────────────────┬───────────────────┬────────────────────────────┤
│ KEEP (Pertahankan)│ MERGE (Satukan)   │ REFACTOR (Sempurna)│ REMOVE (Hilangkan)        │
│ • advanced_audit  │ • Ingestion Auth  │ • AppServiceProv  │ • Double listener AppServ  │
│ • iam_audit_logs  │ • User Detail Tabs│ • security_events │ • Tabel legacy audit_logs  │
│ • paten_audit_logs│   menjadi Timeline│ • DashboardService│ • Dead code AuditTrailServ │
│ • ip_blacklists   │   360°            │ • SecurityCenter  │                            │
└───────────────────┴───────────────────┴───────────────────┴────────────────────────────┘
```

### Rincian Keputusan:
1. **KEEP (Dipertahankan)**:
   - `advanced_audit_logs`: Pertahankan sebagai pusat audit mutasi database dengan Smart Diff Viewer dan SHA-256 chain.
   - `iam_audit_logs`: Pertahankan sebagai pusat audit tata kelola identitas/izin. Gaya visualnya dijadikan acuan standar seluruh audit.
   - `paten_audit_logs`: Pertahankan sebagai audit kepatuhan hukum Perwako 2026.
   - `ip_blacklists` & `sessions`: Pertahankan di Security Center.
2. **MERGE (Disatukan)**:
   - Satukan sumber data autentikasi: `iam_login_history` menjadi single source of truth untuk riwayat login/logout.
   - Satukan tab terpisah pada Detail Pengguna (`TableUserLoginHistory` dan `TableUserAuditTrail`) menjadi satu komponen **User Activity Timeline 360°**.
3. **REFACTOR (Disempurnakan)**:
   - `security_events`: Refactor agar murni menampung ancaman keamanan (`brute_force_blocked`, `unauthorized_route`, `firewall_block`). Hapus pencatatan login normal.
   - `DashboardService`: Arahkan query ke `UserActivityLog` dan `AdvancedAuditLog`.
   - `AdvancedAuditTrail`: Tambahkan tab integrasi ke User Activity dan Paten Audit.
4. **REMOVE (Dihilangkan)**:
   - Hapus blok duplikasi listener di `AppServiceProvider.php` (baris 200–263).
   - Hapus tabel dan model legacy `audit_logs` serta service mati `AuditTrailService`.
5. **NEW (Dibangun Baru)**:
   - Skema dan model `user_activity_logs`.
   - Ingestion service `UserActivityLogger` dan job asinkron `ProcessUserActivityLogJob`.
   - Livewire component `UserActivityLogPage` di `/system/audit/user-activity`.
   - Livewire component `UserActivityTimeline` pada halaman detail pengguna.

---

## 4. Arsitektur Final yang Direkomendasikan

Pendekatan arsitektur yang direkomendasikan adalah **Unified Audit Hub with Specialized Storage Projections**:
- **Satu Kontrak Event Terstandarisasi** (`correlation_id`, `actor`, `module`, `category`, `action`, `target`, `network`, `status`, `risk_level`, `metadata`).
- **Satu Engine Konteks Terpadu** (`CorrelationContextMiddleware` menyuntikkan UUIDv7 ke seluruh siklus request).
- **Proyeksi Penyimpanan Spesifik Tanpa Bottleneck**:
  - `user_activity_logs`: Jejak operasional dan navigasi (volume tinggi, query cepat).
  - `advanced_audit_logs`: Jejak mutasi nilai database sebelum/sesudah dengan tanda tangan SHA-256 terantai.
  - `iam_audit_logs`: Jejak tata kelola hak akses dan kebijakan IAM.
  - `iam_login_history`: Jejak sesi autentikasi dan konteks perangkat.
  - `security_events`: Jejak insiden keamanan dan pertahanan firewall.

---

## 5. Struktur Menu Navigasi Final (Opsi C)

```
SIDEBAR NAVIGASI FINAL TERKONSOLIDASI
├── 5. AKSES & PENGGUNA
│   ├── Management Pengguna
│   │   └── Detail User (/system/users/detail/{id})
│   │       └── [FITUR BARU] Jejak Aktivitas 360° (User Activity Timeline)
│   └── IAM CENTER
│       ├── Pengaturan Akses Role
│       ├── Akses Pengguna & Override
│       ├── Katalog Izin (Permissions)
│       ├── Access Simulator
│       ├── Feature Flags
│       ├── Audit Keamanan IAM         --> /system/iam/audit-logs
│       └── Pengaturan Keamanan IAM
│
└── 6. PUSAT SISTEM & INFRASTRUKTUR
    └── System Center
        ├── System Overview
        ├── Queue Monitor
        ├── Scheduler Monitor
        ├── Notification Center
        ├── Database Monitor
        ├── Backup Center
        ├── Storage Center
        ├── Security Center            --> /system/security-center (Threat Defense & Firewall)
        ├── Log Aktivitas Pengguna     --> /system/audit/user-activity [MENU BARU]
        ├── Pusat Audit Trail          --> /system/advanced-audit-trail (Hub Terpadu Multi-Tab)
        ├── Visitor & Devices          --> /system/visitor-device-center
        └── Access Key Management
```

---

## 6. Estimasi Kompleksitas & Alokasi Waktu Implementasi

| Fase | Pekerjaan | Kompleksitas | Estimasi Beban Kerja AI Agent |
|:--:|---|:---:|:---:|
| **Fase 1** | Migrasi basis data `user_activity_logs` & kolom korelasi | Rendah | 1 Iterasi |
| **Fase 2** | Context Middleware, DTO, `UserActivityLogger`, Queue Job | Sedang | 1–2 Iterasi |
| **Fase 3** | Konsolidasi Auth (Hapus duplikasi di `AppServiceProvider`) | Rendah | 1 Iterasi |
| **Fase 4** | Livewire `UserActivityLogPage` & Blade View (Gaya IAM) | Sedang–Tinggi | 2 Iterasi |
| **Fase 5** | Multi-Tab `AdvancedAuditTrail` & Update `DashboardService` | Sedang | 1–2 Iterasi |
| **Fase 6** | `UserActivityTimeline` pada Detail User & Update Sidebar | Sedang | 1–2 Iterasi |
| **Fase 7** | Automated Test Suite (Unit, Feature, Security) | Sedang | 2 Iterasi |
| **Fase 8** | Validasi Menyeluruh, Linting Pint & Sign-Off | Rendah | 1 Iterasi |
| **TOTAL** | **Implementasi Penuh 8 Fase** | **Terkontrol** | **10–12 Iterasi Terarah** |

---

## 7. Analisis Risiko & Strategi Mitigasi

| Potensi Risiko | Tingkat Risiko | Dampak | Strategi Mitigasi Teruji |
|---|:---:|---|---|
| **Lonjakan I/O Database Akibat Volume Log** | Sedang | Aplikasi terasa lambat saat banyak pengguna aktif | Penulisan log aktivitas diproses 100% asinkron melalui antrean Redis queue (`ProcessUserActivityLogJob`). Respons HTTP tidak menunggu penulisan database. |
| **Pertumbuhan Ukuran Disk Basis Data** | Rendah–Sedang | Kapasitas disk server lekas penuh | Diterapkan kebijakan retensi 3-tier: data aktif 12 bulan di database, data lama diarsipkan otomatis dalam format kompresi `.jsonl.gz` ke cold storage via cron `audit:prune-archive`. |
| **Kebocoran Data Kependudukan (PII)** | Tinggi | Pelanggaran UU PDP No. 27/2022 | Sanitizer otomatis memotong NIK 16 digit menjadi format bertopeng `147101******0001` dan membuang password/token rahasia. |
| **Kerusakan Rantai Kriptografis saat Migrasi** | Rendah | Verifikasi hash gagal mendeteksi keabsahan | Tabel `advanced_audit_logs` tidak di-reset; kolom `correlation_id` ditambahkan sebagai nullable tanpa mengubah nilai `hash_signature` baris lama. |

---

## 8. Urutan Eksekusi yang Direkomendasikan untuk AI Coding Agent

AI Coding Agent yang ditugaskan untuk mengimplementasikan proyek ini **wajib mengikuti urutan langkah dalam folder `08-agent-guides/`**:
1. Mulai dari [`phase-01-foundation.md`](file:///Users/rasyidabdulhalim/Herd/PATEN/docs/modules/unified-audit-management/08-agent-guides/phase-01-foundation.md) untuk menyiapkan database.
2. Lanjutkan ke [`phase-02-event-engine.md`](file:///Users/rasyidabdulhalim/Herd/PATEN/docs/modules/unified-audit-management/08-agent-guides/phase-02-event-engine.md) untuk engine korelasi dan logger.
3. Lanjutkan ke [`phase-03-user-activity.md`](file:///Users/rasyidabdulhalim/Herd/PATEN/docs/modules/unified-audit-management/08-agent-guides/phase-03-user-activity.md) untuk membangun UI/UX halaman utama.
4. Lanjutkan ke [`phase-04-audit-integration.md`](file:///Users/rasyidabdulhalim/Herd/PATEN/docs/modules/unified-audit-management/08-agent-guides/phase-04-audit-integration.md) untuk mengintegrasikan Pusat Audit Trail.
5. Lanjutkan ke [`phase-05-security-integration.md`](file:///Users/rasyidabdulhalim/Herd/PATEN/docs/modules/unified-audit-management/08-agent-guides/phase-05-security-integration.md) untuk membersihkan duplikasi login.
6. Lanjutkan ke [`phase-06-ui-implementation.md`](file:///Users/rasyidabdulhalim/Herd/PATEN/docs/modules/unified-audit-management/08-agent-guides/phase-06-ui-implementation.md) untuk Timeline 360° dan sidebar.
7. Lanjutkan ke [`phase-07-testing.md`](file:///Users/rasyidabdulhalim/Herd/PATEN/docs/modules/unified-audit-management/08-agent-guides/phase-07-testing.md) untuk automated testing.
8. Tutup dengan [`phase-08-final-validation.md`](file:///Users/rasyidabdulhalim/Herd/PATEN/docs/modules/unified-audit-management/08-agent-guides/phase-08-final-validation.md) untuk linting dan verifikasi akhir.

Dengan arsitektur ini, Kota Pekanbaru akan memiliki sistem audit dan pemantauan aktivitas aparatur yang **paling terintegrasi, transparan, anti-manipulasi, dan mematuhi standar enterprise modern**.
