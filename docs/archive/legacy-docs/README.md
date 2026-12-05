# Dokumentasi Resmi PATEN

Selamat datang di pusat dokumentasi teknis **ProjectStarter**. Panduan ini ditujukan bagi pengembang (*developers*), arsitek perangkat lunak (*software architects*), dan teknisi infrastruktur (*DevOps*) yang menggunakan atau memperluas fondasi starter kit ini.

---

## Peta Navigasi Dokumentasi (Table of Contents)

### 1. Instalasi & Lingkungan Kerja (Installation)
- [Prasyarat Sistem (System Requirements)](installation/requirements.md) — Persyaratan versi PHP, ekstensi yang wajib aktif, database, dan runtime Node.js.
- [Panduan Pengembangan Lokal (Local Development)](installation/local-development.md) — Panduan instalasi langkah demi langkah dari clone hingga aplikasi siap dijalankan.

### 2. Arsitektur Sistem (Architecture)
- [Gambaran Umum Arsitektur (Architecture Overview)](architecture/overview.md) — Pola desain, struktur folder, pemisahan tanggung jawab (*separation of concerns*), dan konvensi Livewire 4.
- [Arsitektur Basis Data (Database Architecture)](architecture/database-architecture.md) — Skema tabel inti, partisi migrasi, indeks, relasi polimorfik, dan struktur audit.

### 3. Modul Inti (Core Modules)
- [IAM Center (Identity & Access Management)](modules/iam-center.md) — Matriks izin per role (*Live IAM Matrix*), simulator akses (*permission debugger*), dan *feature flags*.
- [Dynamic Form Builder](modules/dynamic-form-builder.md) — Pembangun formulir survei dinamis, relasi layanan, dan tahapan status SOP.
- [Security Center & Hardening](modules/security-center.md) — Proteksi firewall, pertahanan brute-force, autentikasi dua faktor (2FA), dan sanitasi biner foto profil.

### 4. Standar Pengembangan (Development Standards)
- [Standar Kode & Panduan Komponen](development/coding-standards.md) — Standar PSR-12, pemformat kode Laravel Pint, aturan komponen UI, dan protokol verifikasi *Dual-Theme* (Dark/Light Mode).

### 5. Spesifikasi & PRD Sistem e-Surat (PATEN Kota Pekanbaru)
- [PRD Utama & Backoffice e-Surat (Track IT 2)](e-surat-prd/README.md) — Dokumen spesifikasi lengkap (PRD, SRS, TDD, Arsitektur 15 Modul, Database PostgreSQL, Matriks Keamanan & AI Agent Prompts).
  - [Indeks Dokumentasi](e-surat-prd/DOCUMENTATION-INDEX.md)
  - [Master Implementation Checklist](e-surat-prd/MASTER-IMPLEMENTATION-CHECKLIST.md)
- [PRD Portal Publik & Layanan Mandiri (Track IT 1)](e-surat-public-prd/README.md) — Spesifikasi halaman publik, perombakan tema e-Surat, mobile bottom nav, content seeders, formulir pengajuan & riwayat permohonan.
  - [Indeks Dokumentasi Portal Publik](e-surat-public-prd/DOCUMENTATION-INDEX.md)
  - [Master Public Checklist](e-surat-public-prd/MASTER-PUBLIC-CHECKLIST.md)
