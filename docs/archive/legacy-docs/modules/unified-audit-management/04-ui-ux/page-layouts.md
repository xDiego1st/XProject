# Page Layouts & Structural Wireframes

> **Modul**: Unified Audit & User Activity Management  
> **Framework Grid**: Bootstrap 5 + Antigravity Micro-Layout Utilities  

---

## 1. Wireframe Tata Letak Halaman Utama (User Activity Log)

```
┌────────────────────────────────────────────────────────────────────────────────────────┐
│ [TOP HERO BANNER]                                                                      │
│ • Live Badge: USER ACTIVITY • OPERATIONAL AUDIT                                        │
│ • Judul: Log Aktivitas Pengguna (User Activity Log)                                    │
│ • Subteks: Pusat pemantauan rekam jejak operasional, akses dokumen, dan aparatur       │
│ • Tombol Kanan: [Pusat Audit Trail]  [Audit Keamanan IAM]  [Security Center]           │
└────────────────────────────────────────────────────────────────────────────────────────┘
┌────────────────────────────────────────────────────────────────────────────────────────┐
│ [QUICK NAVIGATION TABS] (< Prev) [Semua] [Autentikasi] [e-Surat] [PII] [Ekspor] (Next >)│
└────────────────────────────────────────────────────────────────────────────────────────┘
┌───────────────────────┬───────────────────────┬────────────────┬───────────────────────┐
│ STAT CARD 1 (Rose)    │ STAT CARD 2 (Emerald) │ STAT CARD 3    │ STAT CARD 4 (Amber)   │
│ Total Aktivitas       │ Aktivitas Hari Ini    │ Pengguna Aktif │ Aktivitas Berisiko    │
│ 142.890 Entri         │ 1.240 Hari Ini        │ 48 Pegawai     │ 3 Perlu Ditinjau      │
└───────────────────────┴───────────────────────┴────────────────┴───────────────────────┘
┌────────────────────────────────────────────────────────────────────────────────────────┐
│ [SECTION CARD CONTAINER]                                                               │
│ ┌────────────────────────────────────────────────────────────────────────────────────┐ │
│ │ Header: [Icon Circle] Daftar Rekaman Aktivitas Pengguna  [Search Input] [Filter Btn]│ │
│ ├────────────────────────────────────────────────────────────────────────────────────┤ │
│ │ [FILTER PANEL EXPANDABLE]                                                          │ │
│ │ Rentang Waktu: [Datepicker] | Modul: [Select] | Kategori: [Select] | Risiko: [Sel] │ │
│ ├────────────────────────────────────────────────────────────────────────────────────┤ │
│ │ [DATA TABLE RESPONSIVE]                                                            │ │
│ │ No │ Waktu & IP      │ Aktor & Role         │ Modul & Kategori │ Tindakan & Target │...│
│ │ 1  │ 15/11 09:30:15  │ [Avatar] Budi S.     │ e-Surat          │ Verifikasi Sukses │   │
│ │ 2  │ 15/11 09:28:40  │ [Avatar] Siti R.     │ Master Data      │ Update Wilayah    │   │
│ ├────────────────────────────────────────────────────────────────────────────────────┤ │
│ │ [PAGINATION & INFO FOOTER]                                                         │ │
│ │ Menampilkan 1 - 15 dari 142.890 entri                        [1] [2] [3] ... [Next]│ │
│ └────────────────────────────────────────────────────────────────────────────────────┘ │
└────────────────────────────────────────────────────────────────────────────────────────┘
```

---

## 2. Responsivitas Berdasarkan Ukuran Layar (Responsive Breakdowns)

### 2.1 Tampilan Desktop ($> 1200\text{ px}$)
- Stat Cards: 4 kolom sejajar (`col-lg-3`).
- Search bar: Menetap di header card dengan lebar `min-width: 280px`.
- Kolom Tabel: 7 kolom lengkap (No, Waktu & IP, Aktor, Modul & Kategori, Tindakan & Target, Status & Risiko, Tombol Detail).

### 2.2 Tampilan Tablet ($768\text{ px} - 1199\text{ px}$)
- Stat Cards: 2 baris x 2 kolom (`col-md-6 col-6`).
- Quick Navigation: Tombol panah Prev dan Next otomatis muncul jika jumlah tab melebihi lebar layar.
- Tabel Data: Kolom `Modul & Kategori` digabungkan atau disederhanakan; horizontal scrollbar halus (`.table-responsive`) aktif.

### 2.3 Tampilan Mobile ($< 768\text{ px}$)
- Hero Banner: Tumpukan vertikal (`col-12`), tombol aksi atas dialihkan menjadi compact icon buttons.
- Stat Cards: Grid 2 kolom (`col-6`) dengan font angka adaptif `font-size: clamp(1.2rem, 4vw, 1.6rem)`.
- Search & Filter: Search box melebar 100% di baris kedua header.
- Tabel Data: Mode kartu responsif atau horizontal scroll dengan fixed first column.
- Modal Detail: Melebar 100% viewport (`modal-fullscreen-sm-down`) agar nyaman dibaca di smartphone.

---

## 3. Wireframe Halaman Pusat Audit Trail (Unified Hub Tabs)

```
┌────────────────────────────────────────────────────────────────────────────────────────┐
│ [PUSAT AUDIT TRAIL SISTEM — HERO BANNER]                                               │
└────────────────────────────────────────────────────────────────────────────────────────┘
┌────────────────────────────────────────────────────────────────────────────────────────┐
│ [HORIZONTAL TABS WITH COUNTERS]                                                        │
│ [Aktivitas User (142k)]  [Mutasi Model (85k)]  [IAM Security (1.2k)]  [Verifikasi Hash]│
└────────────────────────────────────────────────────────────────────────────────────────┘
│ (Konten tab berganti secara reaktif tanpa reload penuh via Livewire switchTab)         │
```
