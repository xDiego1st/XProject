# PRD — Fitur User Activity Log (Log Aktivitas Pengguna)

> **Modul**: Unified Audit & User Activity Management  
> **Komponen Target**: `App\Livewire\System\Audit\UserActivityLogPage`  
> **Tampilan Blade**: `resources/views/livewire/system/audit/user-activity-log-page.blade.php`  
> **Rute**: `/system/audit/user-activity` (`admin.system.user-activity.index`)  
> **Acuan Desain Visual Utama**: `App\Livewire\System\Iam\IamAuditLogList`  

---

## 1. Ringkasan Fitur

Fitur **User Activity Log** merupakan halaman pusat pengawasan aktivitas operasional pengguna. Halaman ini menyajikan seluruh interaksi yang dilakukan oleh aparatur (Camat, Lurah, Verifikator, Administrator, Super-Admin) secara transparan, mulai dari akses modul, pencarian data, pengunduhan rekapitulasi, verifikasi berkas permohonan, hingga perubahan konfigurasi.

Seluruh tata letak, proporsi card, palet warna, tipografi, dan pengalaman pengguna **mengikuti secara persis standar visual Log Audit Keamanan Otorisasi (IAM)** yang telah terbukti rapi, responsif, dan mendukung mode gelap secara sempurna.

---

## 2. Struktur Halaman & Komponen UI (Layout Architecture)

Halaman User Activity Log terdiri dari 5 blok komponen utama yang tersusun vertikal:

```
┌────────────────────────────────────────────────────────────────────────────────────────┐
│ 1. TOP HERO BANNER (Dark Gradient #0f172a, Glow Radial, Badges & Quick Action Links)   │
├────────────────────────────────────────────────────────────────────────────────────────┤
│ 2. QUICK NAVIGATION TABS (Scrollable Pills with Prev/Next Controls)                    │
├────────────────────────────────────────────────────────────────────────────────────────┤
│ 3. TOP METRIC STATS (4 Gradient Accent Cards: Total, Hari Ini, User Aktif, Risiko)    │
├────────────────────────────────────────────────────────────────────────────────────────┤
│ 4. ACTIVITY LOGS CARD (Header, Debounced Search, Filter Toggle, Filter Panel, Table)  │
├────────────────────────────────────────────────────────────────────────────────────────┤
│ 5. DETAIL ACTIVITY MODAL / DRAWER (Backdrop Blur, Actor Info, Target, JSON Inspector)  │
└────────────────────────────────────────────────────────────────────────────────────────┘
```

---

## 3. Spesifikasi Rinci Setiap Komponen

### 3.1 Blok 1: Top Hero Banner
- **Wadah**: `.sec-hero-banner` dengan latar gradien gelap `#0f172a` ke `#1e293b`, sudut membulat `border-radius: 16px`, dan bayangan halus.
- **Elemen Efek**: `.sec-hero-glow` dengan radial glow emerald/indigo di pojok kanan atas.
- **Lencana Status (Live Badge)**:
  - `<x-custom.badge.live-status color="rose" label="USER ACTIVITY • OPERATIONAL AUDIT" />`
  - Pill badge: `<em class="icon ni ni-shield-check text-success me-1"></em>Auditability Standard Active`
- **Judul & Deskripsi**:
  - Judul: `Log Aktivitas Pengguna (User Activity Log)`
  - Subjudul: `Pusat pemantauan rekam jejak operasional, akses dokumen, navigasi modul, dan aktivitas aparatur secara transparan dan akuntabel.`
- **Tombol Pintas Navigasi (Header Actions)**:
  - Tombol 1: `Pusat Audit Trail Sistem` $\rightarrow$ Tautan ke `admin.system.audit-trail.index`
  - Tombol 2: `Audit Keamanan IAM` $\rightarrow$ Tautan ke `admin.iam.audit-logs.index`
  - Tombol 3: `Security Center` $\rightarrow$ Tautan ke `admin.system.security.index`

---

### 3.2 Blok 2: Quick Navigation Tabs (Scrollable Nav Standard)
- Menggunakan komponen reusable standard `<x-custom.tabs.scrollable-nav>`.
- Tombol tab navigasi (`.sec-tab-btn`):
  1. `Semua Aktivitas` (Icon: `ni-layers`)
  2. `Autentikasi & Sesi` (Icon: `ni-signin`)
  3. `Operasional e-Surat` (Icon: `ni-files`)
  4. `Akses Data Sensitif (PII)` (Icon: `ni-eye-fill`)
  5. `Ekspor & Unduhan` (Icon: `ni-download-cloud`)
  6. `Aktivitas Berisiko Tinggi` (Icon: `ni-alert-circle`)

---

### 3.3 Blok 3: Top Metric Stat Cards (4 Kartu Ringkasan)

Empat kartu metrik dirancang untuk menyajikan indikator performa langsung tanpa query berat:

