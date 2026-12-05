# IMPLEMENTATION PLAN — PUBLIC WEBSITE REDESIGN
## Rekonsep Menyeluruh & Eksekusi Bertahap

---

## 1. STRATEGI IMPLEMENTASI

Untuk menjamin keamanan sistem, tidak merusak 76 test kasus yang telah lolos, dan menghasilkan perubahan visual kelas dunia, implementasi dilakukan dalam tahapan modular:

```
[Phase 1: Comprehensive Audit] ✅ SELESAI (docs/ui-ux/public-redesign/audit.md)
              ↓
[Phase 2: Design Foundation] ✅ SELESAI (Tokens, Dual Theme Specs, Guidelines)
              ↓
[Phase 3: Core Public Layout & Header/Footer] (CSS consolidation, sleek desktop header, bottom nav, theme switcher)
              ↓
[Phase 4: Page-by-Page Transformation]
   ├─ Step 4.1: Homepage (Hero, 4 Pilar, 6 Bidang, Surat Populer, Alur Online vs Offline, Berita, CTA)
   ├─ Step 4.2: Katalog Layanan (/layanan & /layanan/{slug}) & Modal Detail Syarat
   ├─ Step 4.3: Kanal Berita (/berita & /berita/{slug})
   ├─ Step 4.4: FAQ Interaktif (/faq)
   ├─ Step 4.5: Lacak Cepat Surat (/lacak) & Verifikasi Dokumen TTE QR (/verify/{qr_token})
   ├─ Step 4.6: Pengaduan Masyarakat & SKM (/pengaduan)
   ├─ Step 4.7: Layanan Mandiri Warga (/pengajuan, /riwayat-pengajuan, /privasi-data)
   ├─ Step 4.8: Profil Warga Publik (/profile)
   └─ Step 4.9: Halaman Autentikasi (/login, /forgot-password, /reset-password, /two-factor-challenge)
              ↓
[Phase 5: Micro-Interactions, Assets & Vite Compile]
              ↓
[Phase 6: Testing & Quality Assurance] (Playwright Multi-Viewport, Dual Theme verification, PHPUnit Feature Tests)
```

---

## 2. FILE ACTIONS MAPPING

| Modul / Komponen | File Target | Tindakan Redesign |
|---|---|---|
| **Design Tokens & Stylesheet** | `resources/css/custom-style-public.css` | Rombak dan tambahkan CSS variables semantik untuk dual theme, class utilitas konsisten, animasi mikro, dan styling komponen publik modern. |
| **Public Layout** | `resources/views/layouts/public.blade.php` | Redesign desktop header bar, compact mobile topbar, offcanvas drawer, floating action button, dan layout wrapper. |
| **Footer Partial** | `resources/views/partials/public/footer.blade.php` | Redesign 4-kolom footer, modern glow line, identitas pemda, dan link terstruktur. |
| **Homepage** | `resources/views/paten/public/home.blade.php` | Rekonsep hero section dengan visual hierarchy editorial, search/track switcher dinamis, 4 pilar standar layanan, 6 bidang cards, dan perbandingan alur pelayanan. |
| **Katalog Layanan** | `resources/views/paten/public/services.blade.php` | Redesign toolbar filter, category pills bar, banner larangan SKGR/SKT, dan grid kartu 40 layanan. |
| **Service Card Component** | `resources/views/components/paten/public/service-card.blade.php` | Tingkatkan tipografi nomor surat, badge kewenangan, estetika kartu, dan dual-theme response. |
| **Service Detail Modal** | `resources/views/components/paten/public/service-detail-modal.blade.php` | Sempurnakan dialog modal, tab persuratan, alur online, alur offline, dan kebijakan hukum. |
| **Berita & Pengumuman** | `resources/views/paten/public/news.blade.php` & `news-detail.blade.php` | Redesign layout berita bergaya portal berita modern, filter kategori, badge author unit, dan typography artikel. |
| **FAQ Interaktif** | `resources/views/paten/public/faq.blade.php` & `faq-accordion.blade.php` | Redesign pencarian instan, category pills, dan akordion bergaya glassmorphism halus. |
| **Lacak Cepat & QR Verify** | `resources/views/paten/public/track.blade.php` & `qr-verification.blade.php` | Redesign form input lacak, kartu status hasil pelacakan, dan sertifikat verifikasi TTE resmi. |
| **Pengaduan & SKM** | `resources/views/paten/public/complaint.blade.php` | Redesign 3-tab navigation, form pengaduan dengan jaminan kerahasiaan pelapor, dan formulir rating SKM. |
| **Pengajuan Wizard Warga** | `resources/views/paten/citizen/submission-wizard.blade.php` | Redesign 4-step stepper, kartu ringkasan biaya Rp0, upload berkas, dan dispensasi prioritas 1x24 jam. |
| **Riwayat Pengajuan** | `resources/views/paten/citizen/request-history.blade.php` | Redesign timeline status, filter pencarian riwayat, workspace revisi berkas, dan tombol unduh naskah dinas. |
| **PDP Privacy Center** | `resources/views/livewire/paten/applicant/pdp-privacy-center.blade.php` | Redesign 5 kartu hak subjek data pribadi, form koreksi data kependudukan, dan riwayat permohonan hak. |
| **Profil Warga** | `resources/views/livewire/public/profile.blade.php` | Bersihkan sisa referensi lama, desain ulang profil warga, sinkronisasi foto, dan pengaturan keamanan. |
| **Autentikasi (Login/Forgot/Reset)** | `resources/views/auth/login.blade.php`, `forgot-password.blade.php`, `reset-password.blade.php`, `two-factor-challenge.blade.php` | Pertahankan logika autentikasi NIK/Email/Username, satukan visual language ke tema e-Surat PATEN modern. |
| **Testing Report** | `docs/ui-ux/public-redesign/testing-report.md` | Dokumentasi lengkap pengujian rute, tema, fungsionalitas Livewire, dan responsivitas. |

