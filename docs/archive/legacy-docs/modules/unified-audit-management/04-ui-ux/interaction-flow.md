# Interaction Flow & State Lifecycle

> **Modul**: Unified Audit & User Activity Management  
> **Teknologi**: Livewire 3/4 + Alpine.js State Management  

---

## 1. Alur Interaksi Pengguna (User Interaction Flow)

```mermaid
sequenceDiagram
    autonumber
    actor Admin as Administrator
    participant UI as Browser DOM (Alpine.js)
    participant LW as Livewire Component
    participant DB as Database (PostgreSQL)

    Admin->>UI: Mengetik "verifikasi surat" di search input
    Note over UI: Debounce 300ms aktif
    UI->>LW: Kirim request update $search
    LW->>DB: Jalankan search() dengan ILIKE index
    DB-->>LW: Kembalikan 15 baris data terfilter
    LW-->>UI: Re-render baris tabel (Morph DOM)

    Admin->>UI: Klik ikon "Filter"
    UI->>UI: Toggle Alpine.js local state: showFilters = !showFilters
    Note over UI: Filter panel terbuka mulus tanpa roundtrip server!

    Admin->>UI: Memilih Modul: "e-Surat" & Risiko: "HIGH"
    UI->>LW: Kirim update filter_module & filter_risk
    LW->>DB: Eksekusi query gabungan
    DB-->>LW: Data terfilter
    LW-->>UI: Update isi tabel & perbarui URL query string

    Admin->>UI: Klik tombol mata (Lihat Detail #891)
    UI->>LW: Panggil viewDetail(891)
    Note over UI: Spinner loading muncul di tombol (wire:loading)
    LW->>DB: Ambil rincian lengkap + metadata JSON
    DB-->>LW: Object UserActivityLog
    LW-->>UI: Set $showDetailModal = true & render modal
    Note over UI: Modal muncul dengan backdrop blur

    Admin->>UI: Klik tombol "Lihat Mutasi Database Terkait"
    UI->>UI: Navigasi ke /system/advanced-audit-trail?tab=model&correlation_id=UUID
```

---

## 2. Pemisahan State Klien (Alpine.js) vs State Server (Livewire)

Sesuai standar performa tinggi:
1. **Local UI State (Alpine.js)**:
   - `showFilters`: Buka-tutup panel filter (100% lokal di browser, tidak memicu request HTTP).
   - `showSearch`: Toggle search box mobile.
   - `copiedCorrelation`: Animasi toast copy-to-clipboard UUID.
2. **Server Data State (Livewire)**:
   - `$search`, `$filter_*`: Nilai filter aktif yang memerlukan query database.
   - `$selectedLog`: Objek log yang sedang dibuka di modal detail.
   - `$perPage`, `$page`: Status paginasi data.

---

## 3. Penanganan Modal Bebas Kebocoran Memori (Clean Modal Lifecycle)

- Modal dikendalikan secara reaktif menggunakan kondisi Blade `@if ($showDetailModal && $selectedLog)`.
- Ketika admin menutup modal (`wire:click="closeDetailModal"`):
  1. `$showDetailModal` diset `false`.
  2. `$selectedLog` diset `null` untuk membersihkan memori heap PHP.
  3. Body scrollbar browser dipulihkan otomatis tanpa meninggalkan class `modal-open` yang macet.