| Posisi | Label Kartu | Warna Aksen | Icon Badge (135° Gradient) | Definisi Query Agregasi | Footer Tag |
|:---:|---|---|---|---|---|
| **Card 1** | **Total Aktivitas** | `sec-card-rose` | `ni-history` (Rose/Orange) | `UserActivityLog::count()` | Domain: **Rekam Operasional** |
| **Card 2** | **Aktivitas Hari Ini** | `sec-card-emerald` | `ni-activity` (Emerald/Teal) | `UserActivityLog::whereDate('created_at', today())->count()` | Waktu: **Tanggal Hari Ini** |
| **Card 3** | **Pengguna Aktif** | `sec-card-indigo` | `ni-users` (Indigo/Purple) | `UserActivityLog::whereDate('created_at', today())->distinct('user_id')->count('user_id')` | Tipe: **Aparatur & Admin** |
| **Card 4** | **Aktivitas Berisiko** | `sec-card-amber` | `ni-alert-circle` (Amber/Orange) | `UserActivityLog::whereIn('risk_level', ['HIGH', 'CRITICAL'])->count()` | Perhatian: **Perlu Ditinjau** |

---

### 3.4 Blok 4: Main Section Card & Data Table

- **Card Container**: `.sec-section-card` dengan border subtle dan hover effect.
- **Card Header**: `.sec-card-header.sec-header-rose`
  - Kiri: Icon circle rose + Judul *"Daftar Rekaman Aktivitas Pengguna"* + Subteks total entri.
  - Kanan:
    - Search input (`.form-control.rounded-pill.sec-input`) dengan icon pencarian, debounced 300ms (`wire:model.live.debounce.300ms="search"`).
    - Tombol filter toggle icon (`ni-filter`).
    - Tombol ekspor data (`ni-download`).
- **Expandable Filter Panel**: Menggunakan `<x-custom.table.filter-panel>` dengan transisi Alpine.js `x-show="showFilters"`.
- **Struktur Kolom Tabel**:

| No | Waktu & IP | Aktor & Peran | Modul & Kategori | Tindakan & Objek Target | Status & Risiko | Aksi |
|:--:|---|---|---|---|---|:--:|
| 1 | `15/11/2026 09:30:15`<br><small class="font-monospace text-muted">180.252.164.22</small> | **Budi Santoso**<br><span class="badge bg-light text-muted">VERIFIKATOR-KECAMATAN</span> | `e-surat`<br><span class="badge bg-info-dim text-info">OPERATION</span> | **Verifikasi Permohonan Disetujui**<br><small class="text-muted">Target: SKU Ny. Aminah (#45)</small> | <span class="badge bg-success-dim text-success">SUCCESS</span><br><span class="badge bg-light text-muted fs-10px">LOW</span> | Tombol Detail (Eye) |

- **Logika Warna Badge Status**:
  - `SUCCESS`: `bg-success-dim text-success border-success-subtle`
  - `FAILED`: `bg-danger-dim text-danger border-danger-subtle`
  - `BLOCKED`: `bg-dark-dim text-dark border-dark-subtle`
  - `WARNING`: `bg-warning-dim text-warning border-warning-subtle`
- **Logika Warna Badge Risiko**:
  - `LOW`: `badge bg-light text-muted border`
  - `MEDIUM`: `badge bg-info-dim text-info`
  - `HIGH`: `badge bg-amber-dim text-amber`
  - `CRITICAL`: `badge bg-danger-dim text-danger fw-bold`

---

### 3.5 Blok 5: Detail Activity Modal / Drawer

Ketika admin mengklik tombol detail (icon mata), modal popup elegan muncul (`modal-dialog-centered modal-lg`):
1. **Modal Header**: Icon circle gradien rose, ID log, timestamp lengkap, dan tombol close.
2. **Meta Grid (2 Kolom)**:
   - Aktor: Nama lengkap, email, peran saat kejadian, unit kerja.
   - Modul & Aksi: Kode aksi kanonikal (e.g. `esurat.submission.verified`).
   - Jaringan & Klien: IP Address, User Agent, jenis perangkat, browser, OS.
   - Status & Waktu Eksekusi: Status (SUCCESS), Risk Level (LOW), Durasi ($42\text{ ms}$).
   - Correlation ID: String UUIDv7 yang dapat disalin dengan 1 klik (Copy to Clipboard).
3. **Deskripsi Naratif**: Kotak teks deskripsi human-readable berlatar light/dark mode compliant.
4. **Target Entity Inspector**: Nama entitas target, ID, dan tipe model.
5. **Metadata JSON Inspector**: Tampilan syntax pretty-print JSON dari atribut metadata tambahan.
6. **Tautan Silang Cerdas (Smart Cross-Links)**:
   - Tombol *"Lihat Mutasi Database Terkait"* $\rightarrow$ Mengarahkan admin ke `Pusat Audit Trail` yang otomatis terfilter berdasarkan `correlation_id` tersebut.
