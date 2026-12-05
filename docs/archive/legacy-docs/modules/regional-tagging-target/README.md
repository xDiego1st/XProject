# Dynamic Regional Tagging Target Management (SIDAK)

Sistem Pengaturan Target Tagging Harian Dinamis Berbasis Wilayah dan Rukun Warga (RW) pada Platform SIDAK (Sistem Informasi Data Administrasi Kewilayahan) Kota Pekanbaru.

---

## 1. Latar Belakang & Filosofi

Sebelumnya, aplikasi SIDAK menerapkan ketentuan statis:
> **1 hari kerja minimal 10 tagging untuk setiap petugas survey.**

Ketentuan seragam ini tidak mencerminkan realitas operasional di lapangan karena setiap wilayah memiliki karakteristik yang berbeda secara signifikan:
- **Kepadatan Penduduk & Jumlah KK**: Wilayah padat perkotaan (misal Marpoyan Damai, Sukajadi) memiliki konsentrasi bangunan tinggi, sementara wilayah pinggiran memiliki jarak antar bangunan yang jauh.
- **Jumlah RW dan RT**: Tiap kelurahan memiliki jumlah RW yang bervariasi (dari 3 hingga lebih dari 20 RW).
- **Kondisi Geografis & Aksesibilitas**: Kompleksitas medan jalan, perumahan padat gang, atau perkebunan.
- **Tingkat Kesulitan Pendataan**: Karakteristik mobilitas warga dan ketersediaan waktu wawancara.

Oleh karena itu, modul ini membangun **Sistem Pengaturan Target Tagging Berjenjang per RW**, di mana target tagging harian ditetapkan secara spesifik per RW oleh pengelola wilayah yang berwenang (Lurah, Camat, dan Super-Admin), dan menjadi acuan resmi tunggal (*Single Source of Truth*) di seluruh aplikasi.

---

## 2. Arsitektur Komponen

Modul ini dibangun dengan arsitektur bersih (*clean architecture*) yang memisahkan tanggung jawab secara tegas:

```
┌────────────────────────────────────────────────────────┐
│                   PRESENTATION LAYER                   │
├──────────────────────────┬─────────────────────────────┤
│ Data Master -> Wilayah   │ Rekap Harian & Dashboard    │
│ (MasterWilayahIndex.php) │ (PageRekapHarian.php)       │
├──────────────────────────┴─────────────────────────────┤
│                    BUSINESS SERVICES                   │
├──────────────────────────┬─────────────────────────────┤
│ RegionalTargetService    │ WorkingCalendarService      │
│ - getTargetForUserOnDate │ - isWorkingDay              │
│ - getTargetInfoForUser   │ - countWorkingDays          │
│ - getTargetForUserPeriod │ - getExcludedDates          │
│ - getAggregatedTarget    │ - getHolidays               │
│ - updateTarget (Snapshot)│                             │
├──────────────────────────┴─────────────────────────────┤
│                     DATA PERSISTENCE                   │
├──────────────────────────┬─────────────────────────────┤
│ regional_rws             │ regional_rw_target_histories│
│ regional_rw_assignments  │ (Effective Dating Timeline) │
└──────────────────────────┴─────────────────────────────┘
```

---

## 3. Daftar Dokumentasi Modul

Untuk panduan mendalam tentang setiap aspek arsitektur, silakan baca dokumen spesifik berikut:

1. [**Business Rules & Formulas**](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/regional-tagging-target/business-rules.md)
   - Kebijakan target wilayah, normalisasi 3-digit RW, non-dependensi pada survey data, penanganan multi-surveyor.
2. [**Database Design & Schema**](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/regional-tagging-target/database-design.md)
   - Tabel `regional_rws`, `regional_rw_target_histories`, `regional_rw_assignments`, indeks, dan constraint unik.
3. [**Authorization & Multi-Tier Scoping**](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/regional-tagging-target/authorization.md)
   - Kewenangan berjenjang (Super Admin, Camat, Lurah, Surveyor) dan penegakan server-side via `RegionalRwPolicy`.
4. [**Target Calculation Algorithms**](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/regional-tagging-target/target-calculation.md)
   - Algoritma target harian, target akumulatif periode, dan integrasi kalender kerja (hari kerja vs libur).
5. [**Daily Recap Web Integration**](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/regional-tagging-target/daily-recap-integration.md)
   - Tampilan Rekap Harian web, kolom Rencana Target, Realisasi, Pencapaian (%), Sisa Target, dan Modal Drilldown Petugas.
6. [**Excel & PDF Export Parity**](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/regional-tagging-target/excel-export.md)
   - Standarisasi output ekspor `RekapHarianExport`, `RekapHarianMultiSheetExport`, dan `RekapBulananExport`.
7. [**Effective Dating & Target History Snapshot**](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/regional-tagging-target/history-and-snapshot.md)
   - Mekanisme snapshot historis kekal (laporan masa lalu tidak berubah saat target diperbarui).
8. [**Testing & Quality Assurance**](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/regional-tagging-target/testing.md)
   - Rencana pengujian fitur, validasi isolasi database, dan hasil eksekusi 12 test suite otomatis.
9. [**Hierarchical Region Cards Dashboard**](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/regional-tagging-target/hierarchical-cards-dashboard.md)
   - Desain dan arsitektur UI/UX kartu hierarki (`Kecamatan` → `Kelurahan` → `RW`), metric summary deck, auto-expanding search, kalkulasi periode multi-hari, dan proteksi hapus RW.
