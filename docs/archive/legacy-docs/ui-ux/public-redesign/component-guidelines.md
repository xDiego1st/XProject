# COMPONENT GUIDELINES & SPECIFICATIONS
## Pedoman Desain Komponen Publik e-Surat PATEN

---

## 1. TOMBOL (BUTTONS)

### A. Primary Button (`.paten-btn-primary`)
- **Tampilan:** Background gradien aktif sesuai tema aktif (Biru SuperApp atau Hijau Emerald), teks putih kontras tinggi, border halus transparan, radius 14px (`rounded-xl` / `border-radius: 14px`).
- **Hover & Active:** Translasi -2px, bayangan elevasi menyala lembut (`--shadow-primary-hover`), scale 0.98 saat di-klik (`active:scale-[0.98]`).
- **Icon:** Menyertakan icon FontAwesome di kanan atau kiri dengan jarak `gap-2` yang proporsional.

### B. Secondary / Ghost Button (`.paten-btn-secondary`)
- **Tampilan:** Background `rgba(255, 255, 255, 0.08)` pada background gelap atau `var(--color-bg-muted)` pada background terang, border `var(--color-border)`.
- **Hover:** Background lebih pekat, teks lebih terang, transisi 0.2s.

---

## 2. KARTU LAYANAN (`.paten-service-card`)

- **Struktur:**
  - **Header Kartu:** Nomor surat dinas monospaced (`#01`–`#40`) di sisi kiri, badge kewenangan (Kelurahan / Kecamatan / Berjenjang) dan badge "Rp0 Gratis" di sisi kanan.
  - **Body Kartu:** Kategori bidang kecil dengan huruf kapital elegan (`text-[11px] uppercase tracking-wider font-bold`), judul layanan H3 tebal dengan batas 2 baris (`line-clamp-2`), dan deskripsi singkat 3 baris.
  - **Footer Kartu:** SLA penyelesaian kerja (misal: "1 Hari Kerja" atau "30 Menit Layanan Langsung") dan dua tombol aksi:
    1. Tombol sekunder: "Lihat Syarat" (membuka modal syarat Alpine.js instan).
    2. Tombol primer: "Ajukan" (mengarahkan langsung ke formulir permohonan).

---

## 3. BADGES & STATUS INDICATORS

- Mengikuti aturan ketat: **Status Badges & Indicator Dots Centering Rule**.
- Setiap badge dengan titik status (`.dot`) WAJIB menggunakan `inline-flex align-items-center justify-content-center gap-1.5 line-height-1`.
- Contoh:
  - **Biaya Rp0:** Badge hijau/biru lembut dengan teks kontras dan border tipis.
  - **SLA Prioritas:** Badge amber/oranye untuk keadaan mendesak 1x24 jam (Pasal 35).
  - **Status Permohonan:** Hijau (`ISSUED`), Oranye (`NEEDS_REVISION`), Merah (`REJECTED`), Ungu (`WAITING_SIGNATURE`).

---

## 4. INPUT & SEARCH FIELDS

- **Tampilan:** Tinggi 48px – 52px (desktop) atau 44px – 48px (mobile), padding kiri luas untuk icon identifikasi, border-radius 16px, background lembut yang tidak silau di mata.
- **Focus State:** `outline: none; box-shadow: 0 0 0 3px var(--color-accent-soft); border-color: var(--color-primary);`.

---

## 5. AKORDION (FAQ) & MODAL DETAIL

- **Akordion:** Dikendalikan oleh Alpine.js dengan transisi smooth `x-transition` atau class toggle murni tanpa reload.
- **Modal Detail Layanan:** Modal responsif berbasis dialog dengan backdrop blur 16px. Di mobile, modal muncul sebagai bottom sheet (`rounded-t-3xl`) yang nyaman dijangkau jempol; di desktop, modal muncul terpusat dengan 4 tab navigasi (Persyaratan Dokumen, Alur Online, Alur Offline, Kebijakan Hukum).

