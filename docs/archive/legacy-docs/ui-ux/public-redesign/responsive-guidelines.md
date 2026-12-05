# RESPONSIVE GUIDELINES & MOBILE-FIRST MATRIX
## Standar Perilaku Multi-Viewport Portal Publik PATEN

---

## 1. MATRIX VIEWPORT PENGUJIAN

| Breakpoint Kategori | Lebar Layar | Target Perangkat Utama | Karakteristik Layout |
|---|---|---|---|
| **Mobile Small** | `360px` | Galaxy A-series, small Androids | 1 kolom, header ringkas, font adaptif, bottom-nav 5 slot aktif, zero horizontal scroll. |
| **Mobile Standard** | `390px` | iPhone 12/13/14/15/16 Pro | 1 kolom, grid kartu 1x1, padding kontainer 16px, CTA besar mudah disentuh. |
| **Mobile Large** | `414px – 480px` | iPhone Plus/Max, Pixel Pro | 1 kolom lega, spacing proporsional. |
| **Tablet** | `768px` | iPad Mini, iPad Air, Galaxy Tab | 2 kolom pada grid layanan & berita, topbar tablet. |
| **Laptop** | `1024px – 1366px` | MacBook Air, standar notebook kantor | 3 kolom katalog, navigasi desktop lengkap aktif, header sticky dinamis. |
| **Desktop High-Res** | `1440px` | MacBook Pro 16", iMac, Dell UltraSharp | Lebar kontainer maksimal `1280px` (`max-w-7xl`), komposisi visual lapang. |
| **Large Display** | `1920px` | Monitor FHD / 2K / 4K | Kontainer terpusat sempurna, background ambient melebar tanpa stretch gambar. |

---

## 2. KETENTUAN MOBILE-FIRST KHUSUS

1. **Zero Decimal Class Rule:**
   - Halaman publik menggunakan Bootstrap 5 dan utilitas spacing standar integer (`p-0` s.d. `p-5`, `gap-1` s.d. `gap-5`). Tidak boleh menggunakan kelas desimal seperti `p-2.5` di Bootstrap tanpa deklarasi eksplisit.
2. **Strict Viewport Containment:**
   - Tag `html` dan `body` menerapkan `overflow-x: hidden !important; max-width: 100% !important;` untuk mencegah horizontal oscillation (goyang ke samping saat swipe).
3. **Safe Area & Bottom Navigation:**
   - Navigasi bawah mobile (`.mobile-bottom-nav`) menempel di viewport paling bawah dengan `z-index: 9999`.
   - Area konten utama (`main.public-main-content`) wajib memiliki `pb-24` pada mobile (`< 992px`) dan `pb-12` pada desktop agar footer dan konten tidak terpotong atau tertimpa bottom nav.
4. **Touch Target Size:**
   - Semua tombol, link, dan pemicu interaktif memiliki luas tap target minimal 44x44px untuk kenyamanan jari warga.

