# Redesign UI/UX Halaman Publik PATEN e-Surat
Pemerintah Kota Pekanbaru

> **Konsep Desain:** Modern Digital Government Platform — Premium Super App Experience  
> **Tema:** Dual Theme (Theme A: Biru SuperApp `#0284c7` & Theme B: Hijau Emerald `#059669`)  
> **Stack:** Laravel 13, Livewire 4, Alpine.js, Bootstrap 5 & Tailwind CSS v3 (Vite Bundled)

---

## 1. Daftar Dokumen Arsitektur & Desain

Seluruh dokumen perencanaan, token, dan pedoman desain terdokumentasi di dalam folder ini:

1. [Audit Halaman & Dependensi (`audit.md`)](./audit.md)  
   Pemetaan seluruh rute publik, Blade view, Livewire component, asset stylesheet, script, dan model ketergantungan.
2. [Arah Desain Baru (`design-direction.md`)](./design-direction.md)  
   Konsep visual modern platform pemerintahan digital dan pengalaman super app kewargaan.
3. [Design Tokens (`design-tokens.md`)](./design-tokens.md)  
   Variabel token CSS terstandarisasi untuk warna, tipografi, spacing, border-radius, dan elevasi bayangan.
4. [Sistem Dua Tema (`theme-system.md`)](./theme-system.md)  
   Mekanisme theme engine, atribut `data-public-theme`, persistensi `localStorage`, switcher dropdown, dan kompatibilitas mode gelap.
5. [Pedoman Komponen (`component-guidelines.md`)](./component-guidelines.md)  
   Spesifikasi visual untuk Header, Hero Banner, Katalog Layanan, Service Card, Detail Modal, Berita, FAQ, dan Footer.
6. [Pedoman Responsif (`responsive-guidelines.md`)](./responsive-guidelines.md)  
   Standar mobile-first, safe-area padding `pb-24`, 5-slot mobile bottom navigation, dan bottom sheet drawer.
7. [Rencana Implementasi (`implementation-plan.md`)](./implementation-plan.md)  
   Tahapan implementasi dari persiapan stylesheet hingga rilis halaman publik.
8. [Laporan Pengujian (`testing-report.md`)](./testing-report.md)  
   Hasil eksekusi test suite PHPUnit feature tests (`Ptc001ThemeAndMobileNavTest`) dan verifikasi visual Playwright MCP.

---

## 2. Halaman Publik yang Direkonsep

| Halaman | Rute URL | Komponen Blade & Livewire | Fitur Utama |
|---|---|---|---|
| **Beranda** | `/` | `paten.public.home` | Hero banner dual-theme, quick search & track tabs, 4 pilar standar PATEN, 6 bidang layanan, layanan terpopuler, perbandingan alur online vs offline 4 loket. |
| **Katalog Layanan** | `/layanan` | `paten.public.services` | Sticky filter bar, search input, selector kewenangan (Kelurahan/Kecamatan/Berjenjang), pill bar bidang, modal syarat instan (zero server request). |
| **Riwayat Pengajuan** | `/riwayat-pengajuan` | `paten.citizen.request-history` | Kartu rekap status pengajuan, alur 5-stage timeline visual tracker, panel perbaikan berkas, notifikasi tertulis SLA breach, dan unduh PDF ber-TTE. |
| **Berita & Publikasi** | `/berita`, `/berita/{slug}` | `paten.public.news`, `news-detail` | Grid editorial kartu berita dengan rasio aspek video, badge kategori tematik, tanggal rilis, dan tampilan artikel lengkap. |
| **Pusat Bantuan FAQ** | `/faq` | `paten.public.faq` | Akordion interaktif 100% Alpine.js, filter kategori cepat, dan pencarian instan pertanyaan seputar pelayanan e-Surat. |
| **Header Publik** | Global Layout | `layouts.public` | Glassmorphic desktop header, navigasi presisi, dropdown pemilih tema SuperApp, kartu profil pengguna modern. |
| **Footer Publik** | Global Layout | `partials.public.footer` | Ambient top glow line, profil OPD Pembina & Diskominfotiksan, akses cepat layanan, telemetri statistik pengunjung real-time. |

---

## 3. Cara Mengganti Tema Warna

Tema dapat diganti langsung oleh masyarakat melalui antarmuka:
- **Desktop:** Klik tombol theme switcher pada pojok kanan atas header (`#headerThemeSwitcherBtn`), lalu pilih **Biru SuperApp** atau **Hijau Emerald**.
- **Mobile:** Buka drawer menu via tombol hamburger di kanan atas atau tombol **Menu & FAQ** di bilah navigasi bawah, lalu ketuk pilihan tema yang diinginkan.
- Perubahan tema langsung diterapkan secara instan tanpa reload halaman, dan tersimpan permanen pada browser (`localStorage.getItem('public_theme')`).

